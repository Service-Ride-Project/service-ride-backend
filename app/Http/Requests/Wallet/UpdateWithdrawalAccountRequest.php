<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWithdrawalAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('account')->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'withdrawal_banks_id' => ['sometimes', 'required', Rule::exists('withdrawal_banks', 'id')->whereNull('deleted_at')],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'account_number' => ['sometimes', 'required', 'string', 'max:50'],
        ];
    }
}
