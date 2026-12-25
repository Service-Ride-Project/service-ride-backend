<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Businesses extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug',
        'name',
        'desc',
        'phone_number',
        'province_id',
        'city_id',
        'full_address',
        'longitude',
        'latitude',
        'postal_code',
        'opening_hours',
    ];

    protected function casts(): array
    {
        return [
            'opening_hours' => 'array',
        ];
    }
}
