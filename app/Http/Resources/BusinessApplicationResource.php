<?php

namespace App\Http\Resources;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pengajuan bengkel. Path file dokumen tidak pernah dikirim ke klien.
 *
 * @mixin Business
 */
class BusinessApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'region' => $this->snapshot_region,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'phone' => $this->phone,
            'email' => $this->email,
            'website' => $this->website,
            'status' => $this->licensing_approved_at ? 'approved' : 'pending',
            'approved_at' => $this->licensing_approved_at?->toIso8601String(),
            'owner' => $this->whenLoaded('owner', fn () => [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
                'email' => $this->owner->email,
            ]),
            'documents' => $this->latestLicensingDocuments()->map(fn ($document) => [
                'id' => $document->id,
                'type' => $document->type->value,
                'status' => $document->status,
                'original_name' => $document->original_name,
                'message_rejected' => $document->status === 'rejected' ? $document->message_rejected : null,
                'uploaded_at' => $document->created_at?->toIso8601String(),
            ])->values(),
        ];
    }
}
