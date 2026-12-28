<?php

namespace App\Models;

use App\Enums\WalletTransactionStatus;
use App\Enums\WalletTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A single entry in a wallet's history: a top up, a withdrawal or an expense.
 *
 * @property-read Wallet|null $wallet
 * @property-read WalletTransactionSnapshot[] $snapshots
 */
class WalletTransaction extends Model
{
    /**
     * Get the wallet this transaction belongs to.
     *
     * @return BelongsTo<Wallet, $this>
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Get the recorded status timeline of this transaction, oldest first.
     *
     * @return HasMany<WalletTransactionSnapshot, $this>
     */
    public function snapshots(): HasMany
    {
        return $this->hasMany(WalletTransactionSnapshot::class)->oldest();
    }

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => WalletTransactionType::class,
            'status' => WalletTransactionStatus::class,
            'amount' => 'integer',
        ];
    }
}
