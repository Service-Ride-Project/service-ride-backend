<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wallet\ListWalletTransactionsRequest;
use App\Http\Requests\Wallet\ReviewWalletTransactionRequest;
use App\Http\Resources\WalletTransactionResource;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class WalletTransactionController extends Controller
{
    public function __construct(private WalletService $wallets) {}

    #[OA\Get(
        path: '/api/admin/wallet-transactions',
        description: 'All wallet transactions of all owners, newest first, 20 per page, with the owner of each wallet. Use `status=pending` and `overdue=1` to find the withdrawals to process.',
        summary: 'List wallet transactions (admin)',
        security: [['sanctum' => []]],
        tags: ['Admin - Wallet Transactions'],
        parameters: [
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
                                    new OA\Property(property: 'type', type: 'string', example: 'withdrawal', enum: ['topup', 'withdrawal', 'expense']),
                                    new OA\Property(property: 'status', type: 'string', example: 'pending', enum: ['pending', 'completed', 'failed', 'cancelled']),
                                    new OA\Property(property: 'amount', type: 'integer', example: 50000),
                                    new OA\Property(property: 'fee', type: 'integer', example: 6500),
                                    new OA\Property(property: 'total', type: 'integer', example: 56500),
                                    new OA\Property(property: 'due_at', type: 'string', format: 'date-time', nullable: true),
                                    new OA\Property(property: 'overdue', type: 'boolean', example: true),
                                    new OA\Property(property: 'has_proof', type: 'boolean', example: false),
                                    new OA\Property(
                                        property: 'wallet',
                                        type: 'object',
                                        description: 'The wallet and its owner',
                                        properties: [
                                            new OA\Property(property: 'id', type: 'integer', example: 3),
                                            new OA\Property(property: 'type', type: 'string', example: 'individual', enum: ['individual', 'business']),
                                            new OA\Property(property: 'business_id', type: 'integer', example: null, nullable: true),
                                            new OA\Property(property: 'balance', type: 'integer', example: 43500),
                                            new OA\Property(
                                                property: 'user',
                                                type: 'object',
                                                nullable: true,
                                                properties: [
                                                    new OA\Property(property: 'id', type: 'integer', example: 2),
                                                    new OA\Property(property: 'name', type: 'string', example: 'Budi Santoso'),
                                                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'budi@example.com'),
                                                ],
                                            ),
                                            new OA\Property(
                                                property: 'business',
                                                type: 'object',
                                                nullable: true,
                                                properties: [
                                                    new OA\Property(property: 'id', type: 'integer', example: 5),
                                                    new OA\Property(property: 'name', type: 'string', example: 'Bengkel Maju'),
                                                ],
                                            ),
                                        ],
                                    ),
                                    new OA\Property(property: 'snapshots', type: 'array', items: new OA\Items(type: 'object')),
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
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
            new OA\Response(response: 422, description: 'Invalid filter value', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'The selected status is invalid.')])),
        ],
    )]
    public function index(ListWalletTransactionsRequest $request): AnonymousResourceCollection
    {
        $query = WalletTransaction::query()
            ->with(['wallet.user', 'wallet.business', 'snapshots'])
            ->latest('id');

        return WalletTransactionResource::collection(
            $this->wallets->filterTransactions(
                $query,
                $request->validated('type'),
                $request->validated('status'),
                $request->boolean('overdue'),
            )->paginate(20)
        );
    }

    #[OA\Patch(
        path: '/api/admin/wallet-transactions/{transaction}',
        description: "Reviews a pending transaction.\n\n- **approve**: a top up credits the wallet; a withdrawal is completed.\n- **reject**: a top up is cancelled (its proof is marked rejected); a withdrawal is cancelled and its amount plus fee is refunded.\n- **fail**: the transfer could not be made. Status becomes failed; for a withdrawal the amount plus fee is refunded.\n\nThe optional note is stored in the status timeline.",
        summary: 'Approve, reject or fail a pending transaction (admin)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['action'],
                properties: [
                    new OA\Property(property: 'action', type: 'string', example: 'approve', enum: ['approve', 'reject', 'fail']),
                    new OA\Property(property: 'note', type: 'string', example: 'Matches the bank statement', nullable: true, maxLength: 500),
                ],
                type: 'object',
            ),
        ),
        tags: ['Admin - Wallet Transactions'],
        parameters: [
            new OA\Parameter(name: 'transaction', description: 'Transaction ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 15)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Transaction reviewed',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'Transaction with its new status'),
                        new OA\Property(property: 'message', type: 'string', example: 'Transaction approved successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
            new OA\Response(response: 404, description: 'Transaction not found', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'No query results for model.')])),
            new OA\Response(
                response: 422,
                description: 'Invalid action, or the transaction is not pending',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Only pending transactions can be changed.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['action' => ['Only pending transactions can be changed.']]),
                    ],
                ),
            ),
        ],
    )]
    public function review(ReviewWalletTransactionRequest $request, WalletTransaction $transaction): JsonResponse
    {
        $action = $request->validated('action');

        $reviewed = $this->wallets->review($transaction, $action, $request->validated('note'));

        $message = match ($action) {
            'approve' => 'wallet.approved',
            'reject' => 'wallet.rejected',
            'fail' => 'wallet.failed',
        };

        return WalletTransactionResource::make($reviewed)
            ->additional(['message' => __($message)])
            ->response();
    }

    #[OA\Get(
        path: '/api/admin/wallet-transactions/{transaction}/proof',
        description: 'Returns the proof of payment file of a top up, for review.',
        summary: 'Open the proof of payment of a transaction (admin)',
        security: [['sanctum' => []]],
        tags: ['Admin - Wallet Transactions'],
        parameters: [
            new OA\Parameter(name: 'transaction', description: 'Transaction ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 15)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The proof file',
                content: new OA\MediaType(mediaType: 'application/octet-stream', schema: new OA\Schema(type: 'string', format: 'binary')),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
            new OA\Response(response: 404, description: 'No proof uploaded for this transaction', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Not Found')])),
        ],
    )]
    public function proof(WalletTransaction $transaction): Response
    {
        abort_if($transaction->proof_file === null, Response::HTTP_NOT_FOUND);

        return Storage::disk('local')->response($transaction->proof_file);
    }
}
