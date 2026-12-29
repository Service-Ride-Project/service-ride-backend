<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * The part of an order handled by one business. An online order can have several, an offline order has one.
 *
 * The business snapshot is required so the order still shows which business handled it after the business is deleted.
 *
 * @property-read Order|null $order
 * @property-read Business|null $business
 * @property-read OrderItem[] $items
 */
class OrderBusiness extends Model
{
    /**
     * Register the model's event hooks.
     *
     * @throws InvalidArgumentException When the business snapshot is missing
     */
    protected static function booted(): void
    {
        static::saving(function (OrderBusiness $orderBusiness): void {
            if ($orderBusiness->snapshot_business === null) {
                throw new InvalidArgumentException('An order business requires a business snapshot.');
            }
        });
    }

    /**
     * Get the order this business part belongs to.
     *
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the business that handled this part of the order, when it still exists.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the products bought from this business.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'snapshot_business' => 'array',
            'subtotal' => 'integer',
        ];
    }
}
