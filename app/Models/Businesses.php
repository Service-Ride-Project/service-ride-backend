<?php

namespace App\Models;

use App\Enums\BusinessPermitStatusEnum;
use App\Enums\BusinessPermitTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Businesses extends Model
{
    use SoftDeletes;

    protected $guarded = ["id", "created_at", "updated_at", "deleted_at"];

    protected function casts(): array
    {
        return [
            'opening_hours' => 'array',
            'permit_snapshots' => 'array',
            'permit_type' => BusinessPermitTypeEnum::class,
            'permit_status' => BusinessPermitStatusEnum::class,
        ];
    }
}
