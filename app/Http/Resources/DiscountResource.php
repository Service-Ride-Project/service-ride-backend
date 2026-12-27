<?php

namespace App\Http\Resources;

use App\Models\Discount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A percentage or fixed-amount discount a buyer can redeem at checkout.
 *
 * @property Discount $resource
 */
class DiscountResource extends JsonResource
{
    /**
     * @param Request $request The incoming request (unused for shaping).
     * @return array{id: int, business_id: int|null, name: string, code: string|null,
     *         type: string, value: string, min_purchase: string, max_uses: int|null,
     *         used_count: int, remaining_uses: int|null, valid_from: string|null,
     *         valid_until: string|null, is_active: bool}
     *         business_id null means the discount applies across the whole order
     *         rather than one shop; remaining_uses null means unlimited quota.
     */
    public function toArray(Request $request): array
    {
        $remaining = $this->resource->max_uses === null
            ? null
            : max(0, (int) $this->resource->max_uses - (int) $this->resource->used_count);

        return [
            'id' => $this->resource->id,
            'business_id' => $this->resource->business_id === null ? null : (int) $this->resource->business_id,
            'name' => $this->resource->name,
            'code' => $this->resource->code,
            'type' => $this->resource->type->wire(),
            'value' => (string) $this->resource->value,
            'min_purchase' => (string) $this->resource->min_purchase,
            'max_uses' => $this->resource->max_uses === null ? null : (int) $this->resource->max_uses,
            'used_count' => (int) $this->resource->used_count,
            'remaining_uses' => $remaining,
            'valid_from' => $this->resource->valid_from?->toIso8601String(),
            'valid_until' => $this->resource->valid_until?->toIso8601String(),
            'is_active' => (bool) $this->resource->is_active,
        ];
    }
}
