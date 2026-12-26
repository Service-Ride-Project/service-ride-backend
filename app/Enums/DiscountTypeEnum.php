<?php

namespace App\Enums;

enum DiscountTypeEnum: int
{
    case Percent = 1;
    case Fixed = 2;

    /**
     * @return string Consumer-facing token, e.g. "percent".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
