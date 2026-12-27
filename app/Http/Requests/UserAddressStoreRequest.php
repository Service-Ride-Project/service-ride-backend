<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A saved delivery address. Coordinates drive the shipping distance, so they
 * stay required and bounded to real-world ranges.
 */
class UserAddressStoreRequest extends FormRequest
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
            'name' => 'required|string|max:100',
            'province_id' => 'required|integer|min:1',
            'city_id' => 'required|integer|min:1',
            'full_address' => 'required|string|max:1000',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'postal_code' => 'required|string|max:10',
        ];
    }
}
