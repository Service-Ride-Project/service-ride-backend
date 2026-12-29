<?php

namespace App\Observers;

use App\Models\Business;
use App\Services\WalletService;

class BusinessObserver
{
    public function __construct(private WalletService $wallets) {}

    public function created(Business $business): void
    {
        $this->wallets->businessWallet($business);
    }
}
