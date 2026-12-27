<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Guards a discount change. When both type and value are sent together the
 * percent cap is re-checked here; a value-only change is capped against the
 * stored type in the controller.
 */
class DiscountUpdateRequest extends FormRequest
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
            'name' => 'sometimes|required|string|max:100',
            'code' => 'sometimes|nullable|string|max:30|regex:/^[A-Za-z0-9_-]+$/',
            'type' => 'sometimes|required|in:percent,fixed',
            'value' => ['sometimes', 'required', 'numeric', 'min:0.01', $isPercent ? 'max:100' : 'max:999999999.99'],
            'min_purchase' => 'sometimes|nullable|numeric|min:0',
            'max_uses' => 'sometimes|nullable|integer|min:1',
            'valid_from' => 'sometimes|nullable|date',
            'valid_until' => 'sometimes|nullable|date|after_or_equal:valid_from',
            'is_active' => 'sometimes|required|boolean',
        ];
    }
}
