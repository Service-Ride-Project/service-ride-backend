<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Enums\BusinessPermitStatusEnum;
use App\Enums\BusinessPermitTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A registered business partner (workshop and/or store branch).
 *
 * @property-read int $id
 * @property-read string $slug
 * @property-read string $name
 * @property-read string|null $desc
 * @property-read int $province_id
 * @property-read int $city_id
 * @property-read string $full_address
 * @property-read float $latitude
 * @property-read float $longitude
 * @property-read string $postal_code
 * @property-read BusinessPermitTypeEnum|null $permit_type
 * @property-read string|null $permit_path
 * @property-read BusinessPermitStatusEnum|null $permit_status
 * @property-read string|null $permit_notes
 * @property-read array<string, mixed>|null $permit_snapshots
 * @property-read array<string, mixed>|null $opening_hours
 * @property-read \Illuminate\Support\Carbon|null $created_at
 * @property-read \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Support\Carbon|null $deleted_at
 */
class Businesses extends Model
{
    use HasFactory;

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
