<?php

namespace App\Models;

use App\Enums\UploadKindEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Register of every file the platform stores: order invoices and product
 * images. Rows are written by UploadService and never edited afterwards.
 *
 * @property-read int $id
 * @property-read UploadKindEnum $kind
 * @property-read string $disk
 * @property-read string $path
 * @property-read string|null $original_name
 * @property-read string $mime_type
 * @property-read int $size_bytes
 * @property-read int|null $uploaded_by_user_id
 */
class UploadList extends Model
{
    protected $table = 'UploadList';

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function uploadable(): MorphTo
    {
        return $this->morphTo();
    }

    protected function casts(): array
    {
        return [
            'kind' => UploadKindEnum::class,
            'size_bytes' => 'integer',
        ];
    }
}
