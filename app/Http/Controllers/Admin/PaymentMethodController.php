<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminFeeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentMethodRequest;
use App\Http\Requests\Admin\UpdatePaymentMethodRequest;
use App\Http\Resources\PaymentMethodResource;
use App\Models\PaymentMethod;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class PaymentMethodController extends Controller
{
    public function __construct(private WalletService $wallets) {}

    #[OA\Get(
        path: '/api/admin/payment-methods',
        description: 'All payment methods, including inactive ones.',
        summary: 'List payment methods (admin)',
        security: [['sanctum' => []]],
        tags: ['Admin - Payment Methods'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'All payment methods, by name',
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
                                    new OA\Property(property: 'admin_fee', type: 'integer', example: 2),
                                    new OA\Property(
                                        property: 'category',
                                        description: 'Category of the payment method. Null when the method has no category.',
                                        properties: [
                                            new OA\Property(property: 'id', type: 'integer', example: 1),
                                            new OA\Property(property: 'name', type: 'string', example: 'Transfer Bank'),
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
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
        ],
    )]
    public function index(): AnonymousResourceCollection
    {
        return PaymentMethodResource::collection(PaymentMethod::with('category')->orderBy('name')->get());
    }

    #[OA\Post(
        path: '/api/admin/payment-methods',
        description: 'A percentage admin fee must be from 0 to 100. A nominal fee is in rupiah, per top up.',
        summary: 'Create a payment method (admin)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['payment_method_category_id', 'name', 'account_name', 'account_number', 'admin_fee_type', 'admin_fee'],
                properties: [
                    new OA\Property(property: 'payment_method_category_id', type: 'integer', example: 1, description: 'Category ID from GET /api/admin/payment-method-categories'),
                    new OA\Property(property: 'name', type: 'string', example: 'BCA', maxLength: 255),
                    new OA\Property(property: 'account_name', type: 'string', example: 'PT Service Ride', maxLength: 255),
                    new OA\Property(property: 'account_number', type: 'string', example: '1234567890', maxLength: 50),
                    new OA\Property(property: 'admin_fee_type', type: 'string', example: 'percentage', enum: ['percentage', 'nominal']),
                    new OA\Property(property: 'admin_fee', type: 'integer', example: 2, minimum: 0, description: 'Percentage from 0 to 100, or rupiah'),
                    new OA\Property(property: 'instructions', type: 'string', example: '<ol><li>Open the BCA mobile app.</li></ol>', nullable: true, maxLength: 20000, description: 'HTML steps for paying with this method'),
                    new OA\Property(property: 'is_active', type: 'boolean', example: true, nullable: true, description: 'Defaults to true'),
                ],
                type: 'object',
            ),
        ),
        tags: ['Admin - Payment Methods'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Payment method created',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'The payment method, same shape as in the list'),
                        new OA\Property(property: 'message', type: 'string', example: 'Payment method created successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error, or a percentage fee above 100',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'A percentage admin fee cannot be more than 100.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['admin_fee' => ['A percentage admin fee cannot be more than 100.']]),
                    ],
                ),
            ),
        ],
    )]
    public function store(StorePaymentMethodRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['admin_fee_type'] = $this->wallets->enumCase(AdminFeeType::class, $data['admin_fee_type']);
        $data['is_active'] = $data['is_active'] ?? true;

        $method = PaymentMethod::create($data)->load('category');

        return PaymentMethodResource::make($method)
            ->additional(['message' => __('wallet.payment_method_created')])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Patch(
        path: '/api/admin/payment-methods/{paymentMethod}',
        description: 'Send only the fields to change. Use `is_active: false` to hide a payment method from users without deleting it.',
        summary: 'Update a payment method (admin)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'BCA', maxLength: 255),
                    new OA\Property(property: 'account_name', type: 'string', example: 'PT Service Ride', maxLength: 255),
                    new OA\Property(property: 'account_number', type: 'string', example: '1234567890', maxLength: 50),
                    new OA\Property(property: 'admin_fee_type', type: 'string', example: 'nominal', enum: ['percentage', 'nominal']),
                    new OA\Property(property: 'admin_fee', type: 'integer', example: 2500, minimum: 0),
                    new OA\Property(property: 'payment_method_category_id', type: 'integer', example: 2, description: 'Category ID from GET /api/admin/payment-method-categories'),
                    new OA\Property(property: 'instructions', type: 'string', example: '<ol><li>Open the BCA mobile app.</li></ol>', nullable: true, maxLength: 20000, description: 'HTML steps for paying. Send null to remove them.'),
                    new OA\Property(property: 'is_active', type: 'boolean', example: false),
                ],
                type: 'object',
            ),
        ),
        tags: ['Admin - Payment Methods'],
        parameters: [
            new OA\Parameter(name: 'paymentMethod', description: 'Payment method ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Payment method updated',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'The updated payment method'),
                        new OA\Property(property: 'message', type: 'string', example: 'Payment method updated successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
            new OA\Response(response: 404, description: 'Payment method not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'No query results for model.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error, or a percentage fee above 100',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'A percentage admin fee cannot be more than 100.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['admin_fee' => ['A percentage admin fee cannot be more than 100.']]),
                    ],
                ),
            ),
        ],
    )]
    public function update(UpdatePaymentMethodRequest $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $data = $request->validated();

        if (isset($data['admin_fee_type'])) {
            $data['admin_fee_type'] = $this->wallets->enumCase(AdminFeeType::class, $data['admin_fee_type']);
        }

        $paymentMethod->update($data);

        return PaymentMethodResource::make($paymentMethod->load('category'))
            ->additional(['message' => __('wallet.payment_method_updated')])
            ->response();
    }
}
