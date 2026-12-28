<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\RatingTargetType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * A 1 to 5 rating with an optional review, given for a business or a product after a completed purchase.
 *
 * A business rating references the purchase from that business (order_business_id). A product rating references
 * the purchase line of that product (order_item_id). The target and user snapshots keep the rating readable after
 * either is deleted. Averages per business or product are read with averageFor().
 *
 * @property-read OrderBusiness|null $orderBusiness
 * @property-read OrderItem|null $orderItem
 * @property-read User|null $user
 */
class Rating extends Model
{
    /**
     * Register the model's event hooks.
     *
     * @throws InvalidArgumentException When the purchase is missing or not completed, the purchase was already rated, or a field is invalid
     */
    protected static function booted(): void
    {
        static::creating(function (Rating $rating): void {
            $orderBusiness = match ($rating->rating_target) {
                RatingTargetType::Business => $rating->orderBusiness,
                RatingTargetType::Product => $rating->orderItem?->orderBusiness,
                default => null,
            };

            if ($orderBusiness === null) {
                throw new InvalidArgumentException('A rating requires the purchase it rates.');
            }

            if ($orderBusiness->status !== OrderStatus::Completed) {
                throw new InvalidArgumentException('Only a completed purchase can be rated.');
            }

            $alreadyRated = self::query()
                ->where('rating_target', $rating->rating_target)
                ->when(
                    $rating->rating_target === RatingTargetType::Business,
                    fn ($query) => $query->where('order_business_id', $rating->order_business_id),
                    fn ($query) => $query->where('order_item_id', $rating->order_item_id),
                )
                ->exists();

            if ($alreadyRated) {
                throw new InvalidArgumentException('This purchase has already been rated.');
            }
        });

        static::saving(function (Rating $rating): void {
            if ($rating->rating < 1 || $rating->rating > 5) {
                throw new InvalidArgumentException('A rating must be between 1 and 5.');
            }

            if ($rating->target_id === null && $rating->exists === false) {
                throw new InvalidArgumentException('A rating requires the rated business or product.');
            }

            if ($rating->snapshot_target === null || $rating->snapshot_user === null) {
                throw new InvalidArgumentException('A rating requires target and user snapshots.');
            }
        });
    }

    /**
     * Get the average rating of a business or product, or null when it has no ratings yet.
     *
     * @param  RatingTargetType  $target  Whether the id is a business or a product
     * @param  int  $targetId  The business or product id
     * @return float|null The average from 1 to 5, rounded to one decimal place
     */
    public static function averageFor(RatingTargetType $target, int $targetId): ?float
    {
        $average = self::query()
            ->where('rating_target', $target)
            ->where('target_id', $targetId)
            ->avg('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    /**
     * Get the business purchase this rating is about, for business ratings.
     *
     * @return BelongsTo<OrderBusiness, $this>
     */
    public function orderBusiness(): BelongsTo
    {
        return $this->belongsTo(OrderBusiness::class);
    }

    /**
     * Get the purchase line this rating is about, for product ratings.
     *
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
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
            'rating_target' => RatingTargetType::class,
            'snapshot_target' => 'array',
            'snapshot_user' => 'array',
            'rating' => 'integer',
        ];
    }
}
