<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One frozen product line of an order shop slice.
 */
class OrderItemResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, product_id: int|null, product_variant_id: int|null,
     *         product_name: string, sku: string, variant_label: string|null,
     *         variant_attributes: array<int, array<string, mixed>>|null,
     *         unit_price: string, quantity: int, subtotal: string}
     *         Name, sku, label and attributes are snapshots: they keep the text
     *         the buyer saw even if the product changes later.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'product_id' => $this->resource->product_id === null ? null : (int) $this->resource->product_id,
            'product_variant_id' => $this->resource->product_variant_id === null ? null : (int) $this->resource->product_variant_id,
            'product_name' => $this->resource->product_name,
            'sku' => $this->resource->sku,
            'variant_label' => $this->resource->variant_label,
            'variant_attributes' => $this->resource->variant_attributes,
            'unit_price' => (string) $this->resource->unit_price,
            'quantity' => (int) $this->resource->quantity,
            'subtotal' => (string) $this->resource->subtotal,
        ];
    }
}
