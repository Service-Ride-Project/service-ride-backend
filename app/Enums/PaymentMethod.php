<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'Cash';
    case BankTransfer = 'BankTransfer';
    case EWallet = 'EWallet';
    case Card = 'Card';
}
