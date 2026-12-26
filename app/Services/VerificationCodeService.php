<?php

namespace App\Services;

use App\Enums\VerificationCodeForEnum;
use App\Models\VerificationCode;

/**
 * Single owner of verification_code table queries.
 */
class VerificationCodeService
{
    /**
     * Loads a verification record by token for one purpose, user attached.
     *
     * @param string $uuid The magic-link token exactly as submitted.
     * @param VerificationCodeForEnum $for Purpose the calling endpoint serves;
     *        records belonging to another purpose are treated as not found.
     * @return VerificationCode|null The record in any state (used/expired are
     *         the caller's business via consume()), with its user relation
     *         loaded, or null when the token is unknown or mismatched.
     */
    public function find(string $uuid, VerificationCodeForEnum $for): ?VerificationCode
    {
        return VerificationCode::query()
            ->with('user')
            ->where('uuid', $uuid)
            ->where('for', $for->value)
            ->first();
    }

    /**
     * Atomically marks a still-valid, not-yet-used record as used.
     *
     * The conditional UPDATE makes concurrent double-clicks safe: exactly one
     * caller wins even without a row lock.
     *
     * @param VerificationCode $code Record previously returned by find().
     * @return bool True when this call flipped used from false to true before
     *         the expiry timestamp; false when the record was consumed or
     *         expired in the meantime.
     */
    public function consume(VerificationCode $code): bool
    {
        return VerificationCode::query()
            ->where('id', $code->id)
            ->where('used', false)
            ->where('expires_at', '>', now())
            ->update(['used' => true, 'updated_at' => now()]) === 1;
    }

    /**
     * Invalidates every pending (unused) record of one purpose for a user.
     *
     * Used before re-issuing a link so exactly one emailed link can still
     * work. Already-used and naturally-expired rows are left untouched.
     *
     * @param \App\Models\User $user The account whose links are revoked.
     * @param VerificationCodeForEnum $for Only this purpose is invalidated.
     * @return int Number of records flipped to used.
     */
    public function invalidatePending(\App\Models\User $user, VerificationCodeForEnum $for): int
    {
        return VerificationCode::query()
            ->where('user_id', $user->id)
            ->where('for', $for->value)
            ->where('used', false)
            ->update(['used' => true, 'updated_at' => now()]);
    }
}
