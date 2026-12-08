<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'Draft';
    case Issued = 'Issued';
    case Paid = 'Paid';
    case Void = 'Void';
}
