<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Guards a price/stock/availability edit on one variant; every key optional.
 */
class ProductVariantUpdateRequest extends FormRequest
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
            'sku' => 'sometimes|required|string|max:100',
            'label' => 'sometimes|nullable|string|max:120',
            'price' => 'sometimes|required|numeric|min:0',
            'stock' => 'sometimes|required|integer|min:0',
            'weight' => 'sometimes|nullable|integer|min:0|max:1000000',
            'is_active' => 'sometimes|required|boolean',
        ];
    }
}
