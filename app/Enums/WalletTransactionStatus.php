<?php

namespace App\Enums;

/**
 * Statuses shared by top ups, withdrawals and expenses in the wallet history.
 */
enum WalletTransactionStatus: string
{
    /**
     * Waiting to be processed, for example a withdrawal within its 7 working day window.
     */
    case Pending = 'pending';

    /**
     * Finished successfully.
     */
    case Completed = 'completed';

    /**
     * Did not go through because of an error.
     */
    case Failed = 'failed';

    /**
     * Cancelled before it was completed.
     */
    case Cancelled = 'cancelled';
}
