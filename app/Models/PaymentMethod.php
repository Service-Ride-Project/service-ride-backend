<?php

namespace App\Models;

use App\Enums\FeeTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Wallet channel (bank/e-money) with per-direction admin fees.
 *
 * fee_type flat: fee_value is an amount; fee_type percent: fee_value is
 * 0-100. Top-up and withdrawal fees are independent, as are their min/max
 * amount limits.
 */
class PaymentMethod extends Model
{
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    protected function casts(): array
    {
        return [
            'supports_topup' => 'boolean',
            'supports_withdrawal' => 'boolean',
            'topup_fee_type' => FeeTypeEnum::class,
            'withdrawal_fee_type' => FeeTypeEnum::class,
            'topup_fee_value' => 'decimal:2',
            'withdrawal_fee_value' => 'decimal:2',
            'min_topup' => 'decimal:2',
            'max_topup' => 'decimal:2',
            'min_withdrawal' => 'decimal:2',
            'max_withdrawal' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
