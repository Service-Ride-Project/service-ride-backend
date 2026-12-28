<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One product line in an order. Name and price are copied at purchase time so the order stays unchanged when the product changes.
 *
 * @property-read OrderBusiness|null $orderBusiness
 * @property-read Product|null $product
 * @property-read ProductVariant|null $productVariant
 */
class OrderItem extends Model
{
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
     * Get the product that was bought, if it still exists.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the product variant that was bought, if there was one and it still exists.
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
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'subtotal' => 'integer',
        ];
    }
}
