<?php

namespace App\Http\Controllers;

use App\Enums\DiscountTypeEnum;
use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\DiscountStoreRequest;
use App\Http\Requests\DiscountUpdateRequest;
use App\Http\Resources\DiscountResource;
use App\Models\Discount;
use App\Services\DiscountService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Discount management for one business, addressed by its slug.
 *
 * Every row created here belongs to the routed business; platform-wide
 * discounts (no owning business) are read but not written on this surface.
 */
class DiscountController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private DiscountService $discounts,
    ) {
    }

    /**
     * List this business's discounts.
     *
     * @param Request $request Authenticated; optional is_active, search, per_page.
     * @return JsonResponse 200 with message, one page of discounts and meta.
     */
    #[OpenApiResponse(200, 'One page of discounts owned by this business, newest first.', type: 'array{message: string, data: DiscountResource[], meta: array{current_page: int, per_page: int, total: int, last_page: int}}')]
    #[OpenApiResponse(403, 'The caller is not owner or warehouse staff of that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business exists with that slug.', type: 'array{message: string}')]
    public function index(Request $request): JsonResponse
    {
        $page = $this->discounts->pageOwned(
            $this->business($request),
            array_filter([
                'is_active' => $request->query('is_active'),
                'search' => is_string($request->query('search')) ? $request->query('search') : null,
            ], fn (mixed $value): bool => $value !== null),
            $this->perPage($request),
        );

        return $this->pageResponse($request, 'catalog.discount.retrieved', $page, DiscountResource::class);
    }

    /**
     * Create a discount for this business.
     *
     * @param DiscountStoreRequest $request Validated discount definition.
     * @return JsonResponse 201 with the discount; 422 on validation (a percent
     *         value above 100 included) or a code another discount already uses;
     *         403/404 from the route guards.
     */
    #[OpenApiResponse(201, 'Discount created and ready to redeem at checkout.', type: 'array{message: string, data: DiscountResource}')]
    #[OpenApiResponse(422, 'Validation failed (a percentage above 100, an expired window, a bad code format) or the code is already used.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The action needs a business account, or the caller lacks the staff role.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business exists with that slug.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; nothing was saved. Safe to retry.', type: 'array{message: string}')]
    public function store(DiscountStoreRequest $request): JsonResponse
    {
        $business = $this->business($request);
        $data = $request->validated();

        try {
            $discount = $this->discounts->create($business->id, $data);
        } catch (QueryException $e) {
            report($e);

            return $this->writeFailed($e);
        }

        return $this->itemResponse($request, 'catalog.discount.created', DiscountResource::make($discount), Response::HTTP_CREATED);
    }

    /**
     * Show one of this business's discounts.
     *
     * @param Request $request Authenticated, business resolved by the guard.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param Discount $discount Route-bound discount id.
     * @return JsonResponse 200 with the discount, or 404 when it belongs to
     *         another business.
     */
    #[OpenApiResponse(200, 'The requested discount.', type: 'array{message: string, data: DiscountResource}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role for that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such discount exists for this business, or the slug is unknown.', type: 'array{message: string}')]
    public function show(Request $request, string $slug, Discount $discount): JsonResponse
    {
        if ($discount->business_id !== $this->business($request)->id) {
            return $this->errorResponse('catalog.discount.not_found', Response::HTTP_NOT_FOUND);
        }

        return $this->itemResponse($request, 'catalog.discount.retrieved', DiscountResource::make($discount));
    }

    /**
     * Change a discount.
     *
     * @param DiscountUpdateRequest $request Any subset of the definition.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param Discount $discount Route-bound discount id.
     * @return JsonResponse 200 with the updated discount; 422 on validation, a
     *         percent value above 100 against the stored type, or a taken code;
     *         404 unknown discount.
     */
    #[OpenApiResponse(200, 'Discount updated.', type: 'array{message: string, data: DiscountResource}')]
    #[OpenApiResponse(422, 'Validation failed, a percentage value exceeds 100, or the code is already used.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role, or the discount belongs to another business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such discount exists for this business, or the slug is unknown.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; the discount is unchanged. Safe to retry.', type: 'array{message: string}')]
    public function update(DiscountUpdateRequest $request, string $slug, Discount $discount): JsonResponse
    {
        if ($discount->business_id !== $this->business($request)->id) {
            return $this->errorResponse('catalog.discount.not_found', Response::HTTP_NOT_FOUND);
        }

        $data = $request->validated();
        $type = $data['type'] ?? $discount->type;

        if (isset($data['value']) && $type === DiscountTypeEnum::Percent && (float) $data['value'] > 100) {
            return $this->errorResponse('catalog.discount.value_too_high');
        }

        try {
            $updated = $this->discounts->update($discount, $data);
        } catch (QueryException $e) {
            report($e);

            return $this->writeFailed($e);
        }

        return $this->itemResponse($request, 'catalog.discount.updated', DiscountResource::make($updated));
    }

    /**
     * Delete a discount.
     *
     * @param Request $request Authenticated, business resolved by the guard.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param Discount $discount Route-bound discount id.
     * @return JsonResponse 200 with a confirmation, or 404 when it belongs to
     *         another business.
     */
    #[OpenApiResponse(200, 'Discount deleted.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'The caller lacks the staff role, or the discount belongs to another business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such discount exists for this business, or the slug is unknown.', type: 'array{message: string}')]
    public function destroy(Request $request, string $slug, Discount $discount): JsonResponse
    {
        if ($discount->business_id !== $this->business($request)->id) {
            return $this->errorResponse('catalog.discount.not_found', Response::HTTP_NOT_FOUND);
        }

        $this->discounts->delete($discount);

        return $this->itemResponse($request, 'catalog.discount.deleted');
    }

    /**
     * Map a constraint violation to the message naming what clashed.
     *
     * @param QueryException $e Failed write.
     * @return JsonResponse 422 for a unique-code clash, 500 otherwise.
     */
    private function writeFailed(QueryException $e): JsonResponse
    {
        $message = strtolower($e->getMessage());

        if (str_contains($message, 'unique') || str_contains($message, 'duplicate')) {
            return $this->errorResponse('catalog.discount.code_taken');
        }

        return $this->failedResponse();
    }
}
