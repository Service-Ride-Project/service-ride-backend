<?php

namespace App\Enums;

/**
 * Outcome of moving one shop slice of an order to its next fulfilment stage.
 */
enum OrderShopAdvanceResultEnum: int
{
    case Ok = 1;
    case InvalidTransition = 2;
}
