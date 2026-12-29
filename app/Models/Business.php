<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'snapshot_region' => 'array',
        ];
    }
}
