<?php

namespace App\Enums;

/**
 * Outcome of a checkout attempt, translated into a message by the controller.
 */
enum CheckoutResultEnum: int
{
    case Ok = 1;
    case EmptyCart = 2;
    case UnknownAddress = 3;
    case UnavailableItem = 4;
    case InsufficientStock = 5;
    case InsufficientBalance = 6;
    case UnusableDiscount = 7;
    case UnknownCourier = 8;

    /**
     * @return string Consumer-facing token, e.g. "insufficient_balance".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
