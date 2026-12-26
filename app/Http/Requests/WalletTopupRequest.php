<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class WalletTopupRequest extends FormRequest
{
    /**
     * Authenticated wallet action; authorization is the route guard.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Per-method min/max limits are checked by WalletService against the
     * selected channel; these are the format guards only.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payment_method_id' => 'required|integer|min:1',
            'amount' => 'required|numeric|min:1000|max:100000000',
        ];
    }
}
