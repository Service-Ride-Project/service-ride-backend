<?php

namespace App\Enums;

enum WalletTransactionTypeEnum: int
{
    case Topup = 1;
    case Withdrawal = 2;
    case Purchase = 3;
    case Refund = 4;
    case Settlement = 5;

    /**
     * Consumer-facing token (snake case of the case name).
     *
     * @return string e.g. "topup", "withdrawal".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
