<?php

namespace App\Http\Resources;

use App\Models\Courier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A shipping channel a buyer may pick per shop at checkout.
 *
 * @property Courier $resource
 */
class CourierResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, name: string, logo: string|null, price_per_kg: string, price_per_km: string}
     *         Both rates are decimal strings. A shipment below one kilogram or
     *         one kilometre pays nothing for that component.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'logo' => $this->resource->logo,
            'price_per_kg' => (string) $this->resource->price_per_kg,
            'price_per_km' => (string) $this->resource->price_per_km,
        ];
    }
}
