<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One shop's slice of an order, including its own shipping and status.
 */
class OrderShopResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, business_id: int, business_name: string,
     *         business_location: array<string, mixed>, courier: array<string, mixed>|null,
     *         shipping_weight: int, shipping_distance: string, shipping_cost: string,
     *         shipping_breakdown: array<string, mixed>|null, status: string,
     *         items: array<int, array<string, mixed>>}
     *         courier is the frozen snapshot taken at checkout (null when the
     *         shop shipped free); status is the per-shop delivery stage.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'business_id' => (int) $this->resource->business_id,
            'business_name' => $this->resource->business_name,
            'business_location' => $this->resource->business_location,
            'courier' => $this->resource->courier_snapshot,
            'shipping_weight' => (int) $this->resource->shipping_weight,
            'shipping_distance' => (string) $this->resource->shipping_distance,
            'shipping_cost' => (string) $this->resource->shipping_cost,
            'shipping_breakdown' => $this->resource->shipping_breakdown,
            'status' => $this->resource->status->wire(),
            'items' => OrderItemResource::collection($this->whenLoaded('items'))->resolve($request),
        ];
    }
}
