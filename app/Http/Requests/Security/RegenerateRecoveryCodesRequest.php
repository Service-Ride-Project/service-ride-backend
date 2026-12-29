<?php

namespace App\Http\Requests\Security;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Regenerating recovery codes needs the password and a current TOTP code.
 */
class RegenerateRecoveryCodesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'code' => ['required', 'string', 'size:6'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
