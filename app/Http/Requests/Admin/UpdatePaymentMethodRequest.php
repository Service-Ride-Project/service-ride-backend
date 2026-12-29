<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdatePaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_method_category_id' => ['sometimes', 'required', 'integer', 'exists:payment_method_categories,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'account_name' => ['sometimes', 'required', 'string', 'max:255'],
            'account_number' => ['sometimes', 'required', 'string', 'max:50'],
            'admin_fee_type' => ['sometimes', 'required', 'in:percentage,nominal'],
            'admin_fee' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647'],
            'instructions' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'presentation' => ['sometimes', 'required', 'in:qr,code'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $method = $this->route('paymentMethod');

            $type = $this->input('admin_fee_type', Str::snake($method->admin_fee_type->name));
            $fee = (int) $this->input('admin_fee', $method->admin_fee);

            if ($type === 'percentage' && $fee > 100) {
                $validator->errors()->add('admin_fee', __('wallet.percentage_fee_limit'));
            }
        });
    }
}
