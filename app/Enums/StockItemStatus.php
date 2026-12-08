<?php

namespace App\Enums;

enum StockItemStatus: string
{
    case Available = 'Available';
    case Held = 'Held';
    case Used = 'Used';
    case Sold = 'Sold';
}
