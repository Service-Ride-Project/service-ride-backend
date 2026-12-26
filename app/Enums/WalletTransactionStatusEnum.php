<?php

namespace App\Enums;

enum WalletTransactionStatusEnum: int
{
    case Pending = 1;
    case Success = 2;
    case Failed = 3;

    /**
     * @return string Consumer-facing token, e.g. "pending".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
