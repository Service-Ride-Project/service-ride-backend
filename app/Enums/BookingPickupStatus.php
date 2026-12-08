<?php

namespace App\Enums;

enum BookingPickupStatus: string
{
    case Scheduled = 'Scheduled';
    case InProgress = 'InProgress';
    case Completed = 'Completed';
    case Cancelled = 'Cancelled';
}
