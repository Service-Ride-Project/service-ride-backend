<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Guards a discount definition. A percent value is a share of the goods amount
 * (0.01-100), a fixed value is an $-amount; the ownership window and the
 * business/platform split are handled by the controller and service.
 */
class DiscountStoreRequest extends FormRequest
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
        $isPercent = $this->input('type') === 'percent';

        return [
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:30|regex:/^[A-Za-z0-9_-]+$/',
            'type' => 'required|in:percent,fixed',
            'value' => ['required', 'numeric', 'min:0.01', $isPercent ? 'max:100' : 'max:999999999.99'],
            'min_purchase' => 'nullable|numeric|min:0',
            'max_uses' => 'nullable|integer|min:1',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'is_active' => 'nullable|boolean',
        ];
    }
}
