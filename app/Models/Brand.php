<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description'])]
class Brand extends Model
{
    use HasFactory;
    use HasUuids;

    /**
     * Get the products that belong to this brand.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Get the official partshops that belong to this brand.
     *
     * @return HasMany<Partshop, $this>
     */
    public function partshops(): HasMany
    {
        return $this->hasMany(Partshop::class);
    }
}
