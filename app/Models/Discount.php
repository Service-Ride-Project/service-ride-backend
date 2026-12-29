<?php

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

/**
 * A discount code a business offers on its purchases, with a value, minimum purchase, quota and validity period.
 *
 * A null quota means the discount has no usage limit. A percentage value must be 0 to 100.
 *
 * @property-read Business|null $business
 */
class Discount extends Model
{
    use SoftDeletes;

    /**
     * Register the model's event hooks.
     *
     * @throws InvalidArgumentException When the value, period or quota is invalid
     */
    protected static function booted(): void
    {
        static::saving(function (Discount $discount): void {
            if ($discount->discount_type === DiscountType::Percentage && $discount->value > 100) {
                throw new InvalidArgumentException('A percentage discount cannot be more than 100.');
            }

            if ($discount->ends_at <= $discount->starts_at) {
                throw new InvalidArgumentException('A discount must end after it starts.');
            }

            if ($discount->quota !== null && $discount->used_count > $discount->quota) {
                throw new InvalidArgumentException('A discount cannot be used more times than its quota.');
            }
        });
    }

    /**
     * Get the business that offers this discount.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Check whether the discount is active, within its period, and still has quota left.
     *
     * @return bool True when the discount can be used right now
     */
    public function isRunning(): bool
    {
        $now = now();

        return $this->is_active
            && $this->starts_at <= $now
            && $this->ends_at >= $now
            && ($this->quota === null || $this->used_count < $this->quota);
    }

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'value' => 'integer',
            'min_purchase' => 'integer',
            'quota' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }
}
