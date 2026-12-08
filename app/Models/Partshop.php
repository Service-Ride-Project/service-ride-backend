<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['brand_id', 'name', 'slug', 'phone_number', 'address', 'is_active'])]
class Partshop extends Model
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the brand this partshop officially represents.
     *
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Get the warehouses owned by this partshop.
     *
     * @return MorphMany<Warehouse, $this>
     */
    public function warehouses(): MorphMany
    {
        return $this->morphMany(Warehouse::class, 'owner');
    }

    /**
     * Get the marketplace listings published by this partshop.
     *
     * @return MorphMany<MarketplaceListing, $this>
     */
    public function listings(): MorphMany
    {
        return $this->morphMany(MarketplaceListing::class, 'seller');
    }

    /**
     * Get the marketplace orders received by this partshop.
     *
     * @return MorphMany<MarketplaceOrder, $this>
     */
    public function ordersAsSeller(): MorphMany
    {
        return $this->morphMany(MarketplaceOrder::class, 'seller');
    }
}
