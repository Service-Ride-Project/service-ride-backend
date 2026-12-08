<?php

namespace App\Models;

use App\Enums\BookingPickupStatus;
use App\Enums\BookingPickupType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['booking_id', 'type', 'driver_id', 'status', 'scheduled_at', 'picked_up_at', 'delivered_at', 'fee', 'address', 'notes'])]
class BookingPickup extends Model
{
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
            'type' => BookingPickupType::class,
            'status' => BookingPickupStatus::class,
            'fee' => 'decimal:2',
            'scheduled_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * Get the booking this trip belongs to.
     *
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the driver assigned to this trip.
     *
     * @return BelongsTo<User, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * Get the recorded tracking points of this trip.
     *
     * @return HasMany<BookingPickupTracking, $this>
     */
    public function trackings(): HasMany
    {
        return $this->hasMany(BookingPickupTracking::class)->orderBy('recorded_at');
    }
}
