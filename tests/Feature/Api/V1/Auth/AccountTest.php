<?php

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * Log in an account and return the access token.
 */
function accessTokenFor(User $user, string $deviceIdentifier = 'device-1'): string
{
    return test()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Password1!',
        'device_identifier' => $deviceIdentifier,
    ])->assertOk()->json('data.token.access_token');
}

it('returns the authenticated profile', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $token = accessTokenFor($user);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.user.id', $user->id);
});

it('updates the authenticated profile', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $token = accessTokenFor($user);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->patchJson('/api/v1/auth/me', [
            'name' => 'Nama Baru',
            'phone_number' => '089999999999',
        ])
        ->assertOk()
        ->assertJsonPath('data.user.name', 'Nama Baru')
        ->assertJsonPath('data.user.phone_number', '089999999999');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Nama Baru',
        'phone_number' => '089999999999',
    ]);
});

it('changes the password and revokes other devices', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $token = accessTokenFor($user, 'device-1');
    accessTokenFor($user, 'device-2');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/change-password', [
            'current_password' => 'Password1!',
            'password' => 'NewPassword1!',
            'password_confirmation' => 'NewPassword1!',
        ])->assertOk();

    expect(Hash::check('NewPassword1!', $user->fresh()->password))->toBeTrue()
        ->and(Device::query()->where('device_identifier', 'device-1')->firstOrFail()->revoked_at)->toBeNull()
        ->and(Device::query()->where('device_identifier', 'device-2')->firstOrFail()->revoked_at)->not->toBeNull();
});

it('rejects a wrong current password', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $token = accessTokenFor($user);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/change-password', [
            'current_password' => 'WrongPassword1!',
            'password' => 'NewPassword1!',
            'password_confirmation' => 'NewPassword1!',
        ])->assertUnprocessable()
        ->assertJsonValidationErrors('current_password');
});

it('lists and revokes devices', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $token = accessTokenFor($user, 'device-1');
    accessTokenFor($user, 'device-2');

    $devices = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/auth/devices')
        ->assertOk()
        ->json('data.devices');

    expect($devices)->toHaveCount(2);

    $otherDevice = Device::query()->where('device_identifier', 'device-2')->firstOrFail();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson('/api/v1/auth/devices/'.$otherDevice->id)
        ->assertOk();

    expect($otherDevice->fresh()->revoked_at)->not->toBeNull();
});

it('expires stateless access tokens', function () {
    $user = User::factory()->create(['password' => 'Password1!']);
    $token = accessTokenFor($user);

    $this->travel(16)->minutes();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});
