<?php

namespace App\Enums;

enum BookingEstimateStatus: string
{
    case Draft = 'Draft';
    case WaitingApproval = 'WaitingApproval';
    case Approved = 'Approved';
    case Rejected = 'Rejected';
    case Expired = 'Expired';
}
