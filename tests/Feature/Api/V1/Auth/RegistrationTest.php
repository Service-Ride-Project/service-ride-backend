<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Register a customer account for the tests.
 *
 * @return array<string, mixed>
 */
function registerCustomer(array $overrides = []): array
{
    return test()->postJson('/api/v1/auth/register', array_merge([
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'phone_number' => '081234567890',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ], $overrides))->json('data');
}

it('registers a customer and creates an email verification otp', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'phone_number' => '081234567890',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.user.email', 'budi@example.com')
        ->assertJsonPath('data.user.role', UserRole::User->value)
        ->assertJsonPath('data.user.status', UserStatus::Pending->value)
        ->assertJsonStructure(['data' => ['debug_otp']]);

    $user = User::query()->where('email', 'budi@example.com')->firstOrFail();

    expect($user->email_verified_at)->toBeNull()
        ->and($user->status)->toBe(UserStatus::Pending);

    $this->assertDatabaseHas('email_verification_otps', [
        'user_id' => $user->id,
    ]);
});

it('rejects duplicate email addresses', function () {
    User::factory()->create(['email' => 'budi@example.com']);

    $this->postJson('/api/v1/auth/register', [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('verifies the email and activates the customer account', function () {
    $registration = registerCustomer();

    $response = $this->postJson('/api/v1/auth/verify-email', [
        'email' => 'budi@example.com',
        'code' => $registration['debug_otp'],
    ]);

    $response->assertOk()
        ->assertJsonPath('data.user.email', 'budi@example.com')
        ->assertJsonPath('data.user.status', UserStatus::Active->value);

    $user = User::query()->where('email', 'budi@example.com')->firstOrFail();

    expect($user->email_verified_at)->not->toBeNull()
        ->and($user->status)->toBe(UserStatus::Active);

    expect(EmailVerificationOtp::query()->whereNotNull('consumed_at')->count())->toBe(1);
});

it('rejects an expired verification code', function () {
    $registration = registerCustomer();

    EmailVerificationOtp::query()->update(['expires_at' => now()->subMinute()]);

    $this->postJson('/api/v1/auth/verify-email', [
        'email' => 'budi@example.com',
        'code' => $registration['debug_otp'],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('code');
});

it('locks the otp after too many failed attempts', function () {
    $registration = registerCustomer();

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/auth/verify-email', [
            'email' => 'budi@example.com',
            'code' => '000000',
        ])->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/verify-email', [
        'email' => 'budi@example.com',
        'code' => $registration['debug_otp'],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('code');
});

it('resends the verification code after the cooldown', function () {
    registerCustomer();

    $this->travel(2)->minutes();

    $this->postJson('/api/v1/auth/email/verification-notification', [
        'email' => 'budi@example.com',
    ])->assertOk()
        ->assertJsonStructure(['data' => ['debug_otp']]);
});
