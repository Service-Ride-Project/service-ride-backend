<?php

namespace App\Models;

use App\Enums\WalletTransactionStatusEnum;
use App\Enums\WalletTransactionTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Immutable ledger row of a wallet movement.
 *
 * type: topup | withdrawal | purchase | refund | settlement;
 * amount is a positive magnitude, direction follows the type
 * (purchase/withdrawal debit, the rest credit) and balance_after records
 * the wallet balance right after applying it.
 */
class WalletTransaction extends Model
{
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    protected function casts(): array
    {
        return [
            'type' => WalletTransactionTypeEnum::class,
            'status' => WalletTransactionStatusEnum::class,
            'amount' => 'decimal:2',
            'fee' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'meta' => 'array',
        ];
    }
}
