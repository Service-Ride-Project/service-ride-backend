<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Format guards for a public search: a trimmed term of 2 to 100 characters and
 * an optional per-type limit between 1 and 20.
 */
class SearchRequest extends FormRequest
{
    public const DEFAULT_LIMIT = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Trim the term so whitespace-only input fails the minimum length.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['q' => is_string($this->input('q')) ? trim($this->input('q')) : $this->input('q')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => 'required|string|min:2|max:100',
            'limit' => 'nullable|integer|min:1|max:20',
        ];
    }
}
