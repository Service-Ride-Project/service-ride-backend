<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class PaymentMethodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category' => $this->whenLoaded('category', fn () => $this->category === null ? null : [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'account_name' => $this->account_name,
            'account_number' => $this->account_number,
            'admin_fee_type' => Str::snake($this->admin_fee_type->name),
            'admin_fee' => $this->admin_fee,
            'instructions' => $this->instructions,
            'presentation' => $this->presentation,
            'is_active' => $this->is_active,
        ];
    }
}
