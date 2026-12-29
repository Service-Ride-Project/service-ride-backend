<?php

namespace App\Http\Controllers;

use App\Http\Resources\PaymentMethodCategoryResource;
use App\Models\PaymentMethodCategory;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class PaymentMethodCategoryController extends Controller
{
    #[OA\Get(
        path: '/api/payment-method-categories',
        description: 'Categories that have at least one active payment method, each with its active methods. Use the `instructions` of a method to show how to pay.',
        summary: 'List payment method categories with their active methods',
        security: [['sanctum' => []]],
        tags: ['Payment Methods'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Categories by name, each with its active payment methods by name',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 1),
                                    new OA\Property(property: 'name', type: 'string', example: 'Virtual Account'),
                                    new OA\Property(
                                        property: 'payment_methods',
                                        type: 'array',
                                        items: new OA\Items(
                                            properties: [
                                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                                new OA\Property(property: 'name', type: 'string', example: 'BCA Virtual Account'),
                                                new OA\Property(property: 'account_name', type: 'string', example: 'PT Service Ride'),
                                                new OA\Property(property: 'account_number', type: 'string', example: '39012000000001'),
                                                new OA\Property(property: 'admin_fee_type', type: 'string', example: 'nominal', enum: ['percentage', 'nominal']),
                                                new OA\Property(property: 'admin_fee', type: 'integer', example: 4000),
                                                new OA\Property(property: 'instructions', type: 'string', example: '<ol><li>Open the BCA mobile app.</li></ol>', nullable: true, description: 'HTML steps for paying with this method'),
                                                new OA\Property(property: 'is_active', type: 'boolean', example: true),
                                            ],
                                            type: 'object',
                                        ),
                                    ),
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
        return PaymentMethodCategoryResource::collection(
            PaymentMethodCategory::whereHas('paymentMethods', fn ($query) => $query->where('is_active', true))
                ->with(['paymentMethods' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
                ->orderBy('name')
                ->get()
        );
    }
}
