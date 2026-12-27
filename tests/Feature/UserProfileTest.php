<?php

namespace Tests\Feature;

use App\Enums\UserRoleEnum;
use App\Enums\GenderEnum;
use App\Enums\UploadKindEnum;
use App\Models\User;
use App\Models\UploadList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->patchJson('/api/user', ['name' => 'x'])->assertUnauthorized();
    }

    public function test_signed_in_account_reads_its_own_profile_with_role_and_fields(): void
    {
        $user = User::factory()->create([
            'name' => 'Sari',
            'birthday' => '1995-04-12',
            'gender' => GenderEnum::Female,
        ]);
        Passport::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'Sari')
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'user')
            ->assertJsonPath('data.birthday', '1995-04-12')
            ->assertJsonPath('data.gender', 'female')
            ->assertJsonPath('data.is_email_verified', true)
            ->assertJsonMissingPath('data.password');
    }

    public function test_unverified_account_can_still_read_and_update_its_profile(): void
    {
        $user = User::factory()->unverified()->create();
        Passport::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.is_email_verified', false);

        $this->patchJson('/api/user', ['name' => 'Baru'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Baru');
    }

    public function test_business_account_reports_its_business_role_kind(): void
    {
        $owner = User::factory()->state(['role' => UserRoleEnum::BusinessOwner])->create();
        Passport::actingAs($owner);

        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.role', 'business.owner');
    }

    public function test_super_admin_reports_its_role_kind(): void
    {
        $staff = User::factory()->create(['role' => UserRoleEnum::SuperAdmin]);
        Passport::actingAs($staff);

        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.role', 'super_admin');
    }

    public function test_update_changes_only_the_fields_sent(): void
    {
        $user = User::factory()->create(['name' => 'Lama', 'birthday' => null, 'gender' => null]);
        Passport::actingAs($user);

        $this->patchJson('/api/user', [
            'name' => 'Baru',
            'birthday' => '1990-01-31',
            'gender' => 'male',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Baru')
            ->assertJsonPath('data.birthday', '1990-01-31')
            ->assertJsonPath('data.gender', 'male');

        $user->refresh();
        $this->assertSame('Baru', $user->name);
        $this->assertSame(GenderEnum::Male, $user->gender);
    }

    public function test_update_clears_birthday_and_gender_when_null_is_sent(): void
    {
        $user = User::factory()->create(['birthday' => '1990-01-31', 'gender' => GenderEnum::Female]);
        Passport::actingAs($user);

        $this->patchJson('/api/user', ['birthday' => null, 'gender' => null])
            ->assertOk()
            ->assertJsonPath('data.birthday', null)
            ->assertJsonPath('data.gender', null);
    }

    public function test_email_cannot_be_changed_through_the_profile(): void
    {
        $user = User::factory()->create(['email' => 'tetap@demo.test']);
        Passport::actingAs($user);

        $this->patchJson('/api/user', ['email' => 'lain@demo.test', 'name' => 'Nama'])
            ->assertOk()
            ->assertJsonPath('data.email', 'tetap@demo.test');

        $this->assertSame('tetap@demo.test', $user->refresh()->email);
    }

    public function test_invalid_profile_values_are_rejected(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->patchJson('/api/user', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->patchJson('/api/user', ['birthday' => now()->addDay()->toDateString()])->assertUnprocessable()->assertJsonValidationErrors(['birthday']);
        $this->patchJson('/api/user', ['birthday' => '1800-01-01'])->assertUnprocessable()->assertJsonValidationErrors(['birthday']);
        $this->patchJson('/api/user', ['gender' => 'other'])->assertUnprocessable()->assertJsonValidationErrors(['gender']);
    }

    public function test_profile_photo_requires_authentication(): void
    {
        $this->postJson('/api/user/profile-photo', [])->assertUnauthorized();
    }

    public function test_profile_photo_is_stored_registered_and_returned_as_a_url(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['profile' => null]);
        Passport::actingAs($user);

        $response = $this->postJson('/api/user/profile-photo', [
            'image' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
        ])->assertOk();

        $user->refresh();
        $this->assertNotNull($user->profile);
        $this->assertStringStartsWith("profiles/{$user->id}/", $user->profile);
        Storage::disk('public')->assertExists($user->profile);
        $response->assertJsonPath('data.profile_url', Storage::disk('public')->url($user->profile));

        $this->assertDatabaseHas('UploadList', ['uploadable_id' => $user->id, 'kind' => UploadKindEnum::ProfilePhoto->value]);
    }

    public function test_replacing_the_profile_photo_deletes_the_previous_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Passport::actingAs($user);

        $this->postJson('/api/user/profile-photo', ['image' => UploadedFile::fake()->image('a.png')])->assertOk();
        $first = $user->refresh()->profile;

        $this->postJson('/api/user/profile-photo', ['image' => UploadedFile::fake()->image('b.png')])->assertOk();
        $second = $user->refresh()->profile;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
        $this->assertSame(2, UploadList::query()->where('uploadable_id', $user->id)->count());
    }

    public function test_profile_photo_rejects_non_image_and_oversized_files(): void
    {
        Storage::fake('public');
        Passport::actingAs(User::factory()->create());

        $this->postJson('/api/user/profile-photo', ['image' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors(['image']);
        $this->postJson('/api/user/profile-photo', ['image' => UploadedFile::fake()->image('big.jpg')->size(3000)])
            ->assertUnprocessable()->assertJsonValidationErrors(['image']);
        $this->postJson('/api/user/profile-photo', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['image']);
    }
}
