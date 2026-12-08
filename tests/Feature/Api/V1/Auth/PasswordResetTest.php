<?php

use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('creates a password reset otp for a registered email', function () {
    User::factory()->create(['email' => 'reset@example.com']);

    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'reset@example.com',
    ])->assertOk()
        ->assertJsonStructure(['data' => ['debug_otp']]);

    $this->assertDatabaseHas('password_reset_otps', [
        'user_id' => User::query()->where('email', 'reset@example.com')->value('id'),
    ]);
});

it('does not reveal whether an email is registered', function () {
    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'unknown@example.com',
    ])->assertOk()
        ->assertJsonMissingPath('data.debug_otp');
});

it('resets the password with a valid otp and revokes all sessions', function () {
    $user = User::factory()->create([
        'email' => 'reset@example.com',
        'password' => 'Password1!',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'reset@example.com',
        'password' => 'Password1!',
        'device_identifier' => 'device-1',
    ])->assertOk();

    $code = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'reset@example.com',
    ])->json('data.debug_otp');

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => 'reset@example.com',
        'code' => $code,
        'password' => 'NewPassword1!',
        'password_confirmation' => 'NewPassword1!',
    ])->assertOk();

    expect(Hash::check('NewPassword1!', $user->fresh()->password))->toBeTrue();

    $this->assertDatabaseCount('refresh_tokens', 1);
    $this->assertDatabaseHas('refresh_tokens', [
        'user_id' => $user->id,
        'revoked_reason' => 'password_reset',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'reset@example.com',
        'password' => 'NewPassword1!',
        'device_identifier' => 'device-1',
    ])->assertOk();
});

it('rejects an invalid password reset otp', function () {
    User::factory()->create(['email' => 'reset@example.com']);

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => 'reset@example.com',
        'code' => '000000',
        'password' => 'NewPassword1!',
        'password_confirmation' => 'NewPassword1!',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('code');
});

it('rejects an expired password reset otp', function () {
    $user = User::factory()->create(['email' => 'reset@example.com']);
    PasswordResetOtp::factory()->expired()->create(['user_id' => $user->id]);

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => 'reset@example.com',
        'code' => '123456',
        'password' => 'NewPassword1!',
        'password_confirmation' => 'NewPassword1!',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('code');
});
