<?php

namespace App\Http\Resources;

use App\Models\ProductOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One option group of a variant product (e.g. "Warna", "Ukuran").
 *
 * @property ProductOption $resource
 */
class ProductOptionResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, name: string, position: int, values: array<int, array<string, mixed>>}
     *         The option and its selectable values; values stay empty unless
     *         the relation was loaded.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'position' => (int) $this->resource->position,
            'values' => ProductOptionValueResource::collection($this->whenLoaded('values')),
        ];
    }
}
