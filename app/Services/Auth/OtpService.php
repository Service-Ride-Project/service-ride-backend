<?php

namespace App\Services\Auth;

use App\Enums\OtpPurpose;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class OtpService
{
    /**
     * Issue a six digit OTP for the account, or return null while still in cooldown.
     */
    public function issue(User $user, OtpPurpose $purpose): ?string
    {
        $model = $purpose->modelClass();
        $cooldown = (int) config('auth.api.otp_resend_cooldown');

        $latest = $model::query()
            ->where('user_id', $user->id)
            ->latest()
            ->first();

        if ($latest && $latest->created_at->gt(now()->subSeconds($cooldown))) {
            return null;
        }

        $model::query()
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        $model::create([
            'user_id' => $user->id,
            'code_hash' => hash('sha256', $code),
            'attempt_count' => 0,
            'expires_at' => now()->addMinutes((int) config('auth.api.otp_ttl')),
            'consumed_at' => null,
        ]);

        return $code;
    }

    /**
     * Verify an OTP code for the account.
     *
     * @throws ValidationException
     */
    public function verify(User $user, OtpPurpose $purpose, string $code): void
    {
        $model = $purpose->modelClass();

        $otp = $model::query()
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->latest()
            ->first();

        if (! $otp || $otp->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        if ($otp->attempt_count >= (int) config('auth.api.otp_max_attempts')) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Silakan minta kode OTP baru.',
            ]);
        }

        if (! hash_equals($otp->code_hash, hash('sha256', $code))) {
            $otp->increment('attempt_count');

            throw ValidationException::withMessages([
                'code' => 'Kode OTP yang Anda masukkan salah.',
            ]);
        }

        $otp->forceFill(['consumed_at' => now()])->save();
    }
}
