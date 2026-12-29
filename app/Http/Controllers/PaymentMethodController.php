<?php

namespace App\Http\Controllers;

use App\Http\Resources\PaymentMethodResource;
use App\Models\PaymentMethod;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class PaymentMethodController extends Controller
{
    #[OA\Get(
        path: '/api/payment-methods',
        description: 'Active payment methods a top up can be paid with. Inactive ones are hidden.',
        summary: 'List active payment methods',
        security: [['sanctum' => []]],
        tags: ['Payment Methods'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Active payment methods, by name',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 1),
                                    new OA\Property(property: 'name', type: 'string', example: 'BCA'),
                                    new OA\Property(property: 'account_name', type: 'string', example: 'PT Service Ride'),
                                    new OA\Property(property: 'account_number', type: 'string', example: '1234567890'),
                                    new OA\Property(property: 'admin_fee_type', type: 'string', example: 'percentage', enum: ['percentage', 'nominal']),
                                    new OA\Property(property: 'admin_fee', type: 'integer', example: 2, description: 'Percentage from 0 to 100, or rupiah when nominal'),
                                    new OA\Property(
                                        property: 'category',
                                        description: 'Category of the payment method. Null when the method has no category.',
                                        properties: [
                                            new OA\Property(property: 'id', type: 'integer', example: 1),
                                            new OA\Property(property: 'name', type: 'string', example: 'Virtual Account'),
                                        ],
                                        type: 'object',
                                        nullable: true,
                                    ),
                                    new OA\Property(property: 'instructions', type: 'string', example: '<ol><li>Open the BCA mobile app.</li></ol>', nullable: true, description: 'HTML steps for paying with this method'),
                                    new OA\Property(property: 'is_active', type: 'boolean', example: true),
                                ],
                                type: 'object',
                            ),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
        ],
    )]
    public function index(): AnonymousResourceCollection
    {
        return PaymentMethodResource::collection(
            PaymentMethod::with('category')->where('is_active', true)->orderBy('name')->get()
        );
    }
}
