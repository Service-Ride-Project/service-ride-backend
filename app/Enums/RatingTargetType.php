<?php

namespace App\Enums;

/**
 * What a rating is about. Stored as an integer in the database.
 */
enum RatingTargetType: int
{
    /**
     * A business (store), rated through the purchase from it.
     */
    case Business = 1;

    /**
     * A product, rated through the purchase line of that product.
     */
    case Product = 2;
}
