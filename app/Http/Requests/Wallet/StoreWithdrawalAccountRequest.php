<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWithdrawalAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'withdrawal_banks_id' => ['required', Rule::exists('withdrawal_banks', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:50'],
        ];
    }
}
