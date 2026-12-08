<?php

namespace App\Models;

use App\Enums\MitraStatus;
use App\Enums\UserRole;
use Database\Factories\MitraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['business_name', 'phone_number', 'address', 'province_id', 'city_id', 'latitude', 'longitude', 'opening_time', 'closing_time', 'status', 'marketplace_enabled', 'review_notes', 'reviewed_by', 'reviewed_at'])]
class Mitra extends Model
{
    /** @use HasFactory<MitraFactory> */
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
            'province_id' => 'integer',
            'city_id' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'status' => MitraStatus::class,
            'marketplace_enabled' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Get the accounts that belong to this mitra.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get the owner account of this mitra.
     *
     * @return HasOne<User, $this>
     */
    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', UserRole::MitraOwner);
    }

    /**
     * Get the super admin that reviewed this mitra.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Get the warehouses owned by this mitra.
     *
     * @return MorphMany<Warehouse, $this>
     */
    public function warehouses(): MorphMany
    {
        return $this->morphMany(Warehouse::class, 'owner');
    }

    /**
     * Get the marketplace listings published by this mitra.
     *
     * @return MorphMany<MarketplaceListing, $this>
     */
    public function listings(): MorphMany
    {
        return $this->morphMany(MarketplaceListing::class, 'seller');
    }

    /**
     * Get the marketplace orders received by this mitra.
     *
     * @return MorphMany<MarketplaceOrder, $this>
     */
    public function ordersAsSeller(): MorphMany
    {
        return $this->morphMany(MarketplaceOrder::class, 'seller');
    }

    /**
     * Get the services offered by this mitra.
     *
     * @return HasMany<MitraService, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(MitraService::class);
    }

    /**
     * Get the bookings handled by this mitra.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Get the promotions created by this mitra.
     *
     * @return HasMany<Promotion, $this>
     */
    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }

    /**
     * Get the marketplace carts owned by this mitra.
     *
     * @return MorphMany<Cart, $this>
     */
    public function carts(): MorphMany
    {
        return $this->morphMany(Cart::class, 'owner');
    }
}
