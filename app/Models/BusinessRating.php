<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * A rating of a business by the user who bought from it, with an optional review.
 *
 * Only a completed purchase from the business can be rated, and the rating is 1 to 5.
 * The business and user snapshots keep the rating readable after either is deleted.
 *
 * @property-read OrderBusiness|null $orderBusiness
 * @property-read Business|null $business
 * @property-read User|null $user
 */
class BusinessRating extends Model
{
    /**
     * Register the model's event hooks.
     *
     * @throws InvalidArgumentException When the rating is out of range, the purchase is not completed, or a snapshot is missing
     */
    protected static function booted(): void
    {
        static::creating(function (BusinessRating $rating): void {
            $orderBusiness = $rating->orderBusiness;

            if ($orderBusiness === null) {
                throw new InvalidArgumentException('A business rating requires the purchase it rates.');
            }

            if ($orderBusiness->status !== OrderStatus::Completed) {
                throw new InvalidArgumentException('Only a completed purchase can be rated.');
            }
        });

        static::saving(function (BusinessRating $rating): void {
            if ($rating->rating < 1 || $rating->rating > 5) {
                throw new InvalidArgumentException('A rating must be between 1 and 5.');
            }

            if ($rating->snapshot_business === null || $rating->snapshot_user === null) {
                throw new InvalidArgumentException('A business rating requires business and user snapshots.');
            }
        });
    }

    /**
     * Get the purchase from the business that this rating is about.
     *
     * @return BelongsTo<OrderBusiness, $this>
     */
    public function orderBusiness(): BelongsTo
    {
        return $this->belongsTo(OrderBusiness::class);
    }

    /**
     * Get the business that was rated, when it still exists.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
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
            'snapshot_business' => 'array',
            'snapshot_user' => 'array',
            'rating' => 'integer',
        ];
    }
}
