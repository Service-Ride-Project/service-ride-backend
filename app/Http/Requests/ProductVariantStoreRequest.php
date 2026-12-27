<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Guards a single variant added to an existing product. Option values must
 * already exist on the product; that reference is resolved by the service.
 */
class ProductVariantStoreRequest extends FormRequest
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
            'sku' => 'required|string|max:100',
            'label' => 'nullable|string|max:120',
            'price' => 'required|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'weight' => 'nullable|integer|min:0|max:1000000',
            'is_active' => 'nullable|boolean',
            'values' => 'nullable|array|max:10',
            'values.*.option' => 'required_with:values|string|max:50',
            'values.*.value' => 'required_with:values|string|max:50',
        ];
    }
}
