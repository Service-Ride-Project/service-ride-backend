<?php

namespace App\Enums;

/**
 * Statuses a wallet withdrawal goes through from request to payout.
 */
enum WalletWithdrawalStatus: string
{
    /**
     * Requested and waiting for processing, within the 7 working day window.
     */
    case Pending = 'pending';

    /**
     * Cancelled before the payout was made.
     */
    case Cancelled = 'cancelled';

    /**
     * Paid out to the bank account.
     */
    case Completed = 'completed';
}
