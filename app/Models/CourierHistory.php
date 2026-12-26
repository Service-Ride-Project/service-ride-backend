<?php

namespace App\Models;

use App\Enums\CourierHistoryStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One tracked movement of a shipment (position + courier staff snapshot).
 */
class CourierHistory extends Model
{
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function orderShop(): BelongsTo
    {
        return $this->belongsTo(OrderShop::class);
    }

    protected function casts(): array
    {
        return [
            'status' => CourierHistoryStatusEnum::class,
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}
