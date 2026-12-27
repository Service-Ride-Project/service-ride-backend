<?php

namespace App\Http\Controllers;

use App\Enums\OrderConfirmResultEnum;
use App\Models\Order;
use App\Services\OrderService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Platform-side actions on orders, for dispute handling.
 */
class SuperAdminOrderController extends Controller
{
    /**
     * Confirm a delivered order as received on the buyer's behalf.
     *
     * Used when the buyer cannot confirm (for example after a dispute is
     * settled). Releases the escrow to the businesses exactly as a buyer
     * confirmation does.
     *
     * @param Request $request Authenticated platform staff account.
     * @param OrderService $orders Completes the order and pays the businesses.
     * @param int $order Order id from the path, of any buyer.
     * @return JsonResponse 200 with the completed order; 404 when no such order
     *         exists; 422 when the order is not delivered; 500 when the payout
     *         fails (nothing changed).
     */
    #[OpenApiResponse(200, 'The order is completed and the businesses have been paid.', type: 'array{message: string, data: array<string, mixed>}')]
    #[OpenApiResponse(404, 'No order with that id exists.', type: 'array{message: string}')]
    #[OpenApiResponse(422, 'The order is not delivered yet, or it is already completed or cancelled.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; nothing was paid. Safe to retry.', type: 'array{message: string}')]
    public function confirm(Request $request, OrderService $orders, int $order): JsonResponse
    {
        $found = Order::query()->find($order);

        if ($found === null) {
            return response()->json(['message' => __('marketplace.order.not_found')], Response::HTTP_NOT_FOUND);
        }

        try {
            $result = $orders->confirmReceipt($found);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => __('marketplace.failed')], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if ($result !== OrderConfirmResultEnum::Ok) {
            return response()->json(['message' => __('marketplace.order.not_confirmable')], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => __('marketplace.order.confirmed_by_platform'),
            'data' => ['id' => $found->id, 'number' => $found->number, 'status' => $found->refresh()->status->wire()],
        ], Response::HTTP_OK);
    }
}
