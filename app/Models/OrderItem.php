<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * One product line in an order. The product and variant snapshots keep name, price and details after the product is changed or deleted.
 *
 * @property-read OrderBusiness|null $orderBusiness
 * @property-read Product|null $product
 * @property-read ProductVariant|null $productVariant
 */
class OrderItem extends Model
{
    /**
     * Register the model's event hooks.
     *
     * @throws InvalidArgumentException When the product snapshot is missing
     */
    protected static function booted(): void
    {
        static::saving(function (OrderItem $orderItem): void {
            if ($orderItem->snapshot_product === null) {
                throw new InvalidArgumentException('An order item requires a product snapshot.');
            }
        });
    }

    /**
     * Get the business part of the order this item belongs to.
     *
     * @return BelongsTo<OrderBusiness, $this>
     */
    public function orderBusiness(): BelongsTo
    {
        return $this->belongsTo(OrderBusiness::class);
    }

    /**
     * Get the product that was bought, when it still exists.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the product variant that was bought, when there was one and it still exists.
     *
     * @return BelongsTo<ProductVariant, $this>
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot_product' => 'array',
            'snapshot_product_variant' => 'array',
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'subtotal' => 'integer',
        ];
    }
}
