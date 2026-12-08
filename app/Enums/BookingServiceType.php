<?php

namespace App\Enums;

enum BookingServiceType: string
{
    case Pickup = 'Pickup';
    case DropOff = 'DropOff';
}
