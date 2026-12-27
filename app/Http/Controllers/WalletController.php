<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\UserAccountRoleEnum;
use App\Enums\WalletActionResultEnum;
use App\Http\Requests\WalletTopupRequest;
use App\Http\Requests\WalletWithdrawRequest;
use App\Http\Resources\WalletResource;
use App\Http\Resources\WalletTransactionResource;
use App\Models\Wallet;
use App\Services\BusinessService;
use App\Services\PaymentMethodService;
use App\Services\WalletService;
use Dedoc\Scramble\Attributes\IgnoreResponse;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Wallet balance, history, top-up and withdrawal endpoints.
 *
 * Personal shape (X = regular user) and business shape
 * (/api/business/{slug}/wallet..., OWNER-only) share one controller: only
 * wallet resolution differs, all money rules live in WalletService.
 */
class WalletController extends Controller
{
    public function __construct(
        private WalletService $wallets,
        private PaymentMethodService $paymentMethods,
        private BusinessService $businessService,
    ) {
    }

    /**
     * Show the caller's personal wallet (created on first read).
     *
     * @param Request $request Authenticated via the passport guard.
     * @return JsonResponse 200 with data = WalletResource; 422 for business
     *         accounts, which use the business wallet endpoints instead;
     *         500 generic on persistence failure.
     */
    #[OpenApiResponse(200, 'Current balance; owner is "user" for a personal wallet.', type: 'array{message: string, data: WalletResource}')]
    #[OpenApiResponse(422, 'The caller is a business account; its funds live in the business wallet.', type: 'array{message: string}')]
    public function show(Request $request): JsonResponse
    {
        $wallet = $this->personalWallet($request);
        if ($wallet instanceof JsonResponse) {
            return $wallet;
        }

        return $this->walletResponse($request, $wallet);
    }

    /**
     * Page through the caller's personal wallet ledger.
     *
     * @param Request $request Authenticated; optional per_page (1-100) query.
     * @return JsonResponse 200 with message and a paginated
     *         WalletTransactionResource collection; business accounts get 422.
     */
    #[OpenApiResponse(200, 'One newest-first ledger page plus its pagination meta.', type: 'array{message: string, data: WalletTransactionResource[], meta: array{current_page: int, per_page: int, total: int, last_page: int}}')]
    #[OpenApiResponse(422, 'The caller is a business account; use the business wallet routes.', type: 'array{message: string}')]
    public function transactions(Request $request): JsonResponse
    {
        $wallet = $this->personalWallet($request);
        if ($wallet instanceof JsonResponse) {
            return $wallet;
        }

        return $this->ledgerResponse($request, $wallet);
    }

    /**
     * Register a pending top-up through an active channel.
     *
     * @param WalletTopupRequest $request Validated payment_method_id and
     *        amount (min 1000).
     * @return JsonResponse 201 with the pending ledger row when accepted;
     *         422 on validation, unknown/inactive method, channel direction
     *         mismatch, or amount outside the channel's min/max; 422 for
     *         business accounts. Balance does NOT change here.
     */
    #[IgnoreResponse(200)]
    #[OpenApiResponse(201, 'Pending ledger row created. The balance does not change here: it credits only when the payment is confirmed externally.', type: 'array{message: string, data: WalletTransactionResource}')]
    public function topup(WalletTopupRequest $request): JsonResponse
    {
        $wallet = $this->personalWallet($request);
        if ($wallet instanceof JsonResponse) {
            return $wallet;
        }

        return $this->runTopup($request, $wallet);
    }

    /**
     * Request a withdrawal: debit the wallet, queue the payout.
     *
     * @param WalletWithdrawRequest $request Validated channel, amount and
     *        destination account number/name.
     * @return JsonResponse 201 with the pending row and the new balance; 422
     *         on validation, channel mismatch/limits, or insufficient
     *         balance (wallet untouched); business accounts 422.
     */
    #[IgnoreResponse(200)]
    #[OpenApiResponse(201, 'Pending payout created and the wallet already debited by amount plus fee; the destination receives the full amount.', type: 'array{message: string, data: array{transaction: WalletTransactionResource, balance: string}}')]
    public function withdraw(WalletWithdrawRequest $request): JsonResponse
    {
        $wallet = $this->personalWallet($request);
        if ($wallet instanceof JsonResponse) {
            return $wallet;
        }

        return $this->runWithdraw($request, $wallet);
    }

    /**
     * Show the wallet of one business (caller must be its OWNER).
     *
     * @param Request $request Authenticated via the passport guard.
     * @param string $slug Business slug from the URL path.
     * @return JsonResponse Same shapes as show(), plus 404 unknown business
     *         and 403 when the caller is not the OWNER of that business.
     */
    #[OpenApiResponse(200, 'Business balance; owner is "business". The wallet is created on first call.', type: 'array{message: string, data: WalletResource}')]
    #[OpenApiResponse(403, 'The caller is not the OWNER of that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business exists with that slug.', type: 'array{message: string}')]
    public function businessShow(Request $request, string $slug): JsonResponse
    {
        $wallet = $this->businessWallet($request, $slug);
        if ($wallet instanceof JsonResponse) {
            return $wallet;
        }

        return $this->walletResponse($request, $wallet);
    }

    /**
     * Page through one business wallet's ledger (OWNER only).
     *
     * @param Request $request Authenticated; optional per_page query.
     * @param string $slug Business slug from the URL path.
     * @return JsonResponse Ledger page or the business-resolution errors.
     */
    #[OpenApiResponse(200, 'One ledger page plus pagination meta; identical shape to GET /api/wallet/transactions.', type: 'array{message: string, data: WalletTransactionResource[], meta: array{current_page: int, per_page: int, total: int, last_page: int}}')]
    #[OpenApiResponse(403, 'The caller is not the OWNER of that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business exists with that slug.', type: 'array{message: string}')]
    public function businessTransactions(Request $request, string $slug): JsonResponse
    {
        $wallet = $this->businessWallet($request, $slug);
        if ($wallet instanceof JsonResponse) {
            return $wallet;
        }

        return $this->ledgerResponse($request, $wallet);
    }

    /**
     * Register a pending top-up for one business wallet (OWNER only).
     *
     * @param WalletTopupRequest $request Validated channel and amount.
     * @param string $slug Business slug from the URL path.
     * @return JsonResponse Same as topup(), plus the business-resolution errors.
     */
    #[IgnoreResponse(200)]
    #[OpenApiResponse(201, 'Pending top-up row created for the business wallet.', type: 'array{message: string, data: WalletTransactionResource}')]
    #[OpenApiResponse(403, 'The caller is not the OWNER of that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business exists with that slug.', type: 'array{message: string}')]
    public function businessTopup(WalletTopupRequest $request, string $slug): JsonResponse
    {
        $wallet = $this->businessWallet($request, $slug);
        if ($wallet instanceof JsonResponse) {
            return $wallet;
        }

        return $this->runTopup($request, $wallet);
    }

    /**
     * Request a withdrawal from one business wallet (OWNER only).
     *
     * @param WalletWithdrawRequest $request Validated channel, amount, destination.
     * @param string $slug Business slug from the URL path.
     * @return JsonResponse Same as withdraw(), plus the business-resolution errors.
     */
    #[IgnoreResponse(200)]
    #[OpenApiResponse(201, 'Pending payout created and the business wallet already debited by amount plus fee.', type: 'array{message: string, data: array{transaction: WalletTransactionResource, balance: string}}')]
    #[OpenApiResponse(403, 'The caller is not the OWNER of that business.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No business exists with that slug.', type: 'array{message: string}')]
    public function businessWithdraw(WalletWithdrawRequest $request, string $slug): JsonResponse
    {
        $wallet = $this->businessWallet($request, $slug);
        if ($wallet instanceof JsonResponse) {
            return $wallet;
        }

        return $this->runWithdraw($request, $wallet);
    }

    /**
     * Resolve the caller's personal wallet, creating it when absent.
     *
     * @param Request $request Authenticated request.
     * @return Wallet|JsonResponse The wallet, or the ready 422/500 response.
     */
    private function personalWallet(Request $request): Wallet|JsonResponse
    {
        $user = $request->user();

        if ($user->role === UserAccountRoleEnum::Business) {
            return response()->json([
                'message' => __('wallet.not_available'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $wallet = $this->wallets->ensureUserWallet($user);
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        // ensureUserWallet only returns null for business accounts, already
        // rejected above.
        return $wallet ?? $this->failedResponse();
    }

    /**
     * Resolve the business wallet of a slug the caller owns.
     *
     * @param Request $request Authenticated request.
     * @param string $slug Business slug from the URL path.
     * @return Wallet|JsonResponse The wallet, or 404 unknown business /
     *         403 not the OWNER / 500 on persistence failure.
     */
    private function businessWallet(Request $request, string $slug): Wallet|JsonResponse
    {
        $business = $this->businessService->findBySlug($slug);
        if ($business === null) {
            return response()->json([
                'message' => __('wallet.business_not_found'),
            ], Response::HTTP_NOT_FOUND);
        }

        $membership = $this->businessService->membership($request->user(), $business);
        if ($membership === null || $membership->role !== EmployeeBusinessEnum::Owner) {
            return response()->json([
                'message' => __('wallet.not_owner'),
            ], Response::HTTP_FORBIDDEN);
        }

        try {
            return $this->wallets->ensureBusinessWallet($business);
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }
    }

    /**
     * Shared top-up execution after wallet resolution.
     *
     * @param WalletTopupRequest $request Validated input.
     * @param Wallet $wallet Target wallet.
     * @return JsonResponse 201 with the pending row, 422 with the mapped
     *         status message, or 500 generic.
     */
    private function runTopup(WalletTopupRequest $request, Wallet $wallet): JsonResponse
    {
        $method = $this->paymentMethods->findActive((int) $request->input('payment_method_id'));
        if ($method === null) {
            return response()->json([
                'message' => __('wallet.method_unavailable'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $result = $this->wallets->topup($wallet, $method, (float) $request->input('amount'));
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        if ($result['status'] !== WalletActionResultEnum::Ok) {
            return response()->json([
                'message' => __('wallet.' . $result['status']->wire()),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => __('wallet.topup_created'),
            'data' => WalletTransactionResource::make($result['transaction'])->resolve($request),
        ], Response::HTTP_CREATED);
    }

    /**
     * Shared withdrawal execution after wallet resolution.
     *
     * @param WalletWithdrawRequest $request Validated input.
     * @param Wallet $wallet Source wallet.
     * @return JsonResponse 201 with row + fresh balance, 422 mapped status,
     *         or 500 generic.
     */
    private function runWithdraw(WalletWithdrawRequest $request, Wallet $wallet): JsonResponse
    {
        $method = $this->paymentMethods->findActive((int) $request->input('payment_method_id'));
        if ($method === null) {
            return response()->json([
                'message' => __('wallet.method_unavailable'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $result = $this->wallets->withdraw(
                $wallet,
                $method,
                (float) $request->input('amount'),
                (string) $request->input('account_number'),
                (string) $request->input('account_name'),
            );
        } catch (Throwable $e) {
            report($e);

            return $this->failedResponse();
        }

        if ($result['status'] !== WalletActionResultEnum::Ok) {
            return response()->json([
                'message' => __('wallet.' . $result['status']->wire()),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => __('wallet.withdraw_requested'),
            'data' => [
                'transaction' => WalletTransactionResource::make($result['transaction'])->resolve($request),
                'balance' => $result['transaction']->wallet->fresh()->balance,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Standard wallet body response.
     *
     * @param Request $request For resource resolution.
     * @param Wallet $wallet Resolved wallet.
     * @return JsonResponse 200 message + WalletResource data.
     */
    private function walletResponse(Request $request, Wallet $wallet): JsonResponse
    {
        return response()->json([
            'message' => __('wallet.retrieved'),
            'data' => WalletResource::make($wallet)->resolve($request),
        ], Response::HTTP_OK);
    }

    /**
     * Standard paginated ledger body response.
     *
     * @param Request $request For resource resolution; per_page query is
     *        clamped to 1-100 here.
     * @param Wallet $wallet Target wallet.
     * @return JsonResponse 200 message + resource-collection page.
     */
    private function ledgerResponse(Request $request, Wallet $wallet): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->query('per_page', '20')));
        $page = $this->wallets->transactions($wallet, $perPage);

        return response()->json([
            'message' => __('wallet.retrieved'),
            'data' => WalletTransactionResource::collection($page)->resolve($request),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Generic 500 body for unexpected wallet failures.
     *
     * @return JsonResponse 500 with the failed message.
     */
    private function failedResponse(): JsonResponse
    {
        return response()->json([
            'message' => __('wallet.failed'),
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
