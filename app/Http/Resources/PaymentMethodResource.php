<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Payment channel as offered to the wallet screens.
 */
class PaymentMethodResource extends JsonResource
{
    /**
     * @param Request $request The incoming request.
     * @return array<string, mixed> Channel identity, direction support,
     *         per-direction fee type/value, amount limits and the active flag.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'logo' => $this->resource->logo,
            'supports_topup' => $this->resource->supports_topup,
            'supports_withdrawal' => $this->resource->supports_withdrawal,
            'topup_fee_type' => $this->resource->topup_fee_type->wire(),
            'topup_fee_value' => $this->resource->topup_fee_value,
            'withdrawal_fee_type' => $this->resource->withdrawal_fee_type->wire(),
            'withdrawal_fee_value' => $this->resource->withdrawal_fee_value,
            'min_topup' => $this->resource->min_topup,
            'max_topup' => $this->resource->max_topup,
            'min_withdrawal' => $this->resource->min_withdrawal,
            'max_withdrawal' => $this->resource->max_withdrawal,
            'is_active' => (bool) $this->resource->is_active,
        ];
    }
}
