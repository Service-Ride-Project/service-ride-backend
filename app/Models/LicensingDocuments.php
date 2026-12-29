<?php

namespace App\Models;

use App\Enums\BusinessDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One uploaded legal document of a business. Only the admin reviews it.
 */
class LicensingDocuments extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'type' => BusinessDocumentType::class,
        ];
    }
}
