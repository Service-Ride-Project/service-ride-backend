<?php

namespace App\Support\Auth;

use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AccessTokenService
{
    /**
     * Issue a signed, stateless access token for the given account and device.
     *
     * @return array{token: string, expires_at: Carbon, expires_in: int}
     */
    public function issue(User $user, Device $device): array
    {
        $issuedAt = now();
        $expiresAt = $issuedAt->copy()->addMinutes((int) config('auth.api.access_token_ttl'));

        $segments = [
            $this->encodeJson(['alg' => 'HS256', 'typ' => 'JWT']),
            $this->encodeJson([
                'sub' => $user->id,
                'did' => $device->id,
                'iat' => $issuedAt->getTimestamp(),
                'exp' => $expiresAt->getTimestamp(),
                'jti' => (string) Str::uuid(),
            ]),
        ];

        $signature = hash_hmac('sha256', implode('.', $segments), $this->secret(), true);
        $segments[] = $this->encodeRaw($signature);

        return [
            'token' => implode('.', $segments),
            'expires_at' => $expiresAt,
            'expires_in' => (int) $issuedAt->diffInSeconds($expiresAt),
        ];
    }

    /**
     * Validate the token signature and expiry, then return its claims.
     *
     * @return array{sub: string, did: string, iat: int, exp: int, jti: string}|null
     */
    public function parse(string $token): ?array
    {
        $segments = explode('.', $token);

        if (count($segments) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $segments;

        $expected = $this->encodeRaw(
            hash_hmac('sha256', $header.'.'.$payload, $this->secret(), true)
        );

        if (! hash_equals($expected, $signature)) {
            return null;
        }

        $claims = json_decode($this->decodeRaw($payload), true);

        if (! is_array($claims) || ! isset($claims['sub'], $claims['did'], $claims['exp'])) {
            return null;
        }

        if ((int) $claims['exp'] < now()->getTimestamp()) {
            return null;
        }

        return $claims;
    }

    /**
     * Get the signing secret derived from the application key.
     */
    private function secret(): string
    {
        return hash('sha256', (string) config('app.key'), true);
    }

    /**
     * Encode an array as a base64url JSON segment.
     *
     * @param  array<string, mixed>  $value
     */
    private function encodeJson(array $value): string
    {
        return $this->encodeRaw(json_encode($value, JSON_UNESCAPED_SLASHES));
    }

    /**
     * Encode raw bytes as a base64url string.
     */
    private function encodeRaw(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /**
     * Decode a base64url string back to raw bytes.
     */
    private function decodeRaw(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }
}
