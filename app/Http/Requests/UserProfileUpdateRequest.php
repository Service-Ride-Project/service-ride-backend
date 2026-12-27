<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Editable profile fields. Email and role are intentionally absent: an email
 * cannot change, and role is assigned by the platform.
 */
class UserProfileUpdateRequest extends FormRequest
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
            'name' => 'sometimes|required|string|max:255',
            'birthday' => 'sometimes|nullable|date|before:today|after:1900-01-01',
            'gender' => 'sometimes|nullable|in:male,female',
        ];
    }
}
