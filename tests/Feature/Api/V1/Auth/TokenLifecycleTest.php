<?php

use App\Models\Device;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Log in an account and return the issued token data.
 *
 * @return array<string, mixed>
 */
function loginForTokens(User $user, string $deviceIdentifier = 'device-1'): array
{
    return test()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Password1!',
        'device_identifier' => $deviceIdentifier,
    ])->assertOk()->json('data.token');
}

it('rotates the refresh token and revokes the previous one', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $tokens = loginForTokens($user);

    $response = $this->postJson('/api/v1/auth/refresh', [
        'refresh_token' => $tokens['refresh_token'],
        'device_identifier' => 'device-1',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['data' => ['token' => ['access_token', 'refresh_token']]]);

    $newTokens = $response->json('data.token');

    expect($newTokens['refresh_token'])->not->toBe($tokens['refresh_token']);

    $oldToken = RefreshToken::query()
        ->where('token_hash', hash('sha256', $tokens['refresh_token']))
        ->firstOrFail();

    expect($oldToken->revoked_at)->not->toBeNull()
        ->and($oldToken->revoked_reason)->toBe('rotated')
        ->and($oldToken->replaced_by_token_hash)->toBe(hash('sha256', $newTokens['refresh_token']));

    $this->withHeader('Authorization', 'Bearer '.$newTokens['access_token'])
        ->getJson('/api/v1/auth/me')
        ->assertOk();
});

it('revokes every token when a rotated refresh token is reused', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $tokens = loginForTokens($user);

    $this->postJson('/api/v1/auth/refresh', [
        'refresh_token' => $tokens['refresh_token'],
        'device_identifier' => 'device-1',
    ])->assertOk();

    $this->postJson('/api/v1/auth/refresh', [
        'refresh_token' => $tokens['refresh_token'],
        'device_identifier' => 'device-1',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('refresh_token');

    expect(RefreshToken::query()->whereNull('revoked_at')->count())->toBe(0);
});

it('rejects an expired refresh token', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $tokens = loginForTokens($user);

    RefreshToken::query()->update(['expires_at' => now()->subMinute()]);

    $this->postJson('/api/v1/auth/refresh', [
        'refresh_token' => $tokens['refresh_token'],
        'device_identifier' => 'device-1',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('refresh_token');
});

it('rejects a refresh token from a different device', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $tokens = loginForTokens($user);

    $this->postJson('/api/v1/auth/refresh', [
        'refresh_token' => $tokens['refresh_token'],
        'device_identifier' => 'device-2',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('refresh_token');
});

it('logs out and revokes the current device refresh tokens', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $tokens = loginForTokens($user);

    $this->withHeader('Authorization', 'Bearer '.$tokens['access_token'])
        ->postJson('/api/v1/auth/logout')
        ->assertOk();

    $device = Device::query()->where('device_identifier', 'device-1')->firstOrFail();

    expect($device->revoked_at)->not->toBeNull()
        ->and(RefreshToken::query()->whereNull('revoked_at')->count())->toBe(0);
});

it('logs out from every device', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $first = loginForTokens($user, 'device-1');
    loginForTokens($user, 'device-2');

    $this->withHeader('Authorization', 'Bearer '.$first['access_token'])
        ->postJson('/api/v1/auth/logout-all')
        ->assertOk();

    expect(Device::query()->whereNull('revoked_at')->count())->toBe(0)
        ->and(RefreshToken::query()->whereNull('revoked_at')->count())->toBe(0);
});
