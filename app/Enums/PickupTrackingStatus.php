<?php

namespace App\Enums;

enum PickupTrackingStatus: string
{
    case Departed = 'Departed';
    case EnRoute = 'EnRoute';
    case Arrived = 'Arrived';
    case PickedUp = 'PickedUp';
    case Delivered = 'Delivered';
    case Returned = 'Returned';
}
