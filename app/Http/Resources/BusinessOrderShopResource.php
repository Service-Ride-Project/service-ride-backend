<?php

namespace App\Http\Resources;

use App\Models\OrderShop;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One order slice as the seller sees it: what to pack, where it goes, and how
 * far it has travelled. Buyer contact details are limited to the delivery address.
 *
 * @property OrderShop $resource
 */
class BusinessOrderShopResource extends JsonResource
{
    /**
     * @param Request $request The incoming request, used to resolve nested resources.
     * @return array<string, mixed> Slice identity, stage token, delivery address,
     *         items, courier and tracking movements.
     */
    public function toArray(Request $request): array
    {
        $order = $this->resource->order;

        return [
            'id' => (int) $this->resource->id,
            'order_number' => $order?->number,
            'status' => $this->resource->status->wire(),
            'packed_at' => $this->resource->packed_at?->toIso8601String(),
            'shipped_at' => $this->resource->shipped_at?->toIso8601String(),
            'delivered_at' => $this->resource->delivered_at?->toIso8601String(),
            'delivery_address' => $order === null ? null : [
                'name' => $order->address_snapshot['name'] ?? null,
                'full_address' => $order->address_snapshot['full_address'] ?? null,
                'postal_code' => $order->address_snapshot['postal_code'] ?? null,
                'latitude' => $order->address_snapshot['latitude'] ?? null,
                'longitude' => $order->address_snapshot['longitude'] ?? null,
            ],
            'shipping_weight' => (int) $this->resource->shipping_weight,
            'courier' => $this->resource->courier_snapshot,
            'items' => OrderItemResource::collection($this->whenLoaded('items'))->resolve($request),
            'tracking' => $this->resource->courierHistories->map(fn ($movement): array => [
                'status' => $movement->status->wire(),
                'staff_name' => $movement->staff_name,
                'at' => $movement->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
