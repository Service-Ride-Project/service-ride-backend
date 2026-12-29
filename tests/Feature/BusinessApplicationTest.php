<?php

use App\Enums\BusinessDocumentType;
use App\Enums\Role;
use App\Models\Business;
use App\Models\LicensingDocuments;
use App\Models\User;
use App\Services\RegionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function businessPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Bengkel Maju Jaya',
        'description' => 'Servis motor dan mobil.',
        'province_code' => '32',
        'regency_code' => '3273',
        'district_code' => '327301',
        'postal_code' => '40212',
        'address' => 'Jl. Contoh No. 1',
        'latitude' => -6.9175,
        'longitude' => 107.6191,
        'phone' => '081200000001',
        'email' => 'bengkel@example.test',
    ], $overrides);
}

function mockRegionFound(): void
{
    test()->mock(RegionService::class, function ($mock) {
        $mock->shouldReceive('snapshot')->andReturn([
            'province' => ['code' => '32', 'name' => 'Jawa Barat'],
            'regency' => ['code' => '3273', 'name' => 'Kota Bandung'],
            'district' => ['code' => '327301', 'name' => 'Bandung Kulon'],
            'postal_code' => '40212',
        ]);
    });
}

function uploadAllDocuments(Business $business, User $owner): void
{
    Sanctum::actingAs($owner);

    foreach (BusinessDocumentType::cases() as $type) {
        test()->postJson("/api/business-applications/{$business->id}/documents", [
            'type' => $type->value,
            'file' => UploadedFile::fake()->create("{$type->value}.pdf", 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();
    }
}

beforeEach(fn () => Storage::fake('local'));

it('lets a verified user submit a business, which stays pending and keeps the user role', function () {
    mockRegionFound();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/business-applications', businessPayload())
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.region.province.name', 'Jawa Barat');

    $business = Business::where('owner_id', $user->id)->firstOrFail();
    expect($business->licensing_approved_at)->toBeNull();
    expect($user->fresh()->role)->toBe(Role::User);
});

it('rejects a business application from an unverified user', function () {
    mockRegionFound();
    $user = User::factory()->unverified()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/business-applications', businessPayload())->assertForbidden();
    expect(Business::count())->toBe(0);
});

it('rejects a business application when the region code is unknown', function () {
    test()->mock(RegionService::class, fn ($mock) => $mock->shouldReceive('snapshot')->andReturn(null));
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/business-applications', businessPayload(['district_code' => '999999']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['district_code']);
});

it('rejects a second business application from the same user', function () {
    mockRegionFound();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/business-applications', businessPayload())->assertCreated();
    $this->postJson('/api/business-applications', businessPayload(['phone' => '081299999999', 'email' => 'lain@example.test']))
        ->assertUnprocessable();
});

it('stores uploaded documents on the private disk only', function () {
    mockRegionFound();
    $owner = User::factory()->create();
    Sanctum::actingAs($owner);
    $this->postJson('/api/business-applications', businessPayload())->assertCreated();
    $business = Business::where('owner_id', $owner->id)->firstOrFail();

    $this->postJson("/api/business-applications/{$business->id}/documents", [
        'type' => 'nib',
        'file' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
    ])->assertOk();

    $document = LicensingDocuments::where('business_id', $business->id)->firstOrFail();
    expect($document->status)->toBe('pending');
    expect($document->original_name)->toBe('nib.pdf');
    Storage::disk('local')->assertExists($document->path);
    expect($document->path)->toStartWith('licensing/');
});

it('does not let another user upload documents to a business', function () {
    mockRegionFound();
    $owner = User::factory()->create();
    Sanctum::actingAs($owner);
    $this->postJson('/api/business-applications', businessPayload())->assertCreated();
    $business = Business::where('owner_id', $owner->id)->firstOrFail();

    Sanctum::actingAs(User::factory()->create());
    $this->postJson("/api/business-applications/{$business->id}/documents", [
        'type' => 'nib',
        'file' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
    ])->assertNotFound();
});

it('approves the business and changes the owner role only after all documents are approved', function () {
    mockRegionFound();
    $owner = User::factory()->create();
    Sanctum::actingAs($owner);
    $this->postJson('/api/business-applications', businessPayload())->assertCreated();
    $business = Business::where('owner_id', $owner->id)->firstOrFail();
    uploadAllDocuments($business, $owner);

    $admin = User::factory()->create(['role' => Role::Admin]);
    Sanctum::actingAs($admin);

    $documents = LicensingDocuments::where('business_id', $business->id)->get();
    foreach ($documents->take(2) as $document) {
        $this->patchJson("/api/admin/licensing-documents/{$document->id}/approve")->assertOk();
    }

    expect($business->fresh()->licensing_approved_at)->toBeNull();
    expect($owner->fresh()->role)->toBe(Role::User);

    $this->patchJson("/api/admin/licensing-documents/{$documents->last()->id}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    expect($business->fresh()->licensing_approved_at)->not->toBeNull();
    expect($owner->fresh()->role)->toBe(Role::BusinessOwner);
});

it('keeps the business pending and shows the reason when a document is rejected', function () {
    mockRegionFound();
    $owner = User::factory()->create();
    Sanctum::actingAs($owner);
    $this->postJson('/api/business-applications', businessPayload())->assertCreated();
    $business = Business::where('owner_id', $owner->id)->firstOrFail();
    uploadAllDocuments($business, $owner);

    Sanctum::actingAs(User::factory()->create(['role' => Role::Admin]));
    $document = LicensingDocuments::where('business_id', $business->id)->firstOrFail();

    $this->patchJson("/api/admin/licensing-documents/{$document->id}/reject", [
        'message' => 'Dokumen NIB tidak terbaca.',
    ])->assertOk();

    expect($business->fresh()->licensing_approved_at)->toBeNull();
    expect($owner->fresh()->role)->toBe(Role::User);

    Sanctum::actingAs($owner);
    $this->getJson('/api/business-applications')
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonFragment(['status' => 'rejected', 'message_rejected' => 'Dokumen NIB tidak terbaca.']);
});

it('only lets admins download legal documents', function () {
    mockRegionFound();
    $owner = User::factory()->create();
    Sanctum::actingAs($owner);
    $this->postJson('/api/business-applications', businessPayload())->assertCreated();
    $business = Business::where('owner_id', $owner->id)->firstOrFail();
    uploadAllDocuments($business, $owner);
    $document = LicensingDocuments::where('business_id', $business->id)->firstOrFail();

    $this->getJson("/api/admin/licensing-documents/{$document->id}/file")->assertForbidden();

    Sanctum::actingAs(User::factory()->create(['role' => Role::Admin]));
    $this->get("/api/admin/licensing-documents/{$document->id}/file")->assertOk();
});

it('does not expose the stored file path to the owner', function () {
    mockRegionFound();
    $owner = User::factory()->create();
    Sanctum::actingAs($owner);
    $this->postJson('/api/business-applications', businessPayload())->assertCreated();
    $business = Business::where('owner_id', $owner->id)->firstOrFail();
    uploadAllDocuments($business, $owner);

    $body = $this->getJson('/api/business-applications')->assertOk()->getContent();
    expect($body)->not->toContain('licensing/');
});
