<?php

namespace App\Models;

use App\Observers\BusinessObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[ObservedBy(BusinessObserver::class)]
class Business extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function licensingDocuments(): HasMany
    {
        return $this->hasMany(LicensingDocuments::class)->orderByDesc('id');
    }

    /**
     * Dokumen terbaru untuk tiap jenis. Riwayat unggahan lama tidak ikut.
     *
     * @return Collection<int, LicensingDocuments>
     */
    public function latestLicensingDocuments(): Collection
    {
        return $this->licensingDocuments()->get()
            ->unique(fn (LicensingDocuments $document) => $document->type->value)
            ->values();
    }

    protected function casts(): array
    {
        return [
            'snapshot_region' => 'array',
            'licensing_approved_at' => 'datetime',
        ];
    }
}
