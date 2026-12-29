<?php

namespace App\Services;

use App\Models\User;
use App\Support\TwoFactor\Totp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Autentikasi dua faktor dengan TOTP. Secret disimpan terenkripsi (cast "encrypted").
 * Kode pemulihan disimpan sebagai hash dan hanya ditampilkan sekali saat dibuat.
 */
class TwoFactorService
{
    private const RECOVERY_CODE_COUNT = 8;

    public function status(User $user): array
    {
        return [
            'enabled' => $user->two_factor_confirmed_at !== null,
            'pending' => $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null,
            'recovery_codes_left' => count($this->recoveryHashes($user)),
        ];
    }

    /** Buat secret baru yang belum aktif. Mengembalikan secret dan URI untuk aplikasi authenticator. */
    public function setup(User $user): array
    {
        if ($user->two_factor_confirmed_at !== null) {
            throw new HttpException(422, __('security.two_factor.already_enabled'));
        }

        $secret = Totp::generateSecret();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => null])->save();

        return [
            'secret' => $secret,
            'otpauth_url' => Totp::uri($secret, $user->email, config('app.name')),
        ];
    }

    /** Aktifkan MFA setelah kode pertama dari aplikasi cocok. Mengembalikan kode pemulihan sekali saja. */
    public function confirm(User $user, string $code): array
    {
        if ($user->two_factor_secret === null || $user->two_factor_confirmed_at !== null) {
            throw new HttpException(422, __('security.two_factor.no_pending_setup'));
        }

        if (! Totp::verify($user->two_factor_secret, $code)) {
            throw new HttpException(422, __('security.two_factor.invalid_code'));
        }

        $plain = $this->newRecoveryCodes();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => json_encode(array_map(fn ($c) => Hash::make($c), $plain)),
        ])->save();

        return $plain;
    }

    /** Buat ulang kode pemulihan. Kode lama tidak berlaku lagi. */
    public function regenerateRecoveryCodes(User $user): array
    {
        $this->ensureEnabled($user);

        $plain = $this->newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => json_encode(array_map(fn ($c) => Hash::make($c), $plain))])->save();

        return $plain;
    }

    /** Matikan MFA. Kode TOTP yang berlaku wajib diisi sebagai bukti. */
    public function disable(User $user, string $code): void
    {
        $this->ensureEnabled($user);

        if (! Totp::verify($user->two_factor_secret, $code)) {
            throw new HttpException(422, __('security.two_factor.invalid_code'));
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();
    }

    /** Cek kode TOTP atau kode pemulihan saat login. Kode pemulihan yang dipakai langsung dihapus. */
    public function verifyLogin(User $user, ?string $code, ?string $recoveryCode): bool
    {
        if ($user->two_factor_confirmed_at === null) {
            return false;
        }

        if ($code !== null && $code !== '') {
            return Totp::verify($user->two_factor_secret, $code);
        }

        if ($recoveryCode === null || $recoveryCode === '') {
            return false;
        }

        $hashes = $this->recoveryHashes($user);
        foreach ($hashes as $index => $hash) {
            if (Hash::check(strtoupper(trim($recoveryCode)), $hash)) {
                unset($hashes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => json_encode(array_values($hashes))])->save();

                return true;
            }
        }

        return false;
    }

    private function ensureEnabled(User $user): void
    {
        if ($user->two_factor_confirmed_at === null) {
            throw new HttpException(422, __('security.two_factor.not_enabled'));
        }
    }

    /** @return array<int, string> */
    private function recoveryHashes(User $user): array
    {
        return json_decode($user->two_factor_recovery_codes ?? '[]', true) ?: [];
    }

    /** @return array<int, string> */
    private function newRecoveryCodes(): array
    {
        return collect(range(1, self::RECOVERY_CODE_COUNT))
            ->map(fn () => strtoupper(Str::random(4).'-'.Str::random(4)))
            ->all();
    }
}
