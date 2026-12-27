<?php

namespace App\Enums;

enum OrderStatusEnum: int
{
    case PendingPayment = 1;
    case Paid = 2;
    case Processing = 3;
    /** Every shop slice has been delivered; waiting for the buyer to confirm receipt. */
    case Delivered = 4;
    case Completed = 5;
    case Cancelled = 6;
    case Refunded = 7;

    /**
     * @return string Consumer-facing token, e.g. "pending_payment".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
