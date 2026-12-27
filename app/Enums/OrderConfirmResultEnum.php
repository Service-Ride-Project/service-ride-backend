<?php

namespace App\Enums;

/**
 * Outcome of a buyer or platform confirming an order as received.
 */
enum OrderConfirmResultEnum: int
{
    /** The order was delivered and is now completed; escrow has paid the businesses. */
    case Ok = 1;

    /** The order is not in the delivered state, so it cannot be confirmed yet or anymore. */
    case InvalidTransition = 2;
}
