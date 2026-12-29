<?php

namespace App\Models;

use App\Enums\AdminFeeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * A method the user can pay a wallet top up with, such as a bank account to transfer to.
 *
 * The admin fee is a whole number: a percentage from 0 to 100 (admin_fee_type Percentage), or a fixed rupiah amount per transaction (Nominal).
 *
 * @property-read WalletTransaction[] $transactions
 */
class PaymentMethod extends Model
{
    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * Register the model's event hooks.
     *
     * @throws InvalidArgumentException When a percentage admin fee is more than 100
     */
    protected static function booted(): void
    {
        static::saving(function (PaymentMethod $paymentMethod): void {
            if ($paymentMethod->admin_fee_type === AdminFeeType::Percentage && $paymentMethod->admin_fee > 100) {
                throw new InvalidArgumentException('A percentage admin fee cannot be more than 100.');
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PaymentMethodCategory::class, 'payment_method_category_id');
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
            'admin_fee' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
