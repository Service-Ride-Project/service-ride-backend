<?php

namespace App\Enums;

/**
 * How a payment method's admin fee is calculated. Stored as an integer in the database.
 */
enum AdminFeeType: int
{
    /**
     * A percentage of the total amount, for example 2.5 for 2.5%.
     */
    case Percentage = 1;

    /**
     * A fixed amount per transaction, in rupiah, for example 2500.
     */
    case Nominal = 2;
}
