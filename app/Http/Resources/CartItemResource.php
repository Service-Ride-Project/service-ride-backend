<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * One cart line with the sellable unit it points at.
 *
 * @property CartItem $resource
 */
class CartItemResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, quantity: int, unit_price: string, line_total: string,
     *         in_stock: bool, stock_left: int, product: array<string, mixed>,
     *         variant: array<string, mixed>|null}
     *         unit_price follows the variant when one is chosen; in_stock says
     *         whether the line can still be checked out as it stands.
     */
    public function toArray(Request $request): array
    {
        $product = $this->resource->product;
        $variant = $this->resource->variant;
        $unit = (float) ($variant?->price ?? $product?->price ?? 0);
        $stockLeft = (int) ($variant?->stock ?? $product?->stock ?? 0);

        return [
            'id' => $this->resource->id,
            'quantity' => (int) $this->resource->quantity,
            'unit_price' => number_format($unit, 2, '.', ''),
            'line_total' => number_format(round($unit * $this->resource->quantity, 2), 2, '.', ''),
            'in_stock' => $stockLeft >= $this->resource->quantity,
            'stock_left' => $stockLeft,
            'product' => $product === null ? [] : [
                'id' => (int) $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'has_variant' => (bool) $product->has_variant,
                'weight' => $product->weight === null ? null : (int) $product->weight,
                'image' => $product->relationLoaded('images')
                    ? ($product->images->first()?->path === null ? null : Storage::url($product->images->first()->path))
                    : null,
            ],
            'variant' => $variant === null ? null : [
                'id' => (int) $variant->id,
                'sku' => $variant->sku,
                'label' => $variant->label,
                'is_active' => (bool) $variant->is_active,
            ],
        ];
    }
}
