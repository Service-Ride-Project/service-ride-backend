<?php

namespace App\Enums;

/**
 * Outcome of a cart mutation, translated into a message by the controller.
 */
enum CartActionResultEnum: int
{
    case Ok = 1;
    case Merged = 2;
    case NotFound = 3;
    case ProductUnavailable = 4;
    case VariantRequired = 5;
    case VariantUnavailable = 6;
    case InsufficientStock = 7;

    /**
     * @return string Consumer-facing token, e.g. "insufficient_stock".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
