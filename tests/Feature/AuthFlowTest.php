<?php

namespace Tests\Feature;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\UserAccountRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\VerificationCodeForEnum;
use App\Jobs\SendVerificationCodeJob;
use App\Models\Businesses;
use App\Models\EmployeeBusiness;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Covers the four public auth endpoints (register, user login, business
 * login, forgot-password) plus their 5-per-minute rate limit, on sqlite
 * in-memory.
 */
class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // createToken() requires a personal access grant client to exist.
        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));
    }

    private function business(array $overrides = []): Businesses
    {
        return Businesses::create(array_merge([
            'slug' => 'bengkit-' . strtolower(bin2hex(random_bytes(4))),
            'name' => 'Bengkit',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ], $overrides));
    }

    private function verifiedBusinessUser(Businesses $business, EmployeeBusinessEnum $role): User
    {
        $user = User::factory()->create([
            'role' => UserAccountRoleEnum::Business,
            'status' => UserStatusEnum::Verified->value,
        ]);
        EmployeeBusiness::create([
            'user_id' => $user->id,
            'businesses_id' => $business->id,
            'role' => $role,
        ]);

        return $user;
    }

    public function test_register_creates_unverified_account_and_queues_verify_link(): void
    {
        Queue::fake();

        $this->postJson('/api/register', [
            'name' => 'Rovino',
            'email' => 'rovino@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(201)
            ->assertJsonPath('data.user_id', fn ($id) => is_int($id));

        $user = User::where('email', 'rovino@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertSame(UserAccountRoleEnum::User, $user->role);
        Queue::assertPushed(SendVerificationCodeJob::class, function (SendVerificationCodeJob $job) use ($user) {
            return $job->for === VerificationCodeForEnum::VERIFY_MAIL && $job->user->is($user);
        });
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);

        $this->postJson('/api/register', [
            'name' => 'Anyone',
            'email' => 'taken@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_user_login_success_returns_bearer_token(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertStatus(200)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.not_verified_email', false)
            ->assertJsonStructure(['message', 'data' => ['access_token', 'token_type', 'expires_in', 'not_verified_email', 'user' => ['id', 'name', 'email']]]);
    }

    public function test_unverified_users_can_log_in_with_flag_on_both_endpoints(): void
    {
        $plain = User::factory()->unverified()->create();
        $this->postJson('/api/login', ['email' => $plain->email, 'password' => 'password'])
            ->assertStatus(200)
            ->assertJsonPath('data.not_verified_email', true)
            ->assertJsonPath('data.user.role', 'user');

        $business = $this->business();
        $user = User::factory()->unverified()->create(['role' => UserAccountRoleEnum::Business]);
        EmployeeBusiness::create([
            'user_id' => $user->id,
            'businesses_id' => $business->id,
            'role' => EmployeeBusinessEnum::Owner,
        ]);
        $this->postJson("/api/business/{$business->slug}/login", ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(200)
            ->assertJsonPath('data.not_verified_email', true)
            ->assertJsonPath('data.user.role', 'business')
            ->assertJsonPath('data.business.role', 'owner');
    }

    public function test_user_login_rejections(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertStatus(401);
        $this->postJson('/api/login', ['email' => 'ghost@example.test', 'password' => 'wrong-password'])
            ->assertStatus(401)
            ->assertJsonPath('message', __('auth.failed'));

        $blocked = User::factory()->create(['status' => UserStatusEnum::Blocked->value]);
        $this->postJson('/api/login', ['email' => $blocked->email, 'password' => 'password'])
            ->assertStatus(403)
            ->assertJsonPath('message', __('auth.login.blocked'));

        $business = $this->business();
        $businessUser = $this->verifiedBusinessUser($business, EmployeeBusinessEnum::Owner);
        $this->postJson('/api/login', ['email' => $businessUser->email, 'password' => 'password'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('auth.login.use_business_login'));
    }

    public function test_business_login_scopes_token_to_membership(): void
    {
        $business = $this->business();
        $other = $this->business();
        $owner = $this->verifiedBusinessUser($business, EmployeeBusinessEnum::Owner);
        $mechanic = $this->verifiedBusinessUser($business, EmployeeBusinessEnum::Mechanic);
        $stranger = $this->verifiedBusinessUser($other, EmployeeBusinessEnum::Operations);

        $this->postJson("/api/business/{$business->slug}/login", ['email' => $owner->email, 'password' => 'password'])
            ->assertStatus(200)
            ->assertJsonPath('data.business.slug', $business->slug)
            ->assertJsonPath('data.business.role', 'owner')
            ->assertJsonStructure(['message', 'data' => ['access_token', 'token_type', 'expires_in', 'user', 'business']]);

        $this->postJson("/api/business/{$business->slug}/login", ['email' => $mechanic->email, 'password' => 'password'])
            ->assertStatus(200)
            ->assertJsonPath('data.business.role', 'mechanic');

        $this->postJson("/api/business/{$business->slug}/login", ['email' => $stranger->email, 'password' => 'password'])
            ->assertStatus(403)
            ->assertJsonPath('message', __('auth.login.not_member'));

        $plain = User::factory()->create();
        $this->postJson("/api/business/{$business->slug}/login", ['email' => $plain->email, 'password' => 'password'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('auth.login.not_business_account'));

        $this->postJson('/api/business/no-such-slug/login', ['email' => $owner->email, 'password' => 'password'])
            ->assertStatus(404)
            ->assertJsonPath('message', __('auth.login.unknown_business'));
    }

    public function test_forgot_password_never_reveals_registration_state(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $known = $this->postJson('/api/forgot-password', ['email' => $user->email])
            ->assertStatus(200)
            ->assertJsonPath('message', __('auth.forgot_password.sent'));

        $unknown = $this->postJson('/api/forgot-password', ['email' => 'ghost@example.test'])
            ->assertStatus(200);
        $this->assertSame($known->json('message'), $unknown->json('message'));

        Queue::assertPushed(SendVerificationCodeJob::class, 1);
        Queue::assertPushed(SendVerificationCodeJob::class, function (SendVerificationCodeJob $job) use ($user) {
            return $job->for === VerificationCodeForEnum::FORGOT_PASSWORD && $job->user->is($user);
        });
    }

    public function test_auth_endpoints_are_rate_limited_to_five_per_minute(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/login', [])->assertStatus(422);
        }

        $this->postJson('/api/login', [])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Too Many Attempts.');
    }

    public function test_logout_revokes_only_the_current_token_and_works_while_unverified(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('api')->accessToken;
        $auth = ['Authorization' => 'Bearer ' . $token];

        $this->withHeaders($auth)->postJson('/api/logout')
            ->assertStatus(200)
            ->assertJsonPath('message', __('auth.logout.success'));

        // In-process tests reuse guard instances; production gets a fresh
        // guard per request. Reset so the next call re-validates the JWT.
        $this->app['auth']->forgetGuards();
        $this->withHeaders($auth)->postJson('/api/logout')->assertStatus(401);
        $this->app['auth']->forgetGuards();
        $this->withHeaders($auth)->getJson('/api/user')->assertStatus(401);

        // A second, unrelated token stays valid.
        $other = $user->createToken('business-x')->accessToken;
        $this->app['auth']->forgetGuards();
        $this->withHeaders(['Authorization' => 'Bearer ' . $other])
            ->getJson('/api/user')
            ->assertStatus(200)
            ->assertJsonPath('id', $user->id);
    }

    public function test_resend_verification_email_reissues_and_invalidates_pending_links(): void
    {
        Queue::fake();
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('api')->accessToken;
        $auth = ['Authorization' => 'Bearer ' . $token];

        $old = new VerificationCode();
        $old->user()->associate($user);
        $old->uuid = (string) Str::uuid7();
        $old->for = VerificationCodeForEnum::VERIFY_MAIL->value;
        $old->expires_at = now()->addDay();
        $old->save();

        $this->withHeaders($auth)->postJson('/api/verify/email/resend')
            ->assertStatus(200)
            ->assertJsonPath('message', __('auth.verification.resent'));

        $this->assertTrue((bool) $old->refresh()->used);
        Queue::assertPushed(SendVerificationCodeJob::class, function (SendVerificationCodeJob $job) use ($user) {
            return $job->for === VerificationCodeForEnum::VERIFY_MAIL && $job->user->is($user);
        });
    }

    public function test_resend_verification_email_requires_auth_and_verified_guard(): void
    {
        $this->postJson('/api/verify/email/resend')->assertStatus(401);

        $verified = User::factory()->create();
        $this->withToken($verified->createToken('api')->accessToken)
            ->postJson('/api/verify/email/resend')
            ->assertStatus(422)
            ->assertJsonPath('message', __('auth.verification.already_verified'));
    }
}
