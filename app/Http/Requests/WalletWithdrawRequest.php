<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class WalletWithdrawRequest extends FormRequest
{
    /**
     * Authenticated wallet action; authorization is the route guard.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Balance, per-method limits and fees are validated by WalletService;
     * these rules cover shape only.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payment_method_id' => 'required|integer|min:1',
            'amount' => 'required|numeric|min:1000|max:100000000',
            'account_number' => 'required|string|max:64',
            'account_name' => 'required|string|max:100',
        ];
    }
}
