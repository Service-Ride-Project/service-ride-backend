<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['brand_id', 'product_category_id', 'sku', 'name', 'slug', 'description', 'unit', 'price', 'is_active'])]
class Product extends Model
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
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the brand of this product.
     *
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Get the category of this product.
     *
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    /**
     * Get the vehicle compatibility records for this product.
     *
     * @return HasMany<ProductVehicleCompatibility, $this>
     */
    public function compatibilities(): HasMany
    {
        return $this->hasMany(ProductVehicleCompatibility::class);
    }

    /**
     * Get the stock items of this product.
     *
     * @return HasMany<StockItem, $this>
     */
    public function stockItems(): HasMany
    {
        return $this->hasMany(StockItem::class);
    }

    /**
     * Get the marketplace listings of this product.
     *
     * @return HasMany<MarketplaceListing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(MarketplaceListing::class);
    }

    /**
     * Get the booking estimate items that refer to this product.
     *
     * @return HasMany<BookingEstimateItem, $this>
     */
    public function estimateItems(): HasMany
    {
        return $this->hasMany(BookingEstimateItem::class);
    }
}
