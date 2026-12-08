<?php

namespace App\Models;

use App\Enums\MarketplaceChannel;
use App\Enums\MarketplaceOrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'order_number', 'buyer_type', 'buyer_id', 'seller_type', 'seller_id', 'channel',
    'status', 'promotion_id', 'subtotal', 'discount', 'shipping_cost', 'total',
    'payment_method', 'notes', 'placed_at', 'completed_at', 'cancelled_at',
    'cancellation_reason',
])]
class MarketplaceOrder extends Model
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
            'channel' => MarketplaceChannel::class,
            'status' => MarketplaceOrderStatus::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'placed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Get the user or mitra that placed this order.
     *
     * @return MorphTo<Model, $this>
     */
    public function buyer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the mitra or partshop that fulfills this order.
     *
     * @return MorphTo<Model, $this>
     */
    public function seller(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the promotion applied to this order.
     *
     * @return BelongsTo<Promotion, $this>
     */
    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    /**
     * Get the items of this order.
     *
     * @return HasMany<MarketplaceOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MarketplaceOrderItem::class);
    }

    /**
     * Get the invoices issued for this order.
     *
     * @return MorphMany<Invoice, $this>
     */
    public function invoices(): MorphMany
    {
        return $this->morphMany(Invoice::class, 'invoiceable');
    }

    /**
     * Get the payments recorded for this order.
     *
     * @return MorphMany<Payment, $this>
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}
