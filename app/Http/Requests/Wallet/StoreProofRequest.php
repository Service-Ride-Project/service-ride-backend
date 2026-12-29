<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage', $this->route('wallet'));
    }

    public function rules(): array
    {
        return [
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'proof_message' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
