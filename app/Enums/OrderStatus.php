<?php

namespace App\Enums;

/**
 * Statuses an order or one business's part of an order can have.
 */
enum OrderStatus: string
{
    /**
     * Placed and waiting to be processed.
     */
    case Pending = 'pending';

    /**
     * Finished successfully.
     */
    case Completed = 'completed';

    /**
     * Did not go through because of an error.
     */
    case Failed = 'failed';

    /**
     * Cancelled before it was completed.
     */
    case Cancelled = 'cancelled';
}
