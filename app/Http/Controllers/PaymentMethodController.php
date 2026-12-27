<?php

namespace App\Http\Controllers;

use App\Http\Resources\PaymentMethodResource;
use App\Services\PaymentMethodService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Read-only catalog of active wallet channels.
 */
class PaymentMethodController extends Controller
{
    public function __construct(private PaymentMethodService $paymentMethods)
    {
    }

    /**
     * List payment methods offered for top-up/withdrawal screens.
     *
     * @param Request $request Authenticated; optional ?for=topup|withdrawal
     *        narrows to channels supporting that direction (any other value
     *        is ignored and lists all active channels).
     * @return JsonResponse 200 with message and data = array of
     *         PaymentMethodResource entries.
     */
    #[OpenApiResponse(200, 'Every active channel with direction support, per-direction fee type/value and amount limits (null means unset).', type: 'array{message: string, data: PaymentMethodResource[]}')]
    public function index(Request $request): JsonResponse
    {
        $methods = $this->paymentMethods->activeList($request->query('for'));

        return response()->json([
            'message' => __('wallet.retrieved'),
            'data' => PaymentMethodResource::collection($methods)->resolve($request),
        ], Response::HTTP_OK);
    }
}
