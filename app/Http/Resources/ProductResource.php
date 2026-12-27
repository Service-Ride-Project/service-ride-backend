<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A marketplace product.
 *
 * Relation blocks appear only when the controller loaded them, so list pages
 * stay light while detail pages carry images, options and variants.
 *
 * @property Product $resource
 */
class ProductResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array<string, mixed> Core columns always (price and compare_at_price
     *         as decimal strings, stock/weight as integers, condition and status
     *         as tokens); plus category, business, images, options and variants
     *         objects/arrays only when those relations were loaded.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'business_id' => (int) $this->resource->business_id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            'sku' => $this->resource->sku,
            'has_variant' => (bool) $this->resource->has_variant,
            'description' => $this->resource->description,
            'price' => (string) $this->resource->price,
            'compare_at_price' => $this->resource->compare_at_price === null ? null : (string) $this->resource->compare_at_price,
            'stock' => (int) $this->resource->stock,
            'weight' => $this->resource->weight === null ? null : (int) $this->resource->weight,
            'condition' => $this->resource->condition->wire(),
            'status' => $this->resource->status->wire(),
            'category' => $this->whenLoaded('category', fn (): ?array => $this->resource->category === null
                ? null
                : CategoryResource::make($this->resource->category)->toArray($request)),
            'business' => $this->whenLoaded('business', fn (): ?array => $this->resource->business === null
                ? null
                : [
                    'id' => (int) $this->resource->business->id,
                    'name' => $this->resource->business->name,
                    'slug' => $this->resource->business->slug,
                ]),
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'options' => ProductOptionResource::collection($this->whenLoaded('options')),
            'variants' => ProductVariantResource::collection($this->whenLoaded('variants')),
        ];
    }
}
