<?php

namespace Tests\Feature;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\OtpPurposeEnum;
use App\Enums\UserAccountRoleEnum;
use App\Enums\UserStatusEnum;
use App\Jobs\SendBusinessWelcomeJob;
use App\Jobs\SendOtpJob;
use App\Mail\OtpMail;
use App\Models\Businesses;
use App\Models\EmployeeBusiness;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Covers the one-time-code email verification and password reset endpoints,
 * the account.verified feature gate and the business owner welcome trigger,
 * on the sqlite in-memory test database.
 */
class VerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // createToken() requires a personal access grant client to exist.
        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));
    }

    private function issueOtp(
        User $user,
        OtpPurposeEnum $purpose,
        string $code = '123456',
        bool $expired = false,
    ): OtpCode {
        return OtpCode::create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => $expired ? now()->subMinute() : now()->addMinutes(10),
            'used' => false,
        ]);
    }

    private function pendingUser(array $attributes = []): User
    {
        return User::factory()->create(
            array_merge(['status' => UserStatusEnum::Pending->value, 'email_verified_at' => null], $attributes)
        );
    }

    private function bearer(User $user): array
    {
        return ['Authorization' => 'Bearer ' . $user->createToken('api')->accessToken];
    }

    private function business(string $slug = 'bengkit-ab12cd34ef'): Businesses
    {
        return Businesses::create([
            'slug' => $slug,
            'name' => 'Bengkit',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);
    }

    public function test_email_verification_code_marks_account_verified(): void
    {
        $user = $this->pendingUser();
        $otp = $this->issueOtp($user, OtpPurposeEnum::VerifyEmail);

        $this->withHeaders($this->bearer($user))
            ->postJson('/api/email/verification/confirm', ['otp' => '123456'])
            ->assertStatus(200)
            ->assertJsonPath('data.profile', 'individual')
            ->assertJsonPath('data.business', null);

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(UserStatusEnum::Verified->value, (int) $user->status);
        $this->assertTrue($otp->refresh()->used);
    }

    public function test_wrong_and_expired_codes_are_rejected_without_verifying(): void
    {
        $user = $this->pendingUser();
        $this->issueOtp($user, OtpPurposeEnum::VerifyEmail, '123456', expired: true);

        $this->withHeaders($this->bearer($user))
            ->postJson('/api/email/verification/confirm', ['otp' => '123456'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('auth.otp.invalid'));

        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_code_locks_after_five_wrong_attempts(): void
    {
        $user = $this->pendingUser();
        $this->issueOtp($user, OtpPurposeEnum::VerifyEmail);
        $auth = $this->bearer($user);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->app['auth']->forgetGuards();
            $this->withHeaders($auth)
                ->postJson('/api/email/verification/confirm', ['otp' => '000000'])
                ->assertStatus(422)
                ->assertJsonPath('message', __('auth.otp.invalid'));
        }

        $this->app['auth']->forgetGuards();
        $this->withHeaders($auth)
            ->postJson('/api/email/verification/confirm', ['otp' => '123456'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('auth.otp.exhausted'));

        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_send_replaces_the_previous_code_and_mails_the_new_one(): void
    {
        Mail::fake();
        $user = $this->pendingUser();
        $old = $this->issueOtp($user, OtpPurposeEnum::VerifyEmail);

        $this->withHeaders($this->bearer($user))
            ->postJson('/api/email/verification/send')
            ->assertStatus(200)
            ->assertJsonPath('message', __('auth.verification.code_sent'));

        // Run the queued job inline to check what is delivered.
        (new SendOtpJob($user, OtpPurposeEnum::VerifyEmail))->handle(app(OtpService::class));

        $this->assertTrue($old->refresh()->used);
        $this->assertSame(1, OtpCode::query()->where('user_id', $user->id)->where('used', false)->count());
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->purpose === OtpPurposeEnum::VerifyEmail
                && preg_match('/^\d{6}$/', $mail->code) === 1;
        });
    }

    public function test_send_is_refused_for_an_already_verified_account(): void
    {
        $user = User::factory()->create();

        $this->withHeaders($this->bearer($user))
            ->postJson('/api/email/verification/send')
            ->assertStatus(422)
            ->assertJsonPath('message', __('auth.verification.already_verified'));
    }

    public function test_unverified_and_blocked_accounts_are_gated_from_features(): void
    {
        $unverified = $this->pendingUser();
        $this->withHeaders($this->bearer($unverified))
            ->getJson('/api/payment-methods')
            ->assertStatus(403)
            ->assertJsonPath('message', __('auth.access.unverified'));

        $this->app['auth']->forgetGuards();
        $blocked = User::factory()->create(['status' => UserStatusEnum::Blocked->value]);
        $this->withHeaders($this->bearer($blocked))
            ->getJson('/api/payment-methods')
            ->assertStatus(403)
            ->assertJsonPath('message', __('auth.access.blocked'));

        $this->app['auth']->forgetGuards();
        $verified = User::factory()->create();
        $this->withHeaders($this->bearer($verified))
            ->getJson('/api/payment-methods')
            ->assertStatus(200);
    }

    public function test_business_owner_verification_queues_welcome_email(): void
    {
        Queue::fake();
        $user = $this->pendingUser(['role' => UserAccountRoleEnum::Business]);
        $business = $this->business();
        EmployeeBusiness::create([
            'user_id' => $user->id,
            'businesses_id' => $business->id,
            'role' => EmployeeBusinessEnum::Owner,
        ]);
        $this->issueOtp($user, OtpPurposeEnum::VerifyEmail);

        $this->withHeaders($this->bearer($user))
            ->postJson('/api/email/verification/confirm', ['otp' => '123456'])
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
        $business = $this->business();
        EmployeeBusiness::create([
            'user_id' => $user->id,
            'businesses_id' => $business->id,
            'role' => EmployeeBusinessEnum::Mechanic,
        ]);
        $this->issueOtp($user, OtpPurposeEnum::VerifyEmail);

        $this->withHeaders($this->bearer($user))
            ->postJson('/api/email/verification/confirm', ['otp' => '123456'])
            ->assertStatus(200)
            ->assertJsonPath('data.profile', 'business_employee')
            ->assertJsonPath('data.business.role', 'mechanic');

        Queue::assertNothingPushed();
    }

    public function test_password_reset_code_is_checked_then_consumed_by_reset(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $otp = $this->issueOtp($user, OtpPurposeEnum::PasswordReset, '654321');

        $this->postJson('/api/forgot-password/verify', ['email' => $user->email, 'otp' => '654321'])
            ->assertStatus(200)
            ->assertJsonPath('message', __('auth.password_reset.code_valid'));
        $this->assertFalse($otp->refresh()->used, 'Verify must not consume the code.');

        $this->postJson('/api/forgot-password/reset', [
            'email' => $user->email,
            'otp' => '654321',
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ])->assertStatus(200)
            ->assertJsonPath('message', __('auth.password_reset.success'));

        $this->assertTrue(Hash::check('rahasia-baru-123', $user->refresh()->password));
        $this->assertTrue($otp->refresh()->used);

        $this->postJson('/api/forgot-password/reset', [
            'email' => $user->email,
            'otp' => '654321',
            'password' => 'rahasia-lain-456',
            'password_confirmation' => 'rahasia-lain-456',
        ])->assertStatus(422)
            ->assertJsonPath('message', __('auth.otp.invalid'));
    }

    public function test_password_reset_with_wrong_code_leaves_password_unchanged(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $this->issueOtp($user, OtpPurposeEnum::PasswordReset, '654321');

        $this->postJson('/api/forgot-password/reset', [
            'email' => $user->email,
            'otp' => '111111',
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ])->assertStatus(422);

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_password_reset_code_check_for_unknown_email_is_refused_like_a_wrong_code(): void
    {
        $this->postJson('/api/forgot-password/verify', ['email' => 'ghost@example.test', 'otp' => '654321'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('auth.otp.invalid'));
    }

    public function test_business_registration_queues_verification_code(): void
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
                'province_id' => 1,
                'city_id' => 2,
                'full_address' => 'Jl. Merdeka 1',
                'latitude' => -6.9,
                'longitude' => 107.6,
                'postal_code' => '40115',
            ],
        ])->assertStatus(201);

        Queue::assertPushed(SendOtpJob::class, function (SendOtpJob $job) {
            return $job->purpose === OtpPurposeEnum::VerifyEmail
                && $job->user->email === 'rovino@example.test';
        });
    }
}
