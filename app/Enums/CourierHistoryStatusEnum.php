<?php

namespace App\Enums;

enum CourierHistoryStatusEnum: int
{
    case Pending = 1;
    case PickedUp = 2;
    case InTransit = 3;
    case Delivered = 4;
    case Exception = 5;

    /**
     * @return string Consumer-facing token, e.g. "picked_up".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
