<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_method_category_id' => ['required', 'integer', 'exists:payment_method_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'account_name' => ['required', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:50'],
            'admin_fee_type' => ['required', 'in:percentage,nominal'],
            'admin_fee' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'instructions' => ['nullable', 'string', 'max:20000'],
            'presentation' => ['required', 'in:qr,code'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('admin_fee_type') === 'percentage' && (int) $this->input('admin_fee') > 100) {
                $validator->errors()->add('admin_fee', __('wallet.percentage_fee_limit'));
            }
        });
    }
}
