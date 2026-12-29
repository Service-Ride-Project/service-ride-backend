<?php

namespace App\Http\Requests\Region;

use Illuminate\Foundation\Http\FormRequest;

class ValidateRegionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'province_code' => ['required', 'string', 'size:2'],
            'regency_code' => ['nullable', 'string', 'size:5'],
            'district_code' => ['nullable', 'string', 'size:8'],
        ];
    }
}
