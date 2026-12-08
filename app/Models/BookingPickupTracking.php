<?php

namespace App\Models;

use App\Enums\PickupTrackingStatus;
use Database\Factories\BookingPickupTrackingFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPickupTracking extends Model
{
    /** @use HasFactory<BookingPickupTrackingFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PickupTrackingStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * Get the pickup or return trip this tracking point belongs to.
     *
     * @return BelongsTo<BookingPickup, $this>
     */
    public function pickup(): BelongsTo
    {
        return $this->belongsTo(BookingPickup::class, 'booking_pickup_id');
    }

    /**
     * Get the driver that reported this tracking point.
     *
     * @return BelongsTo<User, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }
}
