<?php

namespace App\Http\Resources;

use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One sellable variant; its stock and price win over the parent product.
 *
 * @property ProductVariant $resource
 */
class ProductVariantResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, sku: string, label: string|null, price: string,
     *         stock: int, weight: int|null, is_active: bool,
     *         values: array<int, array<string, mixed>>}
     *         price is the decimal string form; weight is grams and null when
     *         the parent product's weight should be used instead.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'sku' => $this->resource->sku,
            'label' => $this->resource->label,
            'price' => (string) $this->resource->price,
            'stock' => (int) $this->resource->stock,
            'weight' => $this->resource->weight === null ? null : (int) $this->resource->weight,
            'is_active' => (bool) $this->resource->is_active,
            'values' => ProductOptionValueResource::collection($this->whenLoaded('values')),
        ];
    }
}
