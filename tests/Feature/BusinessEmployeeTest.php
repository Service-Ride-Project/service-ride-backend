<?php

namespace Tests\Feature;

use App\Enums\UserRoleEnum;
use App\Models\Businesses;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class BusinessEmployeeTest extends TestCase
{
    use RefreshDatabase;

    private Businesses $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->business = Businesses::factory()->create(['slug' => 'bengkel-uji']);
    }

    /**
     * Create a business account that holds the given role in the test business.
     *
     * @param UserRoleEnum $role Role inside the business.
     * @param bool $verified Whether the account email is confirmed.
     * @return User The member account.
     */
    private function member(UserRoleEnum $role, bool $verified = true): User
    {
        $user = $verified ? User::factory()->state(['role' => UserRoleEnum::BusinessOwner])->create() : User::factory()->state(['role' => UserRoleEnum::BusinessOwner])->unverified()->create();
        $user->update(['business_id' => $this->business->id, 'role' => $role]);

        return $user;
    }

    public function test_every_member_role_can_read_its_own_role(): void
    {
        foreach ([UserRoleEnum::BusinessOwner, UserRoleEnum::BusinessOperations, UserRoleEnum::BusinessMechanic, UserRoleEnum::BusinessDriver, UserRoleEnum::BusinessWarehouse] as $role) {
            $user = $this->member($role);
            Passport::actingAs($user);

            $this->getJson('/api/business/bengkel-uji/me')
                ->assertOk()
                ->assertJsonPath('data.role', $role->wire())
                ->assertJsonPath('data.business.slug', 'bengkel-uji');
        }
    }

    public function test_non_member_is_refused_and_unknown_business_is_not_found(): void
    {
        Passport::actingAs(User::factory()->state(['role' => UserRoleEnum::BusinessOwner])->create());

        $this->getJson('/api/business/bengkel-uji/me')->assertForbidden();
        $this->getJson('/api/business/tidak-ada/me')->assertNotFound();
    }

    public function test_unverified_member_is_gated(): void
    {
        Passport::actingAs($this->member(UserRoleEnum::BusinessOwner, verified: false));

        $this->getJson('/api/business/bengkel-uji/me')->assertForbidden();
    }

    public function test_platform_staff_reads_a_null_role_and_can_view_the_team(): void
    {
        $staff = User::factory()->create(['role' => UserRoleEnum::SuperAdmin]);
        Passport::actingAs($staff);

        $this->getJson('/api/business/bengkel-uji/me')
            ->assertOk()
            ->assertJsonPath('data.role', null);
        $this->getJson('/api/business/bengkel-uji/employees')->assertOk();
    }

    public function test_owner_lists_every_member_with_its_role(): void
    {
        $owner = $this->member(UserRoleEnum::BusinessOwner);
        $this->member(UserRoleEnum::BusinessMechanic);
        $this->member(UserRoleEnum::BusinessWarehouse);
        Passport::actingAs($owner);

        $response = $this->getJson('/api/business/bengkel-uji/employees')->assertOk();

        $this->assertCount(3, $response->json('data'));
        $this->assertEqualsCanonicalizing(
            ['business.owner', 'business.mechanic', 'business.warehouse'],
            array_column($response->json('data'), 'role'),
        );
        $this->assertArrayNotHasKey('password', $response->json('data.0'));
    }

    public function test_non_owner_roles_cannot_view_the_team_list(): void
    {
        foreach ([UserRoleEnum::BusinessWarehouse, UserRoleEnum::BusinessMechanic, UserRoleEnum::BusinessDriver, UserRoleEnum::BusinessOperations] as $role) {
            Passport::actingAs($this->member($role));

            $this->getJson('/api/business/bengkel-uji/employees')
                ->assertForbidden()
                ->assertJsonPath('message', __('business.employee.owner_only'));
        }
    }
}
