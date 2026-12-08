<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_identifier' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'platform' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Get the device attributes from the request.
     *
     * @return array{device_identifier: string, device_name: string|null, platform: string|null}
     */
    public function deviceData(): array
    {
        return [
            'device_identifier' => $this->string('device_identifier')->toString(),
            'device_name' => $this->input('device_name'),
            'platform' => $this->input('platform'),
        ];
    }
}
