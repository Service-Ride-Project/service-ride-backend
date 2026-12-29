<?php

namespace App\Http\Requests\Business;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBusinessApplicationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'province_code' => ['required', 'string', 'max:2'],
            'regency_code' => ['required', 'string', 'max:5'],
            'district_code' => ['required', 'string', 'max:8'],
            'postal_code' => ['required', 'digits:5'],
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'phone' => [
                'required',
                'string',
                'regex:/^08\d{8,11}$/',
                Rule::unique('businesses', 'phone')->where(fn ($query) => $query->where('email', $this->input('email'))),
            ],
            'email' => ['required', 'string', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
        ];
    }
}
