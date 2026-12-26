<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BusinessRegisterRequest extends FormRequest
{
    /**
     * Public self-service registration: no authenticated user required.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the flat owner-account fields plus the nested "business"
     * object. Keys mirror the array shapes consumed by
     * BusinessService::Registration(); password_confirmation is validated
     * but stripped by the service caller.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|string|min:8|same:password',

            'business' => 'required|array',
            'business.name' => 'required|string|max:255',
            'business.desc' => 'nullable|string',
            'business.logo' => 'nullable|string|max:255',
            'business.province_id' => 'required|integer|min:1',
            'business.city_id' => 'required|integer|min:1',
            'business.full_address' => 'required|string',
            'business.latitude' => 'required|numeric|between:-90,90',
            'business.longitude' => 'required|numeric|between:-180,180',
            'business.postal_code' => 'required|string|max:10',
        ];
    }
}
