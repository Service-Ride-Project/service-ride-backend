<?php

namespace App\Models;

use App\Enums\WalletType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Wallet extends Model
{
    protected $table = 'wallet';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected static function booted(): void
    {
        static::saving(function (Wallet $wallet): void {
            if ($wallet->type === WalletType::Individual && $wallet->user_id === null) {
                throw new InvalidArgumentException('An individual wallet requires a user.');
            }

            if ($wallet->type === WalletType::Business && $wallet->business_id === null) {
                throw new InvalidArgumentException('A business wallet requires a business.');
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    protected function casts(): array
    {
        return [
            'type' => WalletType::class,
            'balance' => 'integer',
        ];
    }
}
