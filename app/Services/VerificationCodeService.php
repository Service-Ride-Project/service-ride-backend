<?php

namespace App\Services;

use App\Enums\VerificationCodeForEnum;
use App\Models\User;
use App\Models\VerificationCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Manages verification code (OTP) lifecycle: create, consume, purge.
 */
class VerificationCodeService
{
    /**
     * Verification code time-to-live, in minutes.
     */
    private const EXPIRES_IN_MINUTES = 5;

    /**
     * Create a new verification code (OTP) for a user.
     *
     * Unused codes of the same purpose are deleted first; both steps run in
     * one transaction so only one active code per purpose ever exists.
     *
     * @param User $user The user who will receive the verification code.
     * @param VerificationCodeForEnum $for The purpose of the code.
     *
     * @return VerificationCode The created code model with its `uuid`,
     *         `code`, and `expires_at` attributes filled.
     */
    public function create(User $user, VerificationCodeForEnum $for): VerificationCode
    {
        $forValue = $for->value;

        return DB::transaction(function () use ($user, $forValue): VerificationCode {
            // Delete unused previous codes so only one active code remains per purpose
            VerificationCode::query()
                ->where('user_id', $user->id)
                ->where('for', $forValue)
                ->where('used', false)
                ->delete();

            // Create the new OTP
            return VerificationCode::create([
                'uuid' => Str::uuid7()->toString(),
                'user_id' => $user->id,
                'code' => Str::random(8),
                'for' => $forValue,
                'expires_at' => Carbon::now()->addMinutes(self::EXPIRES_IN_MINUTES),
            ]);
        });
    }

    /**
     * Validate and consume a verification code in one step.
     *
     * Looks for an unused, non-expired code of the given purpose that matches
     * the submitted value and marks it as used so it cannot be replayed.
     *
     * @param User $user The code owner.
     * @param string $code The code submitted by the user.
     * @param VerificationCodeForEnum $for The expected purpose of the code.
     *
     * @return VerificationCode|null The consumed code model, or null when no
     *         active code matches (invalid, already used, or expired).
     */
    public function consume(User $user, string $code, VerificationCodeForEnum $for): ?VerificationCode
    {
        return DB::transaction(function () use ($user, $code, $for): ?VerificationCode {
            // Expiry is filtered in SQL, so it does not depend on how the
            // `timestamp` cast surfaces on the current Laravel version.
            $verificationCode = VerificationCode::query()
                ->where('user_id', $user->id)
                ->where('for', $for->value)
                ->where('used', false)
                ->where('code', $code)
                ->where('expires_at', '>', Carbon::now())
                ->latest()
                ->first();

            if ($verificationCode === null) {
                return null;
            }

            $verificationCode->used = true;
            $verificationCode->save();

            return $verificationCode;
        });
    }

    /**
     * Delete every verification code owned by a user (e.g. on account removal).
     */
    public function purge(User $user): void
    {
        VerificationCode::query()->where('user_id', $user->id)->delete();
    }
}
