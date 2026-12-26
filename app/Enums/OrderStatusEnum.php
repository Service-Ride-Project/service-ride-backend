<?php

namespace App\Enums;

enum OrderStatusEnum: int
{
    case PendingPayment = 1;
    case Paid = 2;
    case Processing = 3;
    case Completed = 4;
    case Cancelled = 5;
    case Refunded = 6;

    /**
     * @return string Consumer-facing token, e.g. "pending_payment".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
