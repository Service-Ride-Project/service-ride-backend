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
     * @return array<string, mixed> Ledger fields with enum columns rendered
     *         as their wire tokens (e.g. "topup", "pending"); when the
     *         payment method relation is loaded, its {id, name, logo}
     *         summary; meta carries the frozen channel/destination snapshot.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'uuid' => $this->resource->uuid,
            'type' => $this->resource->type->wire(),
            'amount' => $this->resource->amount,
            'fee' => $this->resource->fee,
            'balance_after' => $this->resource->balance_after,
            'status' => $this->resource->status->wire(),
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
