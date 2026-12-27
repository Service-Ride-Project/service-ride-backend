<?php

namespace App\Enums;

enum EmployeeBusinessEnum: int
{
    case Owner = 1;
    case Operations = 2;
    case Mechanic = 3;
    case Driver = 4;
    case Warehouse = 5;

    /**
     * @return string Consumer-facing token, e.g. "warehouse".
     */
    public function wire(): string
    {
        return \Illuminate\Support\Str::snake($this->name);
    }
}
