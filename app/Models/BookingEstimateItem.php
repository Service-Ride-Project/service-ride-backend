<?php

namespace App\Models;

use App\Enums\BookingEstimateItemType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['booking_estimate_id', 'type', 'mitra_service_id', 'product_id', 'name', 'description', 'quantity', 'unit_price', 'subtotal'])]
class BookingEstimateItem extends Model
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
            'type' => BookingEstimateItemType::class,
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * Get the estimate this item belongs to.
     *
     * @return BelongsTo<BookingEstimate, $this>
     */
    public function estimate(): BelongsTo
    {
        return $this->belongsTo(BookingEstimate::class, 'booking_estimate_id');
    }

    /**
     * Get the mitra service used by this item.
     *
     * @return BelongsTo<MitraService, $this>
     */
    public function mitraService(): BelongsTo
    {
        return $this->belongsTo(MitraService::class);
    }

    /**
     * Get the product used by this item.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the stock items held for this estimate item.
     *
     * @return MorphMany<StockItem, $this>
     */
    public function stockItems(): MorphMany
    {
        return $this->morphMany(StockItem::class, 'reference');
    }
}
