<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A marketplace order with its per-shop slices and money totals.
 */
class OrderResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, number: string, status: string, subtotal: string,
     *         shipping_total: string, discount_total: string, grand_total: string,
     *         address_snapshot: array<string, mixed>, applied_discounts: array<int, array<string, mixed>>|null,
     *         paid_at: string|null, cancelled_at: string|null, created_at: string|null,
     *         item_count: int, shop_count: int, shops: array<int, array<string, mixed>>}
     *         status is the buyer-facing lifecycle token (pending_payment, paid,
     *         processing, completed, cancelled, refunded); every amount is a
     *         decimal string.
     */
    public function toArray(Request $request): array
    {
        $shops = $this->whenLoaded('shops', fn () => $this->resource->shops);

        return [
            'id' => $this->resource->id,
            'number' => $this->resource->number,
            'status' => $this->resource->status->wire(),
            'subtotal' => (string) $this->resource->subtotal,
            'shipping_total' => (string) $this->resource->shipping_total,
            'discount_total' => (string) $this->resource->discount_total,
            'grand_total' => (string) $this->resource->grand_total,
            'address_snapshot' => $this->resource->address_snapshot,
            'applied_discounts' => $this->resource->applied_discounts,
            'paid_at' => $this->resource->paid_at?->toIso8601String(),
            'cancelled_at' => $this->resource->cancelled_at?->toIso8601String(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'item_count' => $shops === null ? 0 : $shops->sum(fn ($shop): int => $shop->items->count()),
            'shop_count' => $shops === null ? 0 : $shops->count(),
            'shops' => OrderShopResource::collection($this->whenLoaded('shops'))->resolve($request),
        ];
    }
}
