<?php

namespace App\Models;

use App\Enums\WalletWithdrawalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One step in a withdrawal's timeline, recording a status change and when it happened.
 *
 * @property-read WalletWithdrawal|null $withdrawal
 */
class WalletWithdrawalHistory extends Model
{
    /**
     * Get the withdrawal this timeline step belongs to.
     *
     * @return BelongsTo<WalletWithdrawal, $this>
     */
    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(WalletWithdrawal::class, 'wallet_withdrawal_id');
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
        ];
    }
}
