<?php

namespace App\Enums;

enum EmployeeBusinessEnum: int
{
    case OWNER = 1;
    case OPERATIONS = 2;
    case MECHANIC = 3;
    case DRIVER = 4;
    case WAREHOUSE = 5;
}
