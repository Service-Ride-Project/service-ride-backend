<?php

namespace App\Enums;

enum OrderShopStatusEnum: int
{
    case Pending = 1;
    case Packed = 2;
    case Shipped = 3;
    case Delivered = 4;

    /**
     * @return string Consumer-facing token, e.g. "shipped".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
