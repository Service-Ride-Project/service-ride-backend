<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the credentials submitted to the login endpoint.
 */
class LoginRequest extends FormRequest
{
    /**
     * Get the validation rules for the login request.
     *
     * @return array<string, mixed> Validation rules keyed by input name
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'code' => ['nullable', 'string', 'size:6'],
            'recovery_code' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * Determine whether the user is authorized to make this request.
     *
     * @return bool Always true, since login is open to unauthenticated users
     */
    public function authorize(): bool
    {
        return true;
    }
}
