<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Same format guards as creating a payment method, with every field optional.
 */
class PaymentMethodUpdateRequest extends PaymentMethodStoreRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_map(
            fn (mixed $rule): string => 'sometimes|'.$rule,
            parent::rules(),
        );
    }
}
