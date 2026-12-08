<?php

namespace App\Enums;

enum StockMovementType: string
{
    case In = 'In';
    case Hold = 'Hold';
    case Release = 'Release';
    case Used = 'Used';
    case Sold = 'Sold';
    case Adjustment = 'Adjustment';
}
