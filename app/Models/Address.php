<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A delivery or service address of a user. Exactly one address per user is the primary one.
 */
class Address extends Model
{
    protected $table = 'address';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected static function booted(): void
    {
        static::creating(function (Address $address): void {
            $address->uuid ??= (string) Str::uuid();
        });
    }

    /**
     * Public identifier used in URLs. The bigint id stays internal.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'snapshot_region' => 'array',
            'is_primary' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
