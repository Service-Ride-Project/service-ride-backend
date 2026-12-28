<?php

namespace App\Models;

use App\Enums\AdminFeeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * A method the user can pay a wallet top up with, such as a bank account to transfer to.
 *
 * The admin fee is either a percentage of the total (admin_fee_type Percentage, 0 to 100) or a fixed rupiah amount per transaction (Nominal).
 *
 * @property-read WalletTransaction[] $transactions
 */
class PaymentMethod extends Model
{
    /**
     * Register the model's event hooks.
     *
     * @throws InvalidArgumentException When a percentage admin fee is outside 0 to 100, or a fee is negative
     */
    protected static function booted(): void
    {
        static::saving(function (PaymentMethod $paymentMethod): void {
            if ($paymentMethod->admin_fee < 0) {
                throw new InvalidArgumentException('The admin fee cannot be negative.');
            }

            if ($paymentMethod->admin_fee_type === AdminFeeType::Percentage && $paymentMethod->admin_fee > 100) {
                throw new InvalidArgumentException('A percentage admin fee cannot be more than 100.');
            }
        });
    }

    /**
     * Get the wallet transactions paid with this method.
     *
     * @return HasMany<WalletTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'admin_fee_type' => AdminFeeType::class,
            'admin_fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
