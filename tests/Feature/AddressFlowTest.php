<?php

namespace Tests\Feature;

use App\Enums\UserRoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * The shopper address book that checkout draws its snapshot from, including
 * ownership isolation and the account-kind guard, on sqlite in-memory.
 */
class AddressFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $shopper;

    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));

        $this->shopper = User::factory()->create();
        $this->headers = $this->bearer($this->shopper);
    }

    private function bearer(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('api')->accessToken];
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rumah',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka No. 17',
            'latitude' => -6.9147,
            'longitude' => 107.6098,
            'postal_code' => '40115',
        ], $overrides);
    }

    public function test_address_can_be_saved_and_read_back(): void
    {
        // Coordinates survive the round trip because shipping depends on them.
        $this->withHeaders($this->headers)
            ->postJson('/api/addresses', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'Rumah')
            ->assertJsonPath('data.latitude', -6.9147)
            ->assertJsonPath('data.longitude', 107.6098)
            ->assertJsonPath('data.postal_code', '40115');

        $this->withHeaders($this->headers)
            ->getJson('/api/addresses')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_address_update_changes_the_row(): void
    {
        // Only the sent keys change.
        $id = $this->withHeaders($this->headers)->postJson('/api/addresses', $this->payload())->json('data.id');

        $this->withHeaders($this->headers)
            ->patchJson("/api/addresses/{$id}", ['name' => 'Kantor', 'postal_code' => '40116'])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Kantor')
            ->assertJsonPath('data.full_address', 'Jl. Merdeka No. 17');
    }

    public function test_address_delete_removes_the_row(): void
    {
        $id = $this->withHeaders($this->headers)->postJson('/api/addresses', $this->payload())->json('data.id');

        $this->withHeaders($this->headers)
            ->deleteJson("/api/addresses/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('message', __('marketplace.address.deleted'));

        $this->assertDatabaseCount('user_addresses', 0);
    }

    public function test_addresses_of_another_shopper_are_not_found(): void
    {
        // Same 404 as a missing row, so ids cannot be probed.
        $id = $this->withHeaders($this->headers)->postJson('/api/addresses', $this->payload())->json('data.id');
        $other = $this->bearer(User::factory()->create());

        $this->withHeaders($other)
            ->patchJson("/api/addresses/{$id}", ['name' => 'Perombak'])
            ->assertStatus(404);

        $this->withHeaders($other)
            ->deleteJson("/api/addresses/{$id}")
            ->assertStatus(404);

        $this->assertDatabaseHas('user_addresses', ['id' => $id, 'name' => 'Rumah']);
    }

    public function test_coordinates_and_postal_code_are_validated(): void
    {
        // Latitude, longitude and the 10-character postal limit are hard bounds.
        $this->withHeaders($this->headers)
            ->postJson('/api/addresses', $this->payload(['latitude' => 120]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['latitude']);

        $this->withHeaders($this->headers)
            ->postJson('/api/addresses', $this->payload(['longitude' => -200]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['longitude']);

        $this->withHeaders($this->headers)
            ->postJson('/api/addresses', $this->payload(['postal_code' => '12345678901']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['postal_code']);

        $this->assertDatabaseCount('user_addresses', 0);
    }

    public function test_business_accounts_cannot_keep_addresses(): void
    {
        // The account guard keeps the address book for shoppers.
        $business = User::factory()->state(['role' => UserRoleEnum::BusinessOwner])->create();

        $this->withHeaders($this->bearer($business))
            ->postJson('/api/addresses', $this->payload())
            ->assertStatus(403)
            ->assertJsonPath('message', __('business.access.requires_user_account'));
    }

    public function test_addresses_require_a_token(): void
    {
        $this->getJson('/api/addresses')->assertStatus(401);
    }
}
