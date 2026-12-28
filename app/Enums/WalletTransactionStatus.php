<?php

namespace App\Enums;

/**
 * Statuses shared by top ups, withdrawals and expenses in the wallet history. Stored as an integer in the database.
 */
enum WalletTransactionStatus: int
{
    /**
     * Waiting to be processed, for example a withdrawal within its 7 working day window.
     */
    case Pending = 1;

    /**
     * Finished successfully.
     */
    case Completed = 2;

    /**
     * Did not go through because of an error.
     */
    case Failed = 3;

    /**
     * Cancelled before it was completed.
     */
    case Cancelled = 4;
}
