<?php

namespace App\Models;

use App\Enums\BookingServiceType;
use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'booking_number', 'user_id', 'mitra_id', 'vehicle_id', 'service_type', 'status',
    'pickup_address', 'pickup_scheduled_at', 'driver_id', 'promotion_id', 'subtotal',
    'discount', 'total', 'customer_notes', 'internal_notes', 'approved_at', 'started_at',
    'completed_at', 'cancelled_at', 'cancellation_reason',
])]
class Booking extends Model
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
            'service_type' => BookingServiceType::class,
            'status' => BookingStatus::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'pickup_scheduled_at' => 'datetime',
            'approved_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Get the user that made this booking.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the mitra workshop handling this booking.
     *
     * @return BelongsTo<Mitra, $this>
     */
    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    /**
     * Get the vehicle being serviced.
     *
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the driver assigned to this booking.
     *
     * @return BelongsTo<User, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * Get the promotion applied to this booking.
     *
     * @return BelongsTo<Promotion, $this>
     */
    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    /**
     * Get the status history of this booking.
     *
     * @return HasMany<BookingStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class);
    }

    /**
     * Get the pickup and return trips of this booking.
     *
     * @return HasMany<BookingPickup, $this>
     */
    public function pickups(): HasMany
    {
        return $this->hasMany(BookingPickup::class);
    }

    /**
     * Get the estimates created for this booking.
     *
     * @return HasMany<BookingEstimate, $this>
     */
    public function estimates(): HasMany
    {
        return $this->hasMany(BookingEstimate::class);
    }

    /**
     * Get the latest estimate of this booking.
     *
     * @return HasOne<BookingEstimate, $this>
     */
    public function latestEstimate(): HasOne
    {
        return $this->hasOne(BookingEstimate::class)->latestOfMany();
    }

    /**
     * Get the invoices issued for this booking.
     *
     * @return MorphMany<Invoice, $this>
     */
    public function invoices(): MorphMany
    {
        return $this->morphMany(Invoice::class, 'invoiceable');
    }

    /**
     * Get the payments recorded for this booking.
     *
     * @return MorphMany<Payment, $this>
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}
