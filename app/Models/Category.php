<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Category extends Model
{
    protected $table = 'category';

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
