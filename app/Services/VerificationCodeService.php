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
}
