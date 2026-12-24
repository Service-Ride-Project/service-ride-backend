<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = [
        'name',
        'user_id',
        'province_id',
        'city_id',
        'address',
        'zip_code',
        'recipient_name',
        'recipient_number',
    ];
}
