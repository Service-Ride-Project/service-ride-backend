<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'Pending';
    case Confirmed = 'Confirmed';
    case VehiclePickedUp = 'VehiclePickedUp';
    case Inspecting = 'Inspecting';
    case WaitingApproval = 'WaitingApproval';
    case Approved = 'Approved';
    case InProgress = 'InProgress';
    case Completed = 'Completed';
    case Cancelled = 'Cancelled';
}
