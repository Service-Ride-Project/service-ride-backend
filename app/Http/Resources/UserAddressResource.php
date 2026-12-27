<?php

namespace App\Http\Resources;

use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One saved delivery address of the shopper.
 *
 * @property UserAddress $resource
 */
class UserAddressResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, name: string, province_id: int, city_id: int,
     *         full_address: string, latitude: float, longitude: float, postal_code: string}
     *         Coordinates are WGS84 degrees used to price shipping.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'province_id' => (int) $this->resource->province_id,
            'city_id' => (int) $this->resource->city_id,
            'full_address' => $this->resource->full_address,
            'latitude' => (float) $this->resource->latitude,
            'longitude' => (float) $this->resource->longitude,
            'postal_code' => $this->resource->postal_code,
        ];
    }
}
