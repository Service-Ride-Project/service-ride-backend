<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ListWalletTransactionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $wallet = $this->route('wallet');

        return $wallet === null || Gate::allows('view', $wallet);
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in(['topup', 'withdrawal', 'expense'])],
            'status' => ['nullable', Rule::in(['pending', 'completed', 'failed', 'cancelled'])],
            'overdue' => ['nullable', 'boolean'],
        ];
    }
}
