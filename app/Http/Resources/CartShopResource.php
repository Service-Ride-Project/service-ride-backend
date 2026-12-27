<?php

namespace App\Http\Resources;

use App\Models\Businesses;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One shop's slice of the cart, because each shop ships and settles separately.
 */
class CartShopResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{business_id: int, business: array{name: string, slug: string},
     *         goods_subtotal: string, total_quantity: int, total_weight: int,
     *         items: array<int, array<string, mixed>>,
     *         discounts: array<int, array<string, mixed>>}
     *         discounts lists what this shop currently offers the buyer, computed
     *         on goods_subtotal.
     */
    public function toArray(Request $request): array
    {
        /** @var Businesses|null $business */
        $business = $this->resource['business'];
        $items = $this->resource['items'];

        return [
            'business_id' => (int) $this->resource['business_id'],
            'business' => [
                'name' => $business?->name ?? '',
                'slug' => $business?->slug ?? '',
            ],
            'goods_subtotal' => $this->resource['goods_subtotal'],
            'total_quantity' => (int) $this->resource['total_quantity'],
            'total_weight' => (int) $this->resource['total_weight'],
            'items' => CartItemResource::collection($items)->resolve($request),
            'discounts' => DiscountResource::collection($this->resource['discounts'])->resolve($request),
        ];
    }
}
