<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\PaymentMethodStoreRequest;
use App\Http\Requests\PaymentMethodUpdateRequest;
use App\Http\Resources\PaymentMethodResource;
use App\Services\PaymentMethodService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Platform admin management of the payment channels used for top-ups and
 * withdrawals. Methods are deactivated rather than deleted, because ledger rows
 * reference them.
 */
class SuperAdminPaymentMethodController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private PaymentMethodService $methods,
    ) {
    }

    /**
     * List every payment method, active or not.
     *
     * @param Request $request Optional per_page.
     * @return JsonResponse 200 with a page of methods ordered by name.
     */
    #[OpenApiResponse(200, 'A page of payment methods, active and inactive.', type: 'array{message: string, data: PaymentMethodResource[], meta: array{current_page: int, per_page: int, total: int, last_page: int}}')]
    public function index(Request $request): JsonResponse
    {
        return $this->pageResponse($request, 'marketplace.payment_methods.listed', $this->methods->adminPage($this->perPage($request)), PaymentMethodResource::class);
    }

    /**
     * Add a payment method.
     *
     * @param PaymentMethodStoreRequest $request Complete method definition.
     * @return JsonResponse 201 with the created method.
     */
    #[OpenApiResponse(201, 'Payment method created.', type: 'array{message: string, data: PaymentMethodResource}')]
    #[OpenApiResponse(422, 'Validation failed; a limit is below its minimum or a fee type is unknown.', type: 'array{message: string, errors: array<string, string[]>}')]
    #[OpenApiResponse(500, 'Server error; nothing was saved. Safe to retry.', type: 'array{message: string}')]
    public function store(PaymentMethodStoreRequest $request): JsonResponse
    {
        $method = $this->methods->create($request->validated());

        return $this->itemResponse($request, 'marketplace.payment_methods.created', PaymentMethodResource::make($method), Response::HTTP_CREATED);
    }

    /**
     * Change a payment method, including switching it off with is_active.
     *
     * @param PaymentMethodUpdateRequest $request Any subset of the method fields.
     * @param int $method Payment method id from the path.
     * @return JsonResponse 200 with the updated method; 404 when the id is unknown.
     */
    #[OpenApiResponse(200, 'Payment method updated.', type: 'array{message: string, data: PaymentMethodResource}')]
    #[OpenApiResponse(404, 'No payment method has that id.', type: 'array{message: string}')]
    #[OpenApiResponse(422, 'Validation failed.', type: 'array{message: string, errors: array<string, string[]>}')]
    public function update(PaymentMethodUpdateRequest $request, int $method): JsonResponse
    {
        $found = $this->methods->find($method);

        if ($found === null) {
            return $this->errorResponse('marketplace.payment_methods.not_found', Response::HTTP_NOT_FOUND);
        }

        return $this->itemResponse($request, 'marketplace.payment_methods.updated', PaymentMethodResource::make($this->methods->update($found, $request->validated())));
    }
}
