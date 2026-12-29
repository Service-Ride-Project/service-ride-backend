<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreTopupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage', $this->route('wallet'));
    }

    public function rules(): array
    {
        return [
            'payment_method_id' => ['required', Rule::exists('payment_methods', 'id')->where('is_active', true)],
            'amount' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'proof_message' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
