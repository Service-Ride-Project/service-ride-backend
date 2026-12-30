<?php

namespace App\Http\Resources;

use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Address $address */
        $address = $this->resource;

        return [
            'id' => $address->uuid,
            'name' => $address->name,
            'phone' => $address->phone,
            'address' => $address->address,
            'postal_code' => $address->postal_code,
            'latitude' => $address->latitude,
            'longitude' => $address->longitude,
            'province_code' => $address->province_code,
            'regency_code' => $address->regency_code,
            'district_code' => $address->district_code,
            'region' => $address->snapshot_region,
            'is_primary' => $address->is_primary,
        ];
    }
}
