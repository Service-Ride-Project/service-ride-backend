<?php

namespace App\Models;

use App\Enums\WalletTransactionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A recorded status of a wallet transaction at a point in time, forming its timeline.
 *
 * @property-read WalletTransaction|null $transaction
 */
class WalletTransactionSnapshot extends Model
{
    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * Get the wallet transaction this snapshot belongs to.
     *
     * @return BelongsTo<WalletTransaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'wallet_transaction_id');
    }

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WalletTransactionStatus::class,
        ];
    }
}
