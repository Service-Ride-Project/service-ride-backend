<?php

namespace App\Http\Controllers;

use App\Enums\CartActionResultEnum;
use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\CartItemStoreRequest;
use App\Http\Requests\CartItemUpdateRequest;
use App\Http\Resources\CartResource;
use App\Services\CartService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * The shopper's cart, holding items from one or more shops.
 *
 * Every route is authenticated and limited to regular user accounts: business
 * and staff accounts do not shop here.
 */
class CartController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private CartService $cart,
    ) {
    }

    /**
     * Show the cart grouped per shop with its totals.
     *
     * @param Request $request Authenticated shopper.
     * @return JsonResponse 200 with the cart view (shop blocks, goods total,
     *         whether every line is still buyable).
     */
    #[OpenApiResponse(200, 'The cart grouped by shop, each slice carrying its own subtotal and live offers.', type: 'array{message: string, data: array{shops: array<int, array<string, mixed>>, goods_total: string, total_quantity: int, shop_count: int, ready: bool}}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot use the cart.', type: 'array{message: string}')]
    public function index(Request $request): JsonResponse
    {
        return $this->itemResponse($request, 'marketplace.cart.retrieved', CartResource::make($this->cart->view($request->user()))->resolve($request));
    }

    /**
     * Add a product or variant line, or grow the existing one.
     *
     * @param CartItemStoreRequest $request Validated product, variant and quantity.
     * @return JsonResponse 200 with the new cart view; 422 when the product is not
     *         on sale, a variant choice is missing or gone, or stock is short.
     */
    #[OpenApiResponse(200, 'Cart updated; the response carries the whole cart.', type: 'array{message: string, data: array{shops: array<int, array<string, mixed>>, goods_total: string, total_quantity: int, shop_count: int, ready: bool}}')]
    #[OpenApiResponse(422, 'The product is not on sale, this product needs a variant, the variant is gone, or there is not enough stock.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot use the cart.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; the cart is unchanged. Safe to retry.', type: 'array{message: string}')]
    public function store(CartItemStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $result = $this->cart->add(
                $request->user(),
                (int) $data['product_id'],
                isset($data['product_variant_id']) ? (int) $data['product_variant_id'] : null,
                (int) $data['quantity'],
            );
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        $message = $this->messageFor($result['status']);

        if ($message === null) {
            return $this->errorResponse($this->cartMessage($result['status']));
        }

        return $this->itemResponse($request, $message, CartResource::make($this->cart->view($request->user()))->resolve($request));
    }

    /**
     * Set the quantity of one cart line.
     *
     * @param CartItemUpdateRequest $request Validated quantity.
     * @param int $item Cart line id from the path.
     * @return JsonResponse 200 with the refreshed cart view; 422 when the line is
     *         not the caller's or stock cannot cover the new quantity.
     */
    #[OpenApiResponse(200, 'Cart line updated; the response carries the whole cart.', type: 'array{message: string, data: array{shops: array<int, array<string, mixed>>, goods_total: string, total_quantity: int, shop_count: int, ready: bool}}')]
    #[OpenApiResponse(422, 'That line is not in your cart, or there is not enough stock for that quantity.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot use the cart.', type: 'array{message: string}')]
    public function update(CartItemUpdateRequest $request, int $item): JsonResponse
    {
        $result = $this->cart->change($request->user(), $item, (int) $request->validated()['quantity']);

        if (! in_array($result['status'], [CartActionResultEnum::Ok], true)) {
            return $this->errorResponse($this->cartMessage($result['status']));
        }

        return $this->itemResponse($request, 'marketplace.cart.updated', CartResource::make($this->cart->view($request->user()))->resolve($request));
    }

    /**
     * Remove one line from the cart.
     *
     * @param Request $request Authenticated shopper.
     * @param int $item Cart line id from the path.
     * @return JsonResponse 200 with the refreshed cart view, or 422 when the line
     *         is not the caller's.
     */
    #[OpenApiResponse(200, 'Line removed; the response carries the remaining cart.', type: 'array{message: string, data: array{shops: array<int, array<string, mixed>>, goods_total: string, total_quantity: int, shop_count: int, ready: bool}}')]
    #[OpenApiResponse(422, 'That line is not in your cart.', type: 'array{message: string}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot use the cart.', type: 'array{message: string}')]
    public function destroy(Request $request, int $item): JsonResponse
    {
        if (! $this->cart->remove($request->user(), $item)) {
            return $this->errorResponse('marketplace.cart.not_found');
        }

        return $this->itemResponse($request, 'marketplace.cart.removed', CartResource::make($this->cart->view($request->user()))->resolve($request));
    }

    /**
     * Empty the cart.
     *
     * @param Request $request Authenticated shopper.
     * @return JsonResponse Always 200 with an empty cart view.
     */
    #[OpenApiResponse(200, 'Cart emptied.', type: 'array{message: string, data: array{shops: array<int, array<string, mixed>>, goods_total: string, total_quantity: int, shop_count: int, ready: bool}}')]
    #[OpenApiResponse(403, 'Business and staff accounts cannot use the cart.', type: 'array{message: string}')]
    public function clear(Request $request): JsonResponse
    {
        $this->cart->clear($request->user());

        return $this->itemResponse($request, 'marketplace.cart.cleared', CartResource::make($this->cart->view($request->user()))->resolve($request));
    }

    /**
     * Translation key naming the outcome of a cart mutation.
     *
     * @param CartActionResultEnum $status Service outcome.
     * @return string Lang key under the cart group.
     */
    private function cartMessage(CartActionResultEnum $status): string
    {
        return 'marketplace.cart.'.$status->wire();
    }

    /**
     * Success message key, or null when the status is a rejection.
     *
     * @param CartActionResultEnum $status Service outcome.
     * @return string|null Translation key for 200 responses.
     */
    private function messageFor(CartActionResultEnum $status): ?string
    {
        return match ($status) {
            CartActionResultEnum::Ok => 'marketplace.cart.added',
            CartActionResultEnum::Merged => 'marketplace.cart.merged',
            default => null,
        };
    }
}
