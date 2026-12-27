<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Same field guards as a product create, but every key is optional so a PATCH
 * can change a single column or replace only the variant list.
 */
class ProductUpdateRequest extends ProductStoreRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [];

        foreach ($this->productRules() as $field => $fieldRules) {
            $normalized = [];

            foreach ($fieldRules instanceof ValidationRule ? [$fieldRules] : (array) $fieldRules as $rule) {
                // Array rule lists are used verbatim, so pipe strings have to be
                // split here before Laravel would treat them as separate rules.
                foreach (is_string($rule) ? explode('|', $rule) : [$rule] as $piece) {
                    $normalized[] = $piece;
                }
            }

            array_unshift($normalized, 'sometimes');
            $rules[$field] = $normalized;
        }

        return $rules;
    }
}
