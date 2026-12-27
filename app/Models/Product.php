<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Enums\ProductConditionEnum;
use App\Enums\ProductStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Marketplace listing owned by one business.
 *
 * `has_variant` marks listings whose sellable unit is a ProductVariant
 * (e.g. Shell oil families sold per grade/viscosity). Consequences:
 * - has_variant true:  sku optional (group/SPU code), stock NOT
 *   authoritative — availability and checkout read ProductVariant::stock,
 *   so a listed "in stock" product can never sell a sold-out variant.
 * - has_variant false: sku is the sellable item code (e.g. Avanza front
 *   brake pads) and products.stock governs availability.
 */
class Product extends Model
{
    use HasFactory;

    use SoftDeletes;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Businesses::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('position');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'has_variant' => 'boolean',
            'status' => ProductStatusEnum::class,
            'condition' => ProductConditionEnum::class,
            'deleted_at' => 'datetime',
        ];
    }
}
