<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The shopper's cart grouped per shop, with the totals checkout will charge.
 */
class CartResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{shops: array<int, array<string, mixed>>, goods_total: string,
     *         total_quantity: int, shop_count: int, ready: bool}
     *         ready is false when any line lost its stock, so the client can
     *         block the checkout button before sending it.
     */
    public function toArray(Request $request): array
    {
        return [
            'shops' => CartShopResource::collection($this->resource['shops'])->resolve($request),
            'goods_total' => $this->resource['goods_total'],
            'total_quantity' => (int) $this->resource['total_quantity'],
            'shop_count' => (int) $this->resource['shop_count'],
            'ready' => (bool) $this->resource['ready'],
        ];
    }
}
