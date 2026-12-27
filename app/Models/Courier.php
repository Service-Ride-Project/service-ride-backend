<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Platform courier catalog with per-kg and per-km rates.
 */
class Courier extends Model
{
    use HasFactory;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function orderShops(): HasMany
    {
        return $this->hasMany(OrderShop::class);
    }

    protected function casts(): array
    {
        return [
            'price_per_kg' => 'decimal:2',
            'price_per_km' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
