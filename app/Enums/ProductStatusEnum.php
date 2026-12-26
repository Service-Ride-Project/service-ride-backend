<?php

namespace App\Enums;

enum ProductStatusEnum: int
{
    case Draft = 1;
    case Active = 2;
    case Archived = 3;

    /**
     * @return string Consumer-facing token, e.g. "draft".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
