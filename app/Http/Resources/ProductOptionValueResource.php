<?php

namespace App\Http\Resources;

use App\Models\ProductOptionValue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One selectable value inside a product option.
 *
 * @property ProductOptionValue $resource
 */
class ProductOptionValueResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, name: string, position: int, option: string|null}
     *         The value plus its option label when the option relation is loaded,
     *         so a variant can render "Warna: Merah" without a second lookup.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'position' => (int) $this->resource->position,
            'option' => $this->whenLoaded('option', fn (): ?string => $this->resource->option?->name),
        ];
    }
}
