<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawalAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'account_number' => $this->account_number,
            'bank' => $this->whenLoaded('withdrawalBanks', fn () => $this->withdrawalBanks
                ? new WithdrawalBankResource($this->withdrawalBanks)
                : null),
        ];
    }
}
