<?php

namespace App\Models;

use App\Enums\WalletTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A single entry in a wallet's history: a top up, a withdrawal or an expense.
 *
 * @property-read Wallet|null $wallet
 * @property-read WalletWithdrawal|null $withdrawal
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
     * Get the withdrawal tracking for this transaction, when it is a withdrawal.
     *
     * @return HasOne<WalletWithdrawal, $this>
     */
    public function withdrawal(): HasOne
    {
        return $this->hasOne(WalletWithdrawal::class);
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
            'amount' => 'integer',
        ];
    }
}
