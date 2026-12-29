<?php

namespace App\Http\Controllers;

use App\Http\Requests\Wallet\ListWalletTransactionsRequest;
use App\Http\Requests\Wallet\StoreExpenseRequest;
use App\Http\Requests\Wallet\StoreProofRequest;
use App\Http\Requests\Wallet\StoreTopupRequest;
use App\Http\Requests\Wallet\StoreWithdrawalRequest;
use App\Http\Resources\WalletResource;
use App\Http\Resources\WalletTransactionResource;
use App\Models\PaymentMethod;
use App\Models\UserWithdrawals;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class WalletController extends Controller
{
    public function __construct(private WalletService $wallets) {}

    #[OA\Get(
        path: '/api/wallets',
        description: 'Returns the individual wallet of the logged-in user. A business owner also gets one wallet per business they own.',
        summary: 'List the wallets the user can manage',
        security: [['sanctum' => []]],
        tags: ['Wallets'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Wallets the user can manage',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 3),
                                    new OA\Property(property: 'type', type: 'string', example: 'individual', enum: ['individual', 'business']),
                                    new OA\Property(property: 'business_id', type: 'integer', example: null, nullable: true),
                                    new OA\Property(property: 'balance', type: 'integer', example: 100000, description: 'Balance in rupiah'),
                                ],
                                type: 'object',
                            ),
                        ),
                    ],
                ),
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated',
                content: new OA\JsonContent(
                    properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')],
                ),
            ),
        ],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        return WalletResource::collection($this->wallets->wallets($request->user()));
    }

    #[OA\Get(
        path: '/api/wallets/{wallet}',
        description: 'Only the owner of an individual wallet, or the owner of the business of a business wallet, can read it.',
        summary: 'Get one wallet',
        security: [['sanctum' => []]],
        tags: ['Wallets'],
        parameters: [
            new OA\Parameter(name: 'wallet', description: 'Wallet ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 3)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The wallet',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 3),
                                new OA\Property(property: 'type', type: 'string', example: 'individual', enum: ['individual', 'business']),
                                new OA\Property(property: 'business_id', type: 'integer', example: null, nullable: true),
                                new OA\Property(property: 'balance', type: 'integer', example: 100000),
                            ],
                            type: 'object',
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'The wallet belongs to someone else', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.')])),
        ],
    )]
    public function show(Wallet $wallet): WalletResource
    {
        Gate::authorize('view', $wallet);

        return new WalletResource($wallet);
    }

    #[OA\Get(
        path: '/api/wallets/{wallet}/transactions',
        description: 'Paginated history of a wallet, newest first, 20 per page. Filters are optional and can be combined.',
        summary: 'List transactions of a wallet',
        security: [['sanctum' => []]],
        tags: ['Wallets'],
        parameters: [
            new OA\Parameter(name: 'wallet', description: 'Wallet ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 3)),
            new OA\Parameter(name: 'type', description: 'Filter by transaction type', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['topup', 'withdrawal', 'expense'])),
            new OA\Parameter(name: 'status', description: 'Filter by status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['pending', 'completed', 'failed', 'cancelled'])),
            new OA\Parameter(name: 'overdue', description: 'Only pending withdrawals past their due date', in: 'query', required: false, schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'page', description: 'Page number', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A page of transactions',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 15),
                                    new OA\Property(property: 'wallet_id', type: 'integer', example: 3),
                                    new OA\Property(property: 'type', type: 'string', example: 'topup', enum: ['topup', 'withdrawal', 'expense']),
                                    new OA\Property(property: 'status', type: 'string', example: 'pending', enum: ['pending', 'completed', 'failed', 'cancelled']),
                                    new OA\Property(property: 'amount', type: 'integer', example: 100000, description: 'Amount in rupiah'),
                                    new OA\Property(property: 'fee', type: 'integer', example: 2000),
                                    new OA\Property(property: 'total', type: 'integer', example: 102000, description: 'Amount plus fee: what is paid or debited'),
                                    new OA\Property(property: 'description', type: 'string', example: null, nullable: true),
                                    new OA\Property(property: 'payment_method', type: 'object', description: 'Snapshot of the payment method, top ups only', nullable: true),
                                    new OA\Property(property: 'payment_instructions', type: 'string', description: 'HTML steps to pay. Only set while a top up is pending.', nullable: true, example: null),
                                    new OA\Property(property: 'user_withdrawal_id', type: 'integer', example: null, nullable: true),
                                    new OA\Property(property: 'due_at', type: 'string', format: 'date-time', example: null, nullable: true, description: 'Withdrawals only: 7 days after the request'),
                                    new OA\Property(property: 'overdue', type: 'boolean', example: false),
                                    new OA\Property(property: 'has_proof', type: 'boolean', example: true),
                                    new OA\Property(property: 'proof_status', type: 'string', example: 'pending', nullable: true, enum: ['pending', 'approved', 'rejected']),
                                    new OA\Property(property: 'proof_message', type: 'string', example: null, nullable: true),
                                    new OA\Property(property: 'snapshots', type: 'array', description: 'Status timeline, oldest first', items: new OA\Items(type: 'object')),
                                    new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
                                ],
                                type: 'object',
                            ),
                        ),
                        new OA\Property(property: 'links', type: 'object', description: 'Pagination links'),
                        new OA\Property(property: 'meta', type: 'object', description: 'Pagination meta'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'The wallet belongs to someone else', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.')])),
            new OA\Response(response: 422, description: 'Invalid filter value', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'The selected status is invalid.')])),
        ],
    )]
    public function transactions(ListWalletTransactionsRequest $request, Wallet $wallet): AnonymousResourceCollection
    {
        $query = WalletTransaction::query()->where('wallet_id', $wallet->id)->with('snapshots')->latest('id');

        return WalletTransactionResource::collection(
            $this->wallets->filterTransactions(
                $query,
                $request->validated('type'),
                $request->validated('status'),
                $request->boolean('overdue'),
            )->paginate(20)
        );
    }

    #[OA\Get(
        path: '/api/wallets/{wallet}/transactions/{transaction}',
        summary: 'Get one transaction with its status timeline',
        security: [['sanctum' => []]],
        tags: ['Wallets'],
        parameters: [
            new OA\Parameter(name: 'wallet', description: 'Wallet ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 3)),
            new OA\Parameter(name: 'transaction', description: 'Transaction ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 15)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The transaction',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 15),
                                new OA\Property(property: 'wallet_id', type: 'integer', example: 3),
                                new OA\Property(property: 'type', type: 'string', example: 'topup', enum: ['topup', 'withdrawal', 'expense']),
                                new OA\Property(property: 'status', type: 'string', example: 'completed', enum: ['pending', 'completed', 'failed', 'cancelled']),
                                new OA\Property(property: 'amount', type: 'integer', example: 100000),
                                new OA\Property(property: 'fee', type: 'integer', example: 2000),
                                new OA\Property(property: 'total', type: 'integer', example: 102000),
                                new OA\Property(property: 'description', type: 'string', example: null, nullable: true),
                                new OA\Property(property: 'payment_method', type: 'object', nullable: true),
                                new OA\Property(property: 'payment_instructions', type: 'string', description: 'HTML steps to pay. Only set while the top up is pending.', nullable: true, example: null),
                                new OA\Property(property: 'user_withdrawal_id', type: 'integer', example: null, nullable: true),
                                new OA\Property(property: 'due_at', type: 'string', format: 'date-time', example: null, nullable: true),
                                new OA\Property(property: 'overdue', type: 'boolean', example: false),
                                new OA\Property(property: 'has_proof', type: 'boolean', example: true),
                                new OA\Property(property: 'proof_status', type: 'string', example: 'approved', nullable: true, enum: ['pending', 'approved', 'rejected']),
                                new OA\Property(property: 'proof_message', type: 'string', example: null, nullable: true),
                                new OA\Property(
                                    property: 'snapshots',
                                    type: 'array',
                                    items: new OA\Items(
                                        properties: [
                                            new OA\Property(property: 'status', type: 'string', example: 'completed'),
                                            new OA\Property(property: 'note', type: 'string', example: null, nullable: true),
                                            new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
                                        ],
                                        type: 'object',
                                    ),
                                ),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
                            ],
                            type: 'object',
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'The wallet belongs to someone else', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.')])),
            new OA\Response(response: 404, description: 'The transaction is not in this wallet', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Not Found')])),
        ],
    )]
    public function transaction(Wallet $wallet, WalletTransaction $transaction): WalletTransactionResource
    {
        Gate::authorize('view', $wallet);
        $this->ensureInWallet($wallet, $transaction);

        return new WalletTransactionResource($transaction->load('snapshots'));
    }

    #[OA\Post(
        path: '/api/wallets/{wallet}/topups',
        description: 'Creates a pending top up. The wallet is credited with `amount` only after an admin approves it. The user pays `amount + fee`, where the fee comes from the payment method (a percentage of `amount`, or a fixed rupiah amount). A proof of payment is optional and can also be uploaded later.',
        summary: 'Request a top up',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['payment_method_id', 'amount'],
                    properties: [
                        new OA\Property(property: 'payment_method_id', type: 'integer', example: 1, description: 'Active payment method'),
                        new OA\Property(property: 'amount', type: 'integer', example: 100000, minimum: 1, description: 'Amount to credit, in rupiah'),
                        new OA\Property(property: 'proof', type: 'string', format: 'binary', nullable: true, description: 'Proof of payment: jpg, jpeg, png or pdf, max 5 MB'),
                        new OA\Property(property: 'proof_message', type: 'string', example: 'Transferred this morning', nullable: true, maxLength: 1000),
                    ],
                    type: 'object',
                ),
            ),
        ),
        tags: ['Wallets'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Top up request created',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'Transaction, same shape as the transaction detail, with status pending'),
                        new OA\Property(property: 'message', type: 'string', example: 'Top up request created successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'The wallet belongs to someone else', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error, for example an inactive payment method',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The selected payment method id is invalid.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['payment_method_id' => ['The selected payment method id is invalid.']]),
                    ],
                ),
            ),
        ],
    )]
    public function topup(StoreTopupRequest $request, Wallet $wallet): JsonResponse
    {
        $data = $request->validated();

        $transaction = $this->wallets->topup(
            $wallet,
            PaymentMethod::findOrFail($data['payment_method_id']),
            (int) $data['amount'],
            $request->file('proof'),
            $data['proof_message'] ?? null,
        );

        return $this->created($transaction, 'wallet.topup_created');
    }

    #[OA\Post(
        path: '/api/wallets/{wallet}/transactions/{transaction}/proof',
        description: 'Uploads or replaces the proof of payment of a pending top up. The previous file is deleted.',
        summary: 'Upload proof of payment for a pending top up',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['proof'],
                    properties: [
                        new OA\Property(property: 'proof', type: 'string', format: 'binary', description: 'jpg, jpeg, png or pdf, max 5 MB'),
                        new OA\Property(property: 'proof_message', type: 'string', example: 'Transferred this morning', nullable: true, maxLength: 1000),
                    ],
                    type: 'object',
                ),
            ),
        ),
        tags: ['Wallets'],
        parameters: [
            new OA\Parameter(name: 'wallet', description: 'Wallet ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 3)),
            new OA\Parameter(name: 'transaction', description: 'Top up transaction ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 15)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Proof uploaded',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'Transaction with has_proof true and proof_status pending'),
                        new OA\Property(property: 'message', type: 'string', example: 'Proof of payment uploaded successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'The wallet belongs to someone else', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.')])),
            new OA\Response(response: 404, description: 'The transaction is not in this wallet', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Not Found')])),
            new OA\Response(
                response: 422,
                description: 'Not a top up, not pending, or invalid file',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'A proof of payment can only be uploaded for a pending top up.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['proof' => ['A proof of payment can only be uploaded for a pending top up.']]),
                    ],
                ),
            ),
        ],
    )]
    public function proof(StoreProofRequest $request, Wallet $wallet, WalletTransaction $transaction): JsonResponse
    {
        $this->ensureInWallet($wallet, $transaction);

        $updated = $this->wallets->attachProof(
            $transaction,
            $request->file('proof'),
            $request->validated('proof_message'),
        );

        return WalletTransactionResource::make($updated)
            ->additional(['message' => __('wallet.proof_uploaded')])
            ->response();
    }

    #[OA\Post(
        path: '/api/wallets/{wallet}/transactions/{transaction}/cancel',
        description: 'Cancels a pending top up or withdrawal. A cancelled withdrawal refunds its amount and fee to the wallet. Transactions that are no longer pending cannot be cancelled.',
        summary: 'Cancel a pending transaction',
        security: [['sanctum' => []]],
        tags: ['Wallets'],
        parameters: [
            new OA\Parameter(name: 'wallet', description: 'Wallet ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 3)),
            new OA\Parameter(name: 'transaction', description: 'Transaction ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 15)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Transaction cancelled',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'Transaction with status cancelled'),
                        new OA\Property(property: 'message', type: 'string', example: 'Transaction cancelled successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'The wallet belongs to someone else', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.')])),
            new OA\Response(response: 404, description: 'The transaction is not in this wallet', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Not Found')])),
            new OA\Response(
                response: 422,
                description: 'The transaction is not pending',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Only pending transactions can be changed.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['action' => ['Only pending transactions can be changed.']]),
                    ],
                ),
            ),
        ],
    )]
    public function cancel(Wallet $wallet, WalletTransaction $transaction): JsonResponse
    {
        Gate::authorize('manage', $wallet);
        $this->ensureInWallet($wallet, $transaction);

        return WalletTransactionResource::make($this->wallets->cancel($transaction))
            ->additional(['message' => __('wallet.cancelled')])
            ->response();
    }

    #[OA\Post(
        path: '/api/wallets/{wallet}/withdrawals',
        description: 'Requests a withdrawal to one of the user\'s own withdrawal accounts. The wallet is debited `amount + bank fee` right away and the request stays pending until an admin completes or fails it. `due_at` is 7 days after the request.',
        summary: 'Request a withdrawal',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['user_withdrawal_id', 'amount'],
                properties: [
                    new OA\Property(property: 'user_withdrawal_id', type: 'integer', example: 4, description: 'One of your withdrawal accounts'),
                    new OA\Property(property: 'amount', type: 'integer', example: 50000, minimum: 1, description: 'Amount the user receives, in rupiah'),
                ],
                type: 'object',
            ),
        ),
        tags: ['Wallets'],
        parameters: [
            new OA\Parameter(name: 'wallet', description: 'Wallet ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 3)),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Withdrawal request created',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'Transaction with status pending, fee, total and due_at'),
                        new OA\Property(property: 'message', type: 'string', example: 'Withdrawal request created successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'The wallet belongs to someone else', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error, insufficient balance, or the withdrawal account is unavailable',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The wallet balance is not enough for this amount.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['amount' => ['The wallet balance is not enough for this amount.']]),
                    ],
                ),
            ),
        ],
    )]
    public function withdraw(StoreWithdrawalRequest $request, Wallet $wallet): JsonResponse
    {
        $data = $request->validated();

        $transaction = $this->wallets->withdraw(
            $wallet,
            UserWithdrawals::with('withdrawalBanks')->findOrFail($data['user_withdrawal_id']),
            (int) $data['amount'],
        );

        return $this->created($transaction, 'wallet.withdrawal_created');
    }

    #[OA\Post(
        path: '/api/wallets/{wallet}/expenses',
        description: 'Spends balance from the wallet on a transaction inside the application. It is completed immediately and has no fee.',
        summary: 'Record an expense from the wallet',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['amount'],
                properties: [
                    new OA\Property(property: 'amount', type: 'integer', example: 30000, minimum: 1, description: 'Amount in rupiah'),
                    new OA\Property(property: 'description', type: 'string', example: 'Spare parts', nullable: true, maxLength: 255),
                ],
                type: 'object',
            ),
        ),
        tags: ['Wallets'],
        parameters: [
            new OA\Parameter(name: 'wallet', description: 'Wallet ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 3)),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Expense recorded',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'Transaction with status completed'),
                        new OA\Property(property: 'message', type: 'string', example: 'Expense recorded successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'The wallet belongs to someone else', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error or insufficient balance',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The wallet balance is not enough for this amount.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['amount' => ['The wallet balance is not enough for this amount.']]),
                    ],
                ),
            ),
        ],
    )]
    public function expense(StoreExpenseRequest $request, Wallet $wallet): JsonResponse
    {
        $data = $request->validated();

        $transaction = $this->wallets->expense(
            $wallet,
            (int) $data['amount'],
            $data['description'] ?? null,
        );

        return $this->created($transaction, 'wallet.expense_created');
    }

    private function ensureInWallet(Wallet $wallet, WalletTransaction $transaction): void
    {
        abort_unless($transaction->wallet_id === $wallet->id, Response::HTTP_NOT_FOUND);
    }

    private function created(WalletTransaction $transaction, string $message): JsonResponse
    {
        return WalletTransactionResource::make($transaction)
            ->additional(['message' => __($message)])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
