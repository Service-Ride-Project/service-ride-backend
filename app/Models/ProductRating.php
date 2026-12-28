<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * A rating of a product by the user who bought it, with an optional review.
 *
 * Only a product from a completed purchase can be rated, and the rating is 1 to 5.
 * The product and user snapshots keep the rating readable after either is deleted.
 *
 * @property-read OrderItem|null $orderItem
 * @property-read Product|null $product
 * @property-read User|null $user
 */
class ProductRating extends Model
{
    /**
     * Register the model's event hooks.
     *
     * @throws InvalidArgumentException When the rating is out of range, the purchase is not completed, or a snapshot is missing
     */
    protected static function booted(): void
    {
        static::creating(function (ProductRating $rating): void {
            $orderItem = $rating->orderItem;

            if ($orderItem === null) {
                throw new InvalidArgumentException('A product rating requires the purchase it rates.');
            }

            if ($orderItem->orderBusiness?->status !== OrderStatus::Completed) {
                throw new InvalidArgumentException('Only a completed purchase can be rated.');
            }
        });

        static::saving(function (ProductRating $rating): void {
            if ($rating->rating < 1 || $rating->rating > 5) {
                throw new InvalidArgumentException('A rating must be between 1 and 5.');
            }

            if ($rating->snapshot_product === null || $rating->snapshot_user === null) {
                throw new InvalidArgumentException('A product rating requires product and user snapshots.');
            }
        });
    }

    /**
     * Get the purchase line that this rating is about.
     *
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * Get the product that was rated, when it still exists.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the user who wrote the rating, when they still exist.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
            'snapshot_user' => 'array',
            'rating' => 'integer',
        ];
    }
}
