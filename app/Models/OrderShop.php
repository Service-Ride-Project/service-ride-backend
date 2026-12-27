<?php

namespace App\Models;

use App\Enums\OrderShopStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Per-shop slice of an order: own courier, own shipping, own status.
 */
class OrderShop extends Model
{
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Businesses::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function courierHistories(): HasMany
    {
        return $this->hasMany(CourierHistory::class)->orderBy('created_at');
    }

    protected function casts(): array
    {
        return [
            'business_location' => 'array',
            'courier_snapshot' => 'array',
            'shipping_breakdown' => 'array',
            'status' => OrderShopStatusEnum::class,
            'shipping_cost' => 'decimal:2',
            'shipping_distance' => 'decimal:2',
            'packed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }
}
