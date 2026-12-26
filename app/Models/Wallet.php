<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Balance holder for one owner.
 *
 * Exactly one of user_id/business_id is set for normal wallets; a wallet
 * with BOTH null is the platform escrow account holding paid order funds
 * until settlement or refund.
 */
class Wallet extends Model
{
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Businesses::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
        ];
    }
}
