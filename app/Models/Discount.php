<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Enums\DiscountTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reusable discount; business_id null means platform-wide.
 *
 * type percent: value is 0-100; type fixed: value is an amount.
 * max_uses is the redemption quota (null unlimited), checked against
 * used_count at checkout.
 */
class Discount extends Model
{
    use HasFactory;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Businesses::class);
    }

    protected function casts(): array
    {
        return [
            'type' => DiscountTypeEnum::class,
            'value' => 'decimal:2',
            'min_purchase' => 'decimal:2',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'is_active' => 'boolean',
        ];
    }
}
