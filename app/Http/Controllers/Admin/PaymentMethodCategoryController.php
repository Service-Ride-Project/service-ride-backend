<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentMethodCategoryRequest;
use App\Http\Requests\Admin\UpdatePaymentMethodCategoryRequest;
use App\Http\Resources\PaymentMethodCategoryResource;
use App\Models\PaymentMethodCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class PaymentMethodCategoryController extends Controller
{
    #[OA\Get(
        path: '/api/admin/payment-method-categories',
        description: 'All payment method categories, including those without active methods.',
        summary: 'List payment method categories (admin)',
        security: [['sanctum' => []]],
        tags: ['Admin - Payment Method Categories'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Categories by name',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 1),
                                    new OA\Property(property: 'name', type: 'string', example: 'Virtual Account'),
                                ],
                                type: 'object',
                            ),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
        ],
    )]
    public function index(): AnonymousResourceCollection
    {
        return PaymentMethodCategoryResource::collection(
            PaymentMethodCategory::orderBy('name')->get()
        );
    }

    #[OA\Post(
        path: '/api/admin/payment-method-categories',
        summary: 'Create a payment method category (admin)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'E-Wallet', maxLength: 100, description: 'Must be unique'),
                ],
                type: 'object',
            ),
        ),
        tags: ['Admin - Payment Method Categories'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Category created',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'The category, same shape as in the list'),
                        new OA\Property(property: 'message', type: 'string', example: 'Payment method category created successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error, or the name is already taken',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The name has already been taken.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['name' => ['The name has already been taken.']]),
                    ],
                ),
            ),
        ],
    )]
    public function store(StorePaymentMethodCategoryRequest $request): JsonResponse
    {
        $category = PaymentMethodCategory::create($request->validated());

        return PaymentMethodCategoryResource::make($category)
            ->additional(['message' => __('wallet.payment_method_category_created')])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Patch(
        path: '/api/admin/payment-method-categories/{category}',
        summary: 'Rename a payment method category (admin)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'E-Wallet & QRIS', maxLength: 100, description: 'Must be unique'),
                ],
                type: 'object',
            ),
        ),
        tags: ['Admin - Payment Method Categories'],
        parameters: [
            new OA\Parameter(name: 'category', description: 'Payment method category ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Category updated',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'The updated category'),
                        new OA\Property(property: 'message', type: 'string', example: 'Payment method category updated successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
            new OA\Response(response: 404, description: 'Category not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'No query results for model.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error, or the name is already taken',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The name has already been taken.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['name' => ['The name has already been taken.']]),
                    ],
                ),
            ),
        ],
    )]
    public function update(UpdatePaymentMethodCategoryRequest $request, PaymentMethodCategory $category): JsonResponse
    {
        $category->update($request->validated());

        return PaymentMethodCategoryResource::make($category)
            ->additional(['message' => __('wallet.payment_method_category_updated')])
            ->response();
    }
}
