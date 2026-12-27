<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Enums\EmployeeBusinessEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeBusiness extends Model
{
    use HasFactory;

    protected $table = 'employee_business';

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function businesses(): BelongsTo
    {
        return $this->belongsTo(Businesses::class);
    }

    protected function casts(): array
    {
        return [
            'role' => EmployeeBusinessEnum::class,
        ];
    }
}
