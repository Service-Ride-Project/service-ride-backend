<?php

namespace App\Models;

use App\Enums\BookingEstimateStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['booking_id', 'estimate_number', 'status', 'created_by', 'labor_total', 'parts_total', 'discount', 'total', 'estimated_duration_minutes', 'notes', 'expires_at', 'approved_at', 'rejected_at'])]
class BookingEstimate extends Model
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
            'status' => BookingEstimateStatus::class,
            'labor_total' => 'decimal:2',
            'parts_total' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'estimated_duration_minutes' => 'integer',
            'expires_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /**
     * Get the booking this estimate belongs to.
     *
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the mechanic that created this estimate.
     *
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the items of this estimate.
     *
     * @return HasMany<BookingEstimateItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(BookingEstimateItem::class);
    }

    /**
     * Get the invoices issued from this estimate.
     *
     * @return MorphMany<Invoice, $this>
     */
    public function invoices(): MorphMany
    {
        return $this->morphMany(Invoice::class, 'invoiceable');
    }
}
