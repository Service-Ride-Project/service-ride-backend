<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wallet summary for balance screens.
 */
class WalletResource extends JsonResource
{
    /**
     * @param Request $request The incoming request.
     * @return array{wallet_id: int, owner: string, balance: string} owner is
     *         "user", "business", or "platform" (escrow) depending on which
     *         foreign key is set.
     */
    public function toArray(Request $request): array
    {
        $owner = $this->resource->user_id !== null
            ? 'user'
            : ($this->resource->business_id !== null ? 'business' : 'platform');

        return [
            'wallet_id' => $this->resource->id,
            'owner' => $owner,
            'balance' => $this->resource->balance,
        ];
    }
}
