<?php

namespace App\Enums;

/**
 * Kinds of wallet transactions shown in the wallet history.
 */
enum WalletTransactionType: string
{
    /**
     * Balance added to the wallet.
     */
    case Topup = 'topup';

    /**
     * Balance moved out of the wallet to a bank account.
     */
    case Withdrawal = 'withdrawal';

    /**
     * Balance spent on a transaction inside the application.
     */
    case Expense = 'expense';
}
