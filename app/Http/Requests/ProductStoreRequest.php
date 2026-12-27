<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Format guards for creating a product with its optional image, option and
 * variant collections. Business ownership, category visibility and stock
 * semantics are decided by the controller and the service.
 */
class ProductStoreRequest extends FormRequest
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
        return $this->productRules();
    }

    /**
     * The shared product rule set (every key required by a create).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function productRules(): array
    {
        return [
            'name' => 'required|string|max:150',
            'category_id' => 'required|integer|min:1',
            'sku' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:5000',
            'price' => 'required|numeric|min:0',
            'compare_at_price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'weight' => 'nullable|integer|min:0|max:1000000',
            'condition' => 'nullable|in:new,used',
            'status' => 'nullable|in:draft,active,archived',
            'images' => 'nullable|array|max:10',
            'images.*' => 'required|string|max:255',
            'options' => 'nullable|array|max:10',
            'options.*.name' => 'required|string|max:50',
            'options.*.position' => 'nullable|integer|min:1|max:20',
            'options.*.values' => 'required|array|min:1|max:50',
            'options.*.values.*' => 'required|string|max:50',
            'variants' => 'nullable|array|max:100',
            'variants.*.sku' => 'required|string|max:100|distinct',
            'variants.*.label' => 'nullable|string|max:120',
            'variants.*.price' => 'required|numeric|min:0',
            'variants.*.stock' => 'nullable|integer|min:0',
            'variants.*.weight' => 'nullable|integer|min:0|max:1000000',
            'variants.*.is_active' => 'nullable|boolean',
            'variants.*.values' => 'nullable|array|max:10',
            'variants.*.values.*.option' => 'required_with:variants.*.values|string|max:50',
            'variants.*.values.*.value' => 'required_with:variants.*.values|string|max:50',
        ];
    }
}
