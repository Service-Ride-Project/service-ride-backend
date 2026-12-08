<?php

namespace App\Enums;

enum BookingPickupType: string
{
    case Pickup = 'Pickup';
    case Return = 'Return';
}
