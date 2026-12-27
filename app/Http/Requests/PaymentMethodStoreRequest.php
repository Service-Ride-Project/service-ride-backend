<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Format guards for a payment channel: name, what it supports, its fee schedule
 * and optional amount limits. Fee types are sent as tokens (flat or percent).
 */
class PaymentMethodStoreRequest extends FormRequest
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
            'name' => 'required|string|max:100',
            'logo' => 'nullable|string|max:255',
            'supports_topup' => 'required|boolean',
            'supports_withdrawal' => 'required|boolean',
            'topup_fee_type' => 'required|string|in:flat,percent',
            'topup_fee_value' => 'required|numeric|min:0|max:9999999999999',
            'withdrawal_fee_type' => 'required|string|in:flat,percent',
            'withdrawal_fee_value' => 'required|numeric|min:0|max:9999999999999',
            'min_topup' => 'nullable|numeric|min:0',
            'max_topup' => 'nullable|numeric|min:0|gte:min_topup',
            'min_withdrawal' => 'nullable|numeric|min:0',
            'max_withdrawal' => 'nullable|numeric|min:0|gte:min_withdrawal',
            'is_active' => 'required|boolean',
        ];
    }
}
