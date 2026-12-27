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
 *
 * Fee and limit columns are typed as strings because the decimal cast returns
 * the database's fixed-point text, so no precision is lost over JSON.
 *
 * @property-read int $id
 * @property-read string $name
 * @property-read string|null $logo
 * @property-read bool $supports_topup
 * @property-read bool $supports_withdrawal
 * @property-read FeeTypeEnum $topup_fee_type
 * @property-read string $topup_fee_value
 * @property-read FeeTypeEnum $withdrawal_fee_type
 * @property-read string $withdrawal_fee_value
 * @property-read string|null $min_topup
 * @property-read string|null $max_topup
 * @property-read string|null $min_withdrawal
 * @property-read string|null $max_withdrawal
 * @property-read bool $is_active
 * @property-read \Illuminate\Support\Carbon|null $created_at
 * @property-read \Illuminate\Support\Carbon|null $updated_at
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
