<?php

namespace App\Enums;

enum UserStatus: int
{
    case Pending = 1;
    case Verified = 2;
    case Blocked = 3;
}

