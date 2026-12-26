<?php

namespace App\Enums;

/**
 * Result code of a WalletService money action (not a database column).
 *
 * Controllers map a case to its message by translating 'wallet.' . wire(),
 * so the existing lang keys (wallet.unavailable, wallet.below_min, ...)
 * stay the single source of wording.
 */
enum WalletActionResultEnum: int
{
    case Ok = 1;
    case Unavailable = 2;
    case BelowMin = 3;
    case AboveMax = 4;
    case Insufficient = 5;

    /**
     * @return string Snake-case token, e.g. "below_min"; doubles as the
     *         wallet lang-key suffix.
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
