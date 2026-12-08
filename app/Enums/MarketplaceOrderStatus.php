<?php

namespace App\Enums;

enum MarketplaceOrderStatus: string
{
    case Pending = 'Pending';
    case Paid = 'Paid';
    case Processing = 'Processing';
    case Ready = 'Ready';
    case Completed = 'Completed';
    case Cancelled = 'Cancelled';
}
