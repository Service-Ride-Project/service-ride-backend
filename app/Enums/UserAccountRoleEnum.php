<?php

namespace App\Enums;

enum UserAccountRoleEnum: int
{
    case User = 1;
    case Business = 2;
    case SuperAdmin = 3;

    /**
     * @return string Consumer-facing token, e.g. "super_admin".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
