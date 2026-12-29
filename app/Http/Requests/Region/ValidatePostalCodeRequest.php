<?php

namespace App\Http\Requests\Region;

use Illuminate\Foundation\Http\FormRequest;

class ValidatePostalCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'postal_code' => ['required', 'string', 'regex:/^\d{5}$/'],
            'province_code' => ['nullable', 'string', 'size:2'],
            'regency_code' => ['nullable', 'string', 'size:5'],
            'district_code' => ['nullable', 'string', 'size:8'],
        ];
    }
}
