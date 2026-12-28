<?php

namespace App\Enums;

/**
 * How a discount's value is applied. Stored as an integer in the database.
 */
enum DiscountType: int
{
    /**
     * A whole percentage off the purchase, from 0 to 100.
     */
    case Percentage = 1;

    /**
     * A fixed amount off the purchase, in rupiah.
     */
    case Nominal = 2;
}
