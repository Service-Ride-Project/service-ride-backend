<?php

namespace Tests\Feature;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\UserAccountRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\VerificationCodeForEnum;
use App\Jobs\SendBusinessWelcomeJob;
use App\Jobs\SendVerificationCodeJob;
use App\Models\Businesses;
use App\Models\EmployeeBusiness;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Covers the magic-link verification endpoints end to end against the
 * sqlite in-memory test database.
 */
class VerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    private function issueCode(
        User $user,
        VerificationCodeForEnum $for,
        bool $expired = false,
        ?string $payload = null,
    ): VerificationCode {
        $code = new VerificationCode();
        $code->user()->associate($user);
        $code->uuid = (string) Str::uuid7();
        $code->for = $for->value;
        $code->payload = $payload;
        $code->expires_at = $expired ? now()->subMinute() : now()->addDay();
        $code->save();

        return $code;
    }

    private function pendingUser(array $attributes = []): User
    {
        return User::factory()->create(
            array_merge(['status' => UserStatusEnum::Pending->value, 'email_verified_at' => null], $attributes)
        );
    }

    public function test_individual_email_verification_success(): void
    {
        $user = $this->pendingUser();
        $code = $this->issueCode($user, VerificationCodeForEnum::VERIFY_MAIL);

        $response = $this->postJson('/api/verify/email', ['token' => $code->uuid]);

        $response->assertStatus(200)
            ->assertJsonPath('data.profile', 'individual')
            ->assertJsonPath('data.business', null);
        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(UserStatusEnum::Verified->value, (int) $user->status);
        $this->assertTrue($code->refresh()->used);
    }

    public function test_expired_and_reused_tokens_are_rejected(): void
    {
        $user = $this->pendingUser();

        $expired = $this->issueCode($user, VerificationCodeForEnum::VERIFY_MAIL, expired: true);
        $this->postJson('/api/verify/email', ['token' => $expired->uuid])
            ->assertStatus(422)
            ->assertJsonPath('message', __('auth.verification.expired_token'));

        $code = $this->issueCode($user, VerificationCodeForEnum::VERIFY_MAIL);
        $this->postJson('/api/verify/email', ['token' => $code->uuid])->assertStatus(200);
        $this->postJson('/api/verify/email', ['token' => $code->uuid])
            ->assertStatus(422)
            ->assertJsonPath('message', __('auth.verification.used_token'));
    }

    public function test_business_owner_verification_queues_welcome_email(): void
    {
        Queue::fake();
        $user = $this->pendingUser(['role' => UserAccountRoleEnum::Business]);
        $business = Businesses::create([
            'slug' => 'bengkit-ab12cd34ef',
            'name' => 'Bengkit',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);
        EmployeeBusiness::create([
            'user_id' => $user->id,
            'businesses_id' => $business->id,
            'role' => EmployeeBusinessEnum::Owner,
        ]);
        $code = $this->issueCode($user, VerificationCodeForEnum::VERIFY_MAIL);

        $this->postJson('/api/verify/email', ['token' => $code->uuid])
            ->assertStatus(200)
            ->assertJsonPath('data.profile', 'business_owner')
            ->assertJsonPath('data.business.slug', 'bengkit-ab12cd34ef')
            ->assertJsonPath('data.business.role', 'owner');

        Queue::assertPushed(SendBusinessWelcomeJob::class, 1);
    }

    public function test_business_employee_verification_queues_nothing(): void
    {
        Queue::fake();
        $user = $this->pendingUser(['role' => UserAccountRoleEnum::Business]);
        $business = Businesses::create([
            'slug' => 'bengkit-ab12cd34ef',
            'name' => 'Bengkit',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);
        EmployeeBusiness::create([
            'user_id' => $user->id,
            'businesses_id' => $business->id,
            'role' => EmployeeBusinessEnum::Mechanic,
        ]);
        $code = $this->issueCode($user, VerificationCodeForEnum::VERIFY_MAIL);

        $this->postJson('/api/verify/email', ['token' => $code->uuid])
            ->assertStatus(200)
            ->assertJsonPath('data.profile', 'business_employee')
            ->assertJsonPath('data.business.role', 'mechanic');

        Queue::assertNothingPushed();
    }

    public function test_forgot_password_check_then_reset(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $code = $this->issueCode($user, VerificationCodeForEnum::FORGOT_PASSWORD);

        $this->postJson('/api/verify/check', ['token' => $code->uuid])
            ->assertStatus(200)
            ->assertJsonPath('data.for', 'forgot_password');

        $this->postJson('/api/forgot-password/reset', [
            'token' => $code->uuid,
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ])->assertStatus(200);

        $this->assertTrue(Hash::check('rahasia-baru-123', $user->refresh()->password));

        $this->postJson('/api/forgot-password/reset', [
            'token' => $code->uuid,
            'password' => 'rahasia-lain-456',
            'password_confirmation' => 'rahasia-lain-456',
        ])->assertStatus(422);
    }

    public function test_change_email_confirm_adopts_payload_address(): void
    {
        $user = User::factory()->create(['email' => 'old@example.test']);
        $code = $this->issueCode($user, VerificationCodeForEnum::CHANGE_EMAIL, payload: 'new@example.test');

        $this->postJson('/api/change-email/confirm', ['token' => $code->uuid])
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'new@example.test');

        $this->assertSame('new@example.test', $user->refresh()->email);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_business_registration_queues_verification_link(): void
    {
        Queue::fake();

        $this->postJson('/api/business/register', [
            'name' => 'Rovino',
            'email' => 'rovino@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'business' => [
                'name' => 'Bengkit Berkah',
                'desc' => null,
                'logo' => null,
                'province_id' => 1,
                'city_id' => 2,
                'full_address' => 'Jl. Merdeka 1',
                'latitude' => -6.9,
                'longitude' => 107.6,
                'postal_code' => '40115',
            ],
        ])->assertStatus(201);

        Queue::assertPushed(SendVerificationCodeJob::class, function (SendVerificationCodeJob $job) {
            return $job->for === VerificationCodeForEnum::VERIFY_MAIL;
        });
        $this->assertSame(UserAccountRoleEnum::Business, User::where('email', 'rovino@example.test')->firstOrFail()->role);
    }
}
