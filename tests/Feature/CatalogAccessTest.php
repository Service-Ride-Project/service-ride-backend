<?php

namespace Tests\Feature;

use App\Enums\EmployeeBusinessEnum;
use App\Models\Businesses;
use App\Models\EmployeeBusiness;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Access matrix for the business catalog guards: member role (business.staff)
 * and account kind (account.business), on sqlite in-memory.
 */
class CatalogAccessTest extends TestCase
{
    use RefreshDatabase;

    private Businesses $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));

        $this->business = Businesses::create([
            'slug' => 'bengkit-access',
            'name' => 'Bengkit',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);
    }

    /**
     * A business row with the given slug.
     */
    private function makeBusiness(string $slug, string $name): Businesses
    {
        return Businesses::create([
            'slug' => $slug,
            'name' => $name,
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);
    }

    /**
     * A business account linked to a business with the given staff role.
     */
    private function member(EmployeeBusinessEnum $role, int $businessId): User
    {
        $user = User::factory()->business()->create();
        EmployeeBusiness::create([
            'user_id' => $user->id,
            'businesses_id' => $businessId,
            'role' => $role,
        ]);

        return $user;
    }

    private function headers(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('api')->accessToken];
    }

    public function test_owner_and_warehouse_may_read_and_write(): void
    {
        // The two roles the owner specified are the only staff roles allowed.
        foreach ([EmployeeBusinessEnum::Owner, EmployeeBusinessEnum::Warehouse] as $role) {
            $business = $this->makeBusiness('bengkit-'.$role->wire(), 'Bengkit '.$role->wire());
            $user = $this->member($role, $business->id);

            $this->withHeaders($this->headers($user))
                ->getJson("/api/business/{$business->slug}/categories")
                ->assertStatus(200)
                ->assertJsonPath('meta.total', 0);

            $this->withHeaders($this->headers($user))
                ->postJson("/api/business/{$business->slug}/categories", ['name' => 'Suku Cadang'])
                ->assertStatus(201)
                ->assertJsonPath('data.business_id', $business->id);
        }
    }

    public function test_other_staff_roles_are_refused(): void
    {
        // Operations and mechanic memberships exist but hold no catalog power.
        $mechanic = $this->member(EmployeeBusinessEnum::Mechanic, $this->business->id);

        $this->withHeaders($this->headers($mechanic))
            ->getJson('/api/business/bengkit-access/categories')
            ->assertStatus(403)
            ->assertJsonPath('message', __('business.access.forbidden'));

        $this->withHeaders($this->headers($mechanic))
            ->postJson('/api/business/bengkit-access/categories', ['name' => 'Forbidden'])
            ->assertStatus(403);
    }

    public function test_non_member_business_account_is_refused(): void
    {
        // A business account without a membership row is not part of this shop.
        $stranger = User::factory()->business()->create();

        $this->withHeaders($this->headers($stranger))
            ->getJson('/api/business/bengkit-access/categories')
            ->assertStatus(403)
            ->assertJsonPath('message', __('business.access.not_member'));
    }

    public function test_unknown_business_slug_is_not_found_for_every_role(): void
    {
        // The slug is resolved before any role check, so nobody learns the
        // business exists or not by probing roles.
        $owner = $this->member(EmployeeBusinessEnum::Owner, $this->business->id);
        $staff = User::factory()->superAdmin()->create();

        $this->withHeaders($this->headers($owner))
            ->getJson('/api/business/no-such-shop/categories')
            ->assertStatus(404)
            ->assertJsonPath('message', __('business.access.unknown'));

        $this->withHeaders($this->headers($staff))
            ->getJson('/api/business/no-such-shop/categories')
            ->assertStatus(404);
    }

    public function test_regular_user_account_cannot_reach_the_catalog(): void
    {
        // Shoppers have no membership, so the staff guard stops them first.
        $user = User::factory()->create();

        $this->withHeaders($this->headers($user))
            ->postJson('/api/business/bengkit-access/categories', ['name' => 'Nope'])
            ->assertStatus(403)
            ->assertJsonPath('message', __('business.access.not_member'));
    }

    public function test_staff_account_may_moderate_but_not_create_business_rows(): void
    {
        // Service Ride staff pass the role guard on any business, while the
        // account guard keeps ownership of new rows with business accounts.
        $staff = User::factory()->superAdmin()->create();

        $this->withHeaders($this->headers($staff))
            ->getJson('/api/business/bengkit-access/categories')
            ->assertStatus(200);

        $this->withHeaders($this->headers($staff))
            ->postJson('/api/business/bengkit-access/categories', ['name' => 'Platform Created'])
            ->assertStatus(403)
            ->assertJsonPath('message', __('business.access.requires_business_account'));
    }

    public function test_catalog_requires_a_bearer_token(): void
    {
        // The whole group sits behind the passport guard.
        $this->getJson('/api/business/bengkit-access/categories')->assertStatus(401);
    }

    public function test_business_role_is_taken_from_the_membership_not_the_factory_default(): void
    {
        // A user linked to another shop cannot read this one's catalog.
        $other = Businesses::create([
            'slug' => 'toko-lain',
            'name' => 'Toko Lain',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Lain 2',
            'latitude' => -6.1,
            'longitude' => 106.9,
            'postal_code' => '40116',
        ]);
        $owner = $this->member(EmployeeBusinessEnum::Owner, $other->id);

        $this->withHeaders($this->headers($owner))
            ->getJson('/api/business/bengkit-access/categories')
            ->assertStatus(403)
            ->assertJsonPath('message', __('business.access.not_member'));
    }

    public function test_super_admin_needs_no_membership_row(): void
    {
        // Staff accounts skip the membership lookup entirely.
        $staff = User::factory()->superAdmin()->create();
        $this->assertDatabaseMissing('employee_business', ['user_id' => $staff->id]);

        $this->withHeaders($this->headers($staff))
            ->getJson('/api/business/bengkit-access/categories')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0);
    }
}
