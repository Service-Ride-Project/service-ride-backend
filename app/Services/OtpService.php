<?php

namespace App\Services;

use App\Enums\OtpCheckResultEnum;
use App\Enums\OtpPurposeEnum;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Issues and checks one-time numeric codes for email verification and
 * password reset.
 *
 * Codes are six digits, stored only as hashes, valid for CODE_TTL_MINUTES and
 * locked after MAX_ATTEMPTS wrong submissions. Issuing a new code for a
 * purpose invalidates every earlier unused code of that purpose.
 */
class OtpService
{
    public const CODE_TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    /**
     * Creates a fresh code for one user and purpose and returns it in plain
     * text, exactly once, for delivery. Only its hash is persisted.
     *
     * @param User $user Account the code belongs to.
     * @param OtpPurposeEnum $purpose Purpose the code is valid for.
     * @return string Six-digit numeric code, from 100000 to 999999.
     * @throws \Illuminate\Database\QueryException When the code row cannot be
     *         written, e.g. the database is unreachable.
     */
    public function issue(User $user, OtpPurposeEnum $purpose): string
    {
        OtpCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose->value)
            ->where('used', false)
            ->update(['used' => true, 'updated_at' => now()]);

        $code = (string) random_int(100000, 999999);

        OtpCode::query()->create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            'used' => false,
        ]);

        return $code;
    }

    /**
     * Checks a submitted code without consuming it. Used by the step that
     * only confirms the code before the user enters the rest of the form.
     *
     * @param User $user Account the code was issued to.
     * @param OtpPurposeEnum $purpose Purpose the caller is serving.
     * @param string $code Six digits exactly as submitted by the user.
     * @return OtpCheckResultEnum Valid when the code matches; Invalid for a
     *         wrong or missing/expired code; Exhausted once the active code
     *         reached MAX_ATTEMPTS. A wrong submission counts as an attempt.
     * @throws \Throwable When the database transaction fails; no attempt is kept then.
     */
    public function validate(User $user, OtpPurposeEnum $purpose, string $code): OtpCheckResultEnum
    {
        return $this->evaluate($user, $purpose, $code, false);
    }

    /**
     * Checks a submitted code and consumes it on success, in one locked
     * transaction, so a code can never be redeemed twice.
     *
     * @param User $user Account the code was issued to.
     * @param OtpPurposeEnum $purpose Purpose the caller is serving.
     * @param string $code Six digits exactly as submitted by the user.
     * @return OtpCheckResultEnum Valid when the code matched and is now used;
     *         Invalid or Exhausted otherwise (see validate()).
     * @throws \Throwable When the database transaction fails; nothing is consumed then.
     */
    public function redeem(User $user, OtpPurposeEnum $purpose, string $code): OtpCheckResultEnum
    {
        return $this->evaluate($user, $purpose, $code, true);
    }

    /**
     * Shared check for validate() and redeem().
     *
     * @param User $user Account the code was issued to.
     * @param OtpPurposeEnum $purpose Purpose the caller is serving.
     * @param string $code Submitted digits.
     * @param bool $consume True to mark the matching code as used.
     * @return OtpCheckResultEnum Outcome as documented on validate().
     * @throws \Throwable When the database transaction fails.
     */
    private function evaluate(User $user, OtpPurposeEnum $purpose, string $code, bool $consume): OtpCheckResultEnum
    {
        return DB::transaction(function () use ($user, $purpose, $code, $consume) {
            $active = OtpCode::query()
                ->where('user_id', $user->id)
                ->where('purpose', $purpose->value)
                ->where('used', false)
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($active === null) {
                return OtpCheckResultEnum::Invalid;
            }

            if ($active->attempts >= self::MAX_ATTEMPTS) {
                return OtpCheckResultEnum::Exhausted;
            }

            if (!Hash::check($code, $active->code_hash)) {
                $active->increment('attempts');

                return OtpCheckResultEnum::Invalid;
            }

            if ($consume) {
                $active->update(['used' => true]);
            }

            return OtpCheckResultEnum::Valid;
        });
    }
}
