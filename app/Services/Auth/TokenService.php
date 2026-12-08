<?php

namespace App\Services\Auth;

use App\Models\Device;
use App\Models\RefreshToken;
use App\Models\User;
use App\Support\Auth\AccessTokenService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TokenService
{
    public function __construct(private readonly AccessTokenService $accessTokens) {}

    /**
     * Issue a new access token and refresh token pair for the account and device.
     *
     * @param  array{device_identifier: string, device_name?: string|null, platform?: string|null}  $deviceData
     * @return array<string, mixed>
     */
    public function issue(User $user, array $deviceData): array
    {
        return DB::transaction(function () use ($user, $deviceData) {
            $device = $this->resolveDevice($user, $deviceData);
            $refreshToken = $this->createRefreshToken($user, $device);
            $accessToken = $this->accessTokens->issue($user, $device);

            return $this->format($accessToken, $refreshToken);
        });
    }

    /**
     * Rotate an existing refresh token into a fresh token pair.
     *
     * @param  array{device_identifier: string, device_name?: string|null, platform?: string|null}  $deviceData
     * @return array<string, mixed>
     */
    public function rotate(string $rawRefreshToken, array $deviceData): array
    {
        $refreshToken = RefreshToken::query()
            ->with('device')
            ->where('token_hash', $this->hash($rawRefreshToken))
            ->first();

        if (! $refreshToken) {
            throw ValidationException::withMessages([
                'refresh_token' => 'Refresh token tidak valid.',
            ]);
        }

        if ($refreshToken->revoked_at !== null) {
            $this->revokeAll($refreshToken->user, 'reuse_detected');

            throw ValidationException::withMessages([
                'refresh_token' => 'Refresh token sudah tidak berlaku. Silakan login kembali.',
            ]);
        }

        if ($refreshToken->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'refresh_token' => 'Refresh token sudah kedaluwarsa. Silakan login kembali.',
            ]);
        }

        if ($refreshToken->device === null
            || $refreshToken->device->revoked_at !== null
            || $refreshToken->device->device_identifier !== $deviceData['device_identifier']) {
            throw ValidationException::withMessages([
                'refresh_token' => 'Refresh token tidak cocok dengan perangkat ini.',
            ]);
        }

        return DB::transaction(function () use ($refreshToken, $deviceData) {
            $device = $this->resolveDevice($refreshToken->user, $deviceData);
            $newRefreshToken = $this->createRefreshToken($refreshToken->user, $device);

            $refreshToken->forceFill([
                'revoked_at' => now(),
                'revoked_reason' => 'rotated',
                'replaced_by_token_hash' => $this->hash($newRefreshToken['token']),
            ])->save();

            $accessToken = $this->accessTokens->issue($refreshToken->user, $device);

            return $this->format($accessToken, $newRefreshToken);
        });
    }

    /**
     * Revoke every refresh token and device owned by the account.
     */
    public function revokeAll(User $user, string $reason): void
    {
        DB::transaction(function () use ($user, $reason) {
            RefreshToken::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'revoked_reason' => $reason]);

            Device::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'revoked_reason' => $reason]);
        });
    }

    /**
     * Revoke every device of the account except the given device.
     */
    public function revokeOtherDevices(User $user, ?string $keepDeviceId, string $reason): void
    {
        DB::transaction(function () use ($user, $keepDeviceId, $reason) {
            $deviceIds = Device::query()
                ->where('user_id', $user->id)
                ->when($keepDeviceId, fn ($query) => $query->whereKeyNot($keepDeviceId))
                ->pluck('id');

            RefreshToken::query()
                ->whereIn('device_id', $deviceIds)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'revoked_reason' => $reason]);

            Device::query()
                ->whereIn('id', $deviceIds)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'revoked_reason' => $reason]);
        });
    }

    /**
     * Revoke a single device and its refresh tokens.
     */
    public function revokeDevice(Device $device, string $reason): void
    {
        DB::transaction(function () use ($device, $reason) {
            $device->refreshTokens()
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'revoked_reason' => $reason]);

            $device->forceFill([
                'revoked_at' => now(),
                'revoked_reason' => $reason,
            ])->save();
        });
    }

    /**
     * Find or create the device that belongs to the account.
     *
     * @param  array{device_identifier: string, device_name?: string|null, platform?: string|null}  $deviceData
     */
    private function resolveDevice(User $user, array $deviceData): Device
    {
        $device = Device::query()->firstOrNew([
            'user_id' => $user->id,
            'device_identifier' => $deviceData['device_identifier'],
        ]);

        $device->fill([
            'device_name' => $deviceData['device_name'] ?? $device->device_name,
            'platform' => $deviceData['platform'] ?? $device->platform,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'last_used_at' => now(),
            'revoked_at' => null,
            'revoked_reason' => null,
        ])->save();

        return $device;
    }

    /**
     * Store a hashed refresh token and return the raw token.
     *
     * @return array{token: string, expires_at: Carbon}
     */
    private function createRefreshToken(User $user, Device $device): array
    {
        $rawToken = Str::random(80);
        $expiresAt = now()->addMinutes((int) config('auth.api.refresh_token_ttl'));

        RefreshToken::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'token_hash' => $this->hash($rawToken),
            'expires_at' => $expiresAt,
        ]);

        return [
            'token' => $rawToken,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Format the issued token pair for the API response.
     *
     * @param  array{token: string, expires_at: Carbon, expires_in: int}  $accessToken
     * @param  array{token: string, expires_at: Carbon}  $refreshToken
     * @return array<string, mixed>
     */
    private function format(array $accessToken, array $refreshToken): array
    {
        return [
            'access_token' => $accessToken['token'],
            'token_type' => 'Bearer',
            'expires_in' => $accessToken['expires_in'],
            'expires_at' => $accessToken['expires_at']->toIso8601String(),
            'refresh_token' => $refreshToken['token'],
            'refresh_token_expires_at' => $refreshToken['expires_at']->toIso8601String(),
        ];
    }

    /**
     * Hash a raw refresh token for storage and lookup.
     */
    private function hash(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }
}
