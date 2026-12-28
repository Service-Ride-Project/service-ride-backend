<?php

namespace App\Enums;

/**
 * How an order was placed.
 */
enum OrderType: string
{
    /**
     * Placed by a registered user through the marketplace, possibly across several businesses.
     */
    case Online = 'online';

    /**
     * Rung up at a single business counter for a named customer.
     */
    case Offline = 'offline';
}
