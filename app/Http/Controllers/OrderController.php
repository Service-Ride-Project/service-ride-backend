<?php

namespace App\Http\Controllers;

use App\Enums\CheckoutResultEnum;
use App\Enums\OrderConfirmResultEnum;
use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\OrderCheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Dedoc\Scramble\Attributes\IgnoreResponse;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Marketplace orders: pay the cart, read the history, cancel before dispatch.
 *
 * Checkout moves money through the wallet ledger, so only regular user accounts
 * with a personal wallet can place an order.
 */
class OrderController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private OrderService $orders,
    ) {
    }

    /**
     * Turn the cart into a paid order.
     *
     * @param OrderCheckoutRequest $request Address, courier per shop, discount codes.
     * @return JsonResponse 201 with the order (shop slices and frozen items) and
     *         the money already moved into escrow; 422 with the blocking reason —
     *         empty cart, unknown address, an item no longer buyable, missing
     *         stock, an unusable code, or a balance too small (nothing is written
     *         and the wallet stays untouched); 403 for business accounts.
     */
    #[IgnoreResponse(200)]
    #[OpenApiResponse(201, 'Order created and paid from the wallet; each shop carries its own courier, weight, distance and cost snapshot.', type: 'array{message: string, data: OrderResource}')]
    #[OpenApiResponse(422, 'The cart is empty, the address is unknown, an item can no longer be bought, stock ran out, a code is unusable, or the wallet balance is too small.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot place orders.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; the whole checkout rolled back, so nothing was charged. Safe to retry.', type: 'array{message: string}')]
    public function checkout(OrderCheckoutRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $result = $this->orders->checkout(
                $request->user(),
                (int) $data['address_id'],
                $data['shipments'] ?? [],
                $data['discount_codes'] ?? [],
            );
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        if ($result['status'] !== CheckoutResultEnum::Ok) {
            return $this->errorResponse('marketplace.order.'.$result['status']->wire());
        }

        return $this->itemResponse($request, 'marketplace.order.created', OrderResource::make($result['order']), Response::HTTP_CREATED);
    }

    /**
     * List the caller's orders.
     *
     * @param Request $request Authenticated shopper; optional status, per_page.
     * @return JsonResponse 200 with one page of orders and pagination meta.
     */
    #[OpenApiResponse(200, 'One page of this account\'s orders, newest first.', type: 'array{message: string, data: OrderResource[], meta: array{current_page: int, per_page: int, total: int, last_page: int}}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot place orders.', type: 'array{message: string}')]
    public function index(Request $request): JsonResponse
    {
        $page = $this->orders->pageForUser(
            $request->user(),
            is_string($request->query('status')) ? $request->query('status') : null,
            $this->perPage($request),
        );

        return $this->pageResponse($request, 'marketplace.order.retrieved', $page, OrderResource::class);
    }

    /**
     * Show one order with its shop slices.
     *
     * @param Request $request Authenticated shopper.
     * @param int $order Order id from the path.
     * @return JsonResponse 200 with the order, or 404 when it belongs to someone
     *         else (the answer is the same as "does not exist").
     */
    #[OpenApiResponse(200, 'Order detail including per-shop courier snapshots and frozen item lines.', type: 'array{message: string, data: OrderResource}')]
    #[OpenApiResponse(404, 'No such order exists on this account.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot place orders.', type: 'array{message: string}')]
    public function show(Request $request, int $order): JsonResponse
    {
        $found = $this->orders->findOwned($request->user(), $order);

        if ($found === null) {
            return $this->errorResponse('marketplace.order.not_found', Response::HTTP_NOT_FOUND);
        }

        return $this->itemResponse($request, 'marketplace.order.detail', OrderResource::make($found));
    }

    /**
     * Confirm that a delivered order was received, completing it.
     *
     * Completing releases the escrow to every business in the order and makes
     * the order final.
     *
     * @param Request $request Authenticated shopper.
     * @param int $order Order id from the path.
     * @return JsonResponse 200 with the completed order; 404 when the order is not
     *         the caller's; 422 when it is not delivered yet or already confirmed;
     *         500 when the payout fails (nothing changed).
     */
    #[OpenApiResponse(200, 'Thank you: the order is complete and the sellers have been paid. The order can no longer change.', type: 'array{message: string, data: OrderResource}')]
    #[OpenApiResponse(404, 'No such order exists on this account.', type: 'array{message: string}')]
    #[OpenApiResponse(422, 'The order has not been delivered yet, or it was already confirmed.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; nothing was paid. Safe to retry.', type: 'array{message: string}')]
    public function confirm(Request $request, int $order): JsonResponse
    {
        $found = $this->orders->findOwned($request->user(), $order);

        if ($found === null) {
            return $this->errorResponse('marketplace.order.not_found', Response::HTTP_NOT_FOUND);
        }

        try {
            $result = $this->orders->confirmReceipt($found);
        } catch (Throwable $e) {
            report($e);

            return $this->errorResponse('marketplace.failed', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if ($result !== OrderConfirmResultEnum::Ok) {
            return $this->errorResponse('marketplace.order.not_confirmable', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->itemResponse($request, 'marketplace.order.confirmed', OrderResource::make($found->refresh()->load(['shops.items', 'shops.courier'])));
    }

    /**
     * Cancel an order before it is dispatched.
     *
     * @param Request $request Authenticated shopper.
     * @param int $order Order id from the path.
     * @return JsonResponse 200 with the refunded order; 404 unknown order; 422 once
     *         the goods are on their way. Stock returns to the sellers and every
     *         redeemed discount regains one use.
     */
    #[OpenApiResponse(200, 'Order cancelled and the paid amount returned to the wallet.', type: 'array{message: string, data: OrderResource}')]
    #[OpenApiResponse(422, 'This order has already moved past the cancellable stage.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such order exists on this account.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot place orders.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; nothing was refunded or restocked. Safe to retry.', type: 'array{message: string}')]
    public function cancel(Request $request, int $order): JsonResponse
    {
        $found = $this->orders->findOwned($request->user(), $order);

        if ($found === null) {
            return $this->errorResponse('marketplace.order.not_found', Response::HTTP_NOT_FOUND);
        }

        if (! $this->orders->cancellable($found)) {
            return $this->errorResponse('marketplace.order.not_cancellable');
        }

        try {
            $cancelled = $this->orders->cancel($found);
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        return $this->itemResponse($request, 'marketplace.order.cancelled', OrderResource::make($cancelled));
    }
}
