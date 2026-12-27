<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Adding a line to the cart. Sellability (active product, chosen variant,
 * stock) is decided by the cart service, not here.
 */
class CartItemStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => 'required|integer|min:1',
            'product_variant_id' => 'nullable|integer|min:1',
            'quantity' => 'required|integer|min:1|max:999',
        ];
    }
}
