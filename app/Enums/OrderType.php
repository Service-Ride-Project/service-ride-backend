<?php

namespace App\Enums;

/**
 * How an order was placed. Stored as an integer in the database.
 */
enum OrderType: int
{
    /**
     * Placed by a registered user through the marketplace, possibly across several businesses.
     */
    case Online = 1;

    /**
     * Rung up at a single business counter for a named customer.
     */
    case Offline = 2;
}
