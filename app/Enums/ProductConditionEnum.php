<?php

namespace App\Enums;

enum ProductConditionEnum: int
{
    case New = 1;
    case Used = 2;

    /**
     * @return string Consumer-facing token, e.g. "new".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
