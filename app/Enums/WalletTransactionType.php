<?php

namespace App\Enums;

/**
 * Kinds of wallet transactions shown in the wallet history. Stored as an integer in the database.
 */
enum WalletTransactionType: int
{
    /**
     * Balance added to the wallet.
     */
    case Topup = 1;

    /**
     * Balance moved out of the wallet to a bank account.
     */
    case Withdrawal = 2;

    /**
     * Balance spent on a marketplace order. Created by the system only, never by the user.
     */
    case Expense = 3;

}
