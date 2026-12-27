<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The next fulfilment stage a seller reports for one shop slice. Only the three
 * stages after pending are accepted; the transition rules are enforced by the service.
 */
class BusinessOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => 'required|string|in:packed,shipped,delivered',
        ];
    }
}
