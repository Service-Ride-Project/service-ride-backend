<?php

namespace App\Models;

use App\Enums\WalletWithdrawalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tracks a wallet withdrawal from request to payout, with its status timeline.
 *
 * @property-read WalletTransaction|null $transaction
 * @property-read UserWithdrawals|null $userWithdrawal
 */
class WalletWithdrawal extends Model
{
    /**
     * Get the wallet transaction this withdrawal tracks.
     *
     * @return BelongsTo<WalletTransaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'wallet_transaction_id');
    }

    /**
     * Get the bank account the withdrawal is paid out to.
     *
     * @return BelongsTo<UserWithdrawals, $this>
     */
    public function userWithdrawal(): BelongsTo
    {
        return $this->belongsTo(UserWithdrawals::class, 'user_withdrawal_id');
    }

    /**
     * Get the status timeline of this withdrawal, oldest first.
     *
     * @return HasMany<WalletWithdrawalHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(WalletWithdrawalHistory::class)->oldest();
    }

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WalletWithdrawalStatus::class,
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
