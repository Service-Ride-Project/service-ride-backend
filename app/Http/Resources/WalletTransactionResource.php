<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One ledger row of wallet history.
 */
class WalletTransactionResource extends JsonResource
{
    /**
     * @param Request $request The incoming request.
     * @return array<string, mixed> Ledger fields plus, when the payment
     *         method relation is loaded, its {id, name, logo} summary;
     *         meta carries the frozen channel/destination snapshot.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'uuid' => $this->resource->uuid,
            'type' => $this->resource->type,
            'amount' => $this->resource->amount,
            'fee' => $this->resource->fee,
            'balance_after' => $this->resource->balance_after,
            'status' => $this->resource->status,
            'meta' => $this->resource->meta,
            'payment_method' => $this->whenLoaded(
                'paymentMethod',
                fn (): array => [
                    'id' => $this->resource->paymentMethod->id,
                    'name' => $this->resource->paymentMethod->name,
                    'logo' => $this->resource->paymentMethod->logo,
                ],
            ),
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
