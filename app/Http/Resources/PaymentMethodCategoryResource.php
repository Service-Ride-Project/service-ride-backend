<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentMethodCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'payment_methods' => $this->whenLoaded('paymentMethods', fn () => PaymentMethodResource::collection($this->paymentMethods)),
        ];
    }
}
