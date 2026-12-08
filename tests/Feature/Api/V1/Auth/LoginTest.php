<?php

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Attempt to log in with the given email and password.
 */
function loginAs(string $email = 'login@example.com', string $password = 'Password1!', string $device = 'device-1')
{
    return test()->postJson('/api/v1/auth/login', [
        'email' => $email,
        'password' => $password,
        'device_identifier' => $device,
        'device_name' => 'iPhone 15',
        'platform' => 'ios',
    ]);
}

it('logs in an active account and issues a token pair', function () {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'Password1!',
    ]);

    $response = loginAs();

    $response->assertOk()
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonStructure([
            'data' => [
                'user' => ['id', 'name', 'email', 'phone_number', 'role', 'status'],
                'token' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                    'expires_at',
                    'refresh_token',
                    'refresh_token_expires_at',
                ],
            ],
        ]);

    $this->assertDatabaseHas('devices', [
        'user_id' => $user->id,
        'device_identifier' => 'device-1',
        'platform' => 'ios',
    ]);

    $this->assertDatabaseCount('refresh_tokens', 1);
});

it('authenticates requests with the access token', function () {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'Password1!',
    ]);

    $token = loginAs()->json('data.token.access_token');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.user.id', $user->id);
});

it('rejects requests without an access token', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});

it('rejects an invalid password', function () {
    User::factory()->create(['email' => 'login@example.com']);

    loginAs('login@example.com', 'wrong-password')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('rejects an unverified email', function () {
    User::factory()->unverified()->create([
        'email' => 'login@example.com',
        'password' => 'Password1!',
    ]);

    loginAs()->assertForbidden()
        ->assertJsonPath('code', 'email_not_verified');
});

it('rejects an account that is not active', function () {
    User::factory()->pending()->create([
        'email' => 'login@example.com',
        'password' => 'Password1!',
    ]);

    loginAs()->assertForbidden()
        ->assertJsonPath('code', 'account_not_active')
        ->assertJsonPath('status', UserStatus::Pending->value);
});

it('rejects a suspended account', function () {
    User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'Password1!',
        'status' => UserStatus::Suspended,
    ]);

    loginAs()->assertForbidden()
        ->assertJsonPath('code', 'account_not_active')
        ->assertJsonPath('status', UserStatus::Suspended->value);
});
