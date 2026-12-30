<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use App\Services\RegionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(RegionService::class, function ($mock) {
            $mock->shouldReceive('snapshot')->andReturn([
                'province' => ['code' => '32', 'name' => 'Jawa Barat'],
                'regency' => ['code' => '3273', 'name' => 'Kota Bandung'],
                'district' => ['code' => '327301', 'name' => 'Bandung Kulon'],
                'postal_code' => '40212',
            ]);
        });
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rumah',
            'phone' => '081234567890',
            'province_code' => '32',
            'regency_code' => '3273',
            'district_code' => '327301',
            'postal_code' => '40212',
            'address' => 'Jl. Contoh No. 1',
            'latitude' => -6.914744,
            'longitude' => 107.609810,
        ], $overrides);
    }

    public function test_first_address_becomes_primary_and_the_next_one_does_not(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/addresses', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.is_primary', true);

        $this->actingAs($user, 'sanctum')->postJson('/api/addresses', $this->payload(['name' => 'Kantor']))
            ->assertCreated()
            ->assertJsonPath('data.is_primary', false);

        $this->assertSame(1, Address::where('user_id', $user->id)->where('is_primary', true)->count());
    }

    public function test_setting_a_primary_address_clears_the_previous_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')->postJson('/api/addresses', $this->payload());
        $this->actingAs($user, 'sanctum')->postJson('/api/addresses', $this->payload(['name' => 'Kantor']));
        $office = Address::where('user_id', $user->id)->where('name', 'Kantor')->firstOrFail();

        $this->actingAs($user, 'sanctum')->postJson("/api/addresses/{$office->uuid}/primary")
            ->assertOk()
            ->assertJsonPath('data.is_primary', true);

        $this->assertSame(1, Address::where('user_id', $user->id)->where('is_primary', true)->count());
        $this->assertTrue($office->fresh()->is_primary);
    }

    public function test_deleting_the_primary_address_gives_the_role_to_the_latest_remaining_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')->postJson('/api/addresses', $this->payload());
        $this->actingAs($user, 'sanctum')->postJson('/api/addresses', $this->payload(['name' => 'Kantor']));
        $this->actingAs($user, 'sanctum')->postJson('/api/addresses', $this->payload(['name' => 'Gudang']));
        $primary = Address::where('user_id', $user->id)->where('is_primary', true)->firstOrFail();

        $this->actingAs($user, 'sanctum')->deleteJson("/api/addresses/{$primary->uuid}")->assertNoContent();

        $newest = Address::where('user_id', $user->id)->orderByDesc('id')->firstOrFail();
        $this->assertTrue($newest->is_primary);
        $this->assertSame(1, Address::where('user_id', $user->id)->where('is_primary', true)->count());
    }

    public function test_other_users_cannot_change_an_address(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner, 'sanctum')->postJson('/api/addresses', $this->payload());
        $address = Address::where('user_id', $owner->id)->firstOrFail();
        $stranger = User::factory()->create();

        $this->actingAs($stranger, 'sanctum')->putJson("/api/addresses/{$address->uuid}", $this->payload(['name' => 'Hacked']))
            ->assertForbidden();
        $this->actingAs($stranger, 'sanctum')->deleteJson("/api/addresses/{$address->uuid}")->assertForbidden();

        $this->assertSame('Rumah', $address->fresh()->name);
    }

    public function test_unknown_region_is_rejected(): void
    {
        $this->mock(RegionService::class, fn ($mock) => $mock->shouldReceive('snapshot')->andReturn(null));
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/addresses', $this->payload())
            ->assertUnprocessable();
    }

    public function test_phone_must_be_an_indonesian_mobile_number(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/addresses', $this->payload(['phone' => '12345']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }
}
