<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Checkout input: which saved address to ship to, the courier chosen per shop,
 * and any discount codes to redeem. Cart contents, prices and stock are read
 * from the database by the order service, never trusted from here.
 */
class OrderCheckoutRequest extends FormRequest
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
            'address_id' => 'required|integer|min:1',
            'shipments' => 'present|array|max:50',
            'shipments.*.business_id' => 'required|integer|min:1',
            'shipments.*.courier_id' => 'nullable|integer|min:1',
            'discount_codes' => 'nullable|array|max:10',
            'discount_codes.*' => 'required|string|max:30',
        ];
    }
}
