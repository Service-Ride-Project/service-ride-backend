<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage', $this->route('wallet'));
    }

    public function rules(): array
    {
        return [
            'user_withdrawal_id' => [
                'required',
                Rule::exists('user_withdrawals', 'id')
                    ->where('user_id', $this->user()->id)
                    ->whereNull('deleted_at'),
            ],
            'amount' => ['required', 'integer', 'min:20000', 'max:2147483647'],
        ];
    }
}
