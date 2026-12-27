<?php

namespace App\Http\Controllers;

use App\Enums\OrderShopAdvanceResultEnum;
use App\Enums\OrderShopStatusEnum;
use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\BusinessOrderStatusRequest;
use App\Http\Resources\BusinessOrderShopResource;
use App\Services\OrderService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Seller-side fulfilment: the shop slices a business must pack and ship, and
 * the stage each one has reached. Reached through the business.staff guard.
 */
class BusinessOrderController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private OrderService $orders,
    ) {
    }

    /**
     * List the order slices this business has to fulfil.
     *
     * @param Request $request Optional status token and per_page.
     * @return JsonResponse 200 with a page of slices, newest first.
     */
    #[OpenApiResponse(200, 'A page of order slices for this business, newest first.', type: 'array{message: string, data: BusinessOrderShopResource[], meta: array{current_page: int, per_page: int, total: int, last_page: int}}')]
    public function index(Request $request): JsonResponse
    {
        $status = is_string($request->query('status')) ? OrderShopStatusEnum::fromWire($request->query('status')) : null;

        $page = $this->orders->pageForBusiness($this->business($request), $status, $this->perPage($request));

        return $this->pageResponse($request, 'marketplace.fulfilment.listed', $page, BusinessOrderShopResource::class);
    }

    /**
     * Show one order slice of this business.
     *
     * @param Request $request Authenticated staff member.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param int $shop Order slice id from the path.
     * @return JsonResponse 200 with the slice; 404 when it does not belong to this business.
     */
    #[OpenApiResponse(200, 'The order slice with its items and tracking movements.', type: 'array{message: string, data: BusinessOrderShopResource}')]
    #[OpenApiResponse(404, 'No order slice with that id belongs to this business.', type: 'array{message: string}')]
    public function show(Request $request, string $slug, int $shop): JsonResponse
    {
        $found = $this->orders->findForBusiness($this->business($request), $shop);

        if ($found === null) {
            return $this->errorResponse('marketplace.fulfilment.not_found', Response::HTTP_NOT_FOUND);
        }

        return $this->itemResponse($request, 'marketplace.fulfilment.detail', BusinessOrderShopResource::make($found));
    }

    /**
     * Report the next stage of an order slice: packed, shipped or delivered.
     *
     * @param BusinessOrderStatusRequest $request Target stage token.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param int $shop Order slice id from the path.
     * @return JsonResponse 200 with the updated slice; 404 unknown slice; 422 when the
     *         slice is not one step before the requested stage. Delivering the last slice
     *         the business is paid from escrow only after the buyer confirms receipt.
     */
    #[OpenApiResponse(200, 'The slice moved to the requested stage; the order then waits for confirmation from the buyer once its last slice is delivered.', type: 'array{message: string, data: BusinessOrderShopResource}')]
    #[OpenApiResponse(422, 'The slice cannot move to that stage yet, or the order was already cancelled.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No order slice with that id belongs to this business.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; the stage was not changed and no payout was made. Safe to retry.', type: 'array{message: string}')]
    public function updateStatus(BusinessOrderStatusRequest $request, string $slug, int $shop): JsonResponse
    {
        $found = $this->orders->findForBusiness($this->business($request), $shop);

        if ($found === null) {
            return $this->errorResponse('marketplace.fulfilment.not_found', Response::HTTP_NOT_FOUND);
        }

        $target = OrderShopStatusEnum::fromWire($request->validated('status'));

        $result = $this->orders->advanceShop($found, $target, $request->user());

        if ($result['status'] === OrderShopAdvanceResultEnum::InvalidTransition) {
            return $this->errorResponse('marketplace.fulfilment.invalid_transition');
        }

        return $this->itemResponse($request, 'marketplace.fulfilment.updated', BusinessOrderShopResource::make($result['shop']));
    }
}
