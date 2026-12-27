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
 *
 * Money columns are typed as strings because the decimal cast returns the
 * database's fixed-point text, so no precision is lost over JSON.
 *
 * @property-read int $id
 * @property-read string $uuid
 * @property-read int $wallet_id
 * @property-read WalletTransactionTypeEnum $type
 * @property-read string $amount
 * @property-read string $fee
 * @property-read string $balance_after
 * @property-read WalletTransactionStatusEnum $status
 * @property-read string|null $reference_type
 * @property-read int|null $reference_id
 * @property-read int|null $payment_method_id
 * @property-read array<string, mixed>|null $meta Frozen channel and destination snapshot.
 * @property-read \Illuminate\Support\Carbon|null $created_at
 * @property-read \Illuminate\Support\Carbon|null $updated_at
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
