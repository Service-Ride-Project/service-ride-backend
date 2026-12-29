<?php

namespace App\Enums;

/**
 * Statuses an order or one business's part of an order can have. Stored as an integer in the database.
 */
enum OrderStatus: int
{
    /**
     * Placed and waiting to be processed.
     */
    case Pending = 1;

    /**
     * Finished successfully.
     */
    case Completed = 2;

    /**
     * Did not go through because of an error.
     */
    case Failed = 3;

    /**
     * Cancelled before it was completed.
     */
    case Cancelled = 4;
}
