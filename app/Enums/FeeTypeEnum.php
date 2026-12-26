<?php

namespace App\Enums;

enum FeeTypeEnum: int
{
    case Flat = 1;
    case Percent = 2;

    /**
     * @return string Consumer-facing token, e.g. "flat".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
