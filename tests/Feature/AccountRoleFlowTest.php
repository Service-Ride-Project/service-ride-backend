<?php

namespace Tests\Feature;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\UserAccountRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Businesses;
use App\Models\EmployeeBusiness;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Covers the three account kinds (user, business, Service Ride staff) and the
 * separate login endpoint each one must use, on sqlite in-memory.
 */
class AccountRoleFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // createToken() requires a personal access grant client to exist.
        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));
    }

    private function staff(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => UserAccountRoleEnum::SuperAdmin,
            'status' => UserStatusEnum::Verified->value,
        ], $attributes));
    }

    public function test_staff_login_returns_role_with_no_memberships(): void
    {
        // Staff sign in through the same endpoint; the payload carries the
        // account role so the client can switch surfaces.
        $staff = $this->staff();

        $this->postJson('/api/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertStatus(200)
            ->assertJsonPath('data.user.role', 'super_admin')
            ->assertJsonPath('data.businesses', [])
            ->assertJsonStructure(['message', 'data' => ['access_token', 'token_type', 'expires_in', 'not_verified_email', 'user']]);
    }

    public function test_staff_token_authenticates_regular_endpoints(): void
    {
        // A staff session is a normal bearer token; personal wallet routes
        // still work because only business accounts lack a personal wallet.
        $staff = $this->staff();
        $token = $this->postJson('/api/login', ['email' => $staff->email, 'password' => 'password'])
            ->json('data.access_token');

        // Tests reuse the application; reset guards so each request
        // authenticates against ITS OWN bearer token (production gets a
        // fresh process per request).
        $this->app['auth']->forgetGuards();

        $this->withHeaders(['Authorization' => 'Bearer '.$token])->getJson('/api/wallet')
            ->assertStatus(200)
            ->assertJsonPath('data.owner', 'user');
    }

    public function test_login_reports_role_and_memberships_for_each_account_kind(): void
    {
        $plain = User::factory()->create();
        $this->postJson('/api/login', ['email' => $plain->email, 'password' => 'password'])
            ->assertStatus(200)
            ->assertJsonPath('data.user.role', 'user')
            ->assertJsonCount(0, 'data.businesses');

        $business = Businesses::create([
            'slug' => 'bengkit-roles',
            'name' => 'Bengkit',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);
        $businessUser = User::factory()->business()->create();
        EmployeeBusiness::create([
            'user_id' => $businessUser->id,
            'businesses_id' => $business->id,
            'role' => EmployeeBusinessEnum::Owner,
        ]);
        $this->postJson('/api/login', ['email' => $businessUser->email, 'password' => 'password'])
            ->assertStatus(200)
            ->assertJsonPath('data.user.role', 'business')
            ->assertJsonPath('data.businesses.0.slug', 'bengkit-roles')
            ->assertJsonPath('data.businesses.0.role', 'owner');
    }

    public function test_staff_login_rejects_bad_credentials_and_blocked_accounts(): void
    {
        // Unknown email and wrong password share one message; a blocked staff
        // account is refused after the credentials pass.
        $staff = $this->staff();

        $this->postJson('/api/login', ['email' => $staff->email, 'password' => 'wrong-password'])
            ->assertStatus(401)
            ->assertJsonPath('message', __('auth.failed'));
        $this->postJson('/api/login', ['email' => 'ghost@example.test', 'password' => 'password'])
            ->assertStatus(401);

        $blocked = $this->staff(['status' => UserStatusEnum::Blocked->value]);
        $this->postJson('/api/login', ['email' => $blocked->email, 'password' => 'password'])
            ->assertStatus(403)
            ->assertJsonPath('message', __('auth.login.blocked'));
    }

    public function test_public_registration_never_creates_staff_accounts(): void
    {
        // Both self-service sign-up paths stay below the staff role.
        $this->postJson('/api/register', [
            'name' => 'Shopper',
            'email' => 'shopper@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(201);

        $this->assertSame(
            UserAccountRoleEnum::User,
            User::where('email', 'shopper@example.test')->firstOrFail()->role,
        );
    }
}
