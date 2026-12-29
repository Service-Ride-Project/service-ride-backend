<?php

namespace App\Http\Controllers;

use App\Http\Requests\Wallet\StoreWithdrawalAccountRequest;
use App\Http\Requests\Wallet\UpdateWithdrawalAccountRequest;
use App\Http\Resources\WithdrawalAccountResource;
use App\Models\UserWithdrawals;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class WithdrawalAccountController extends Controller
{
    #[OA\Get(
        path: '/api/withdrawal-accounts',
        description: 'Withdrawal accounts of the logged-in user. Deleted accounts are not listed.',
        summary: 'List your withdrawal accounts',
        security: [['sanctum' => []]],
        tags: ['Withdrawal Accounts'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Withdrawal accounts, newest first',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 4),
                                    new OA\Property(property: 'name', type: 'string', example: 'Budi Santoso'),
                                    new OA\Property(property: 'account_number', type: 'string', example: '999888'),
                                    new OA\Property(
                                        property: 'bank',
                                        type: 'object',
                                        nullable: true,
                                        properties: [
                                            new OA\Property(property: 'id', type: 'integer', example: 1),
                                            new OA\Property(property: 'name', type: 'string', example: 'BCA'),
                                            new OA\Property(property: 'logo', type: 'string', format: 'uri', nullable: true),
                                            new OA\Property(property: 'fee', type: 'integer', example: 6500),
                                        ],
                                    ),
                                ],
                                type: 'object',
                            ),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
        ],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        return WithdrawalAccountResource::collection(
            UserWithdrawals::with('withdrawalBanks')
                ->where('user_id', $request->user()->id)
                ->latest('id')
                ->get()
        );
    }

    #[OA\Post(
        path: '/api/withdrawal-accounts',
        summary: 'Add a withdrawal account',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['withdrawal_banks_id', 'name', 'account_number'],
                properties: [
                    new OA\Property(property: 'withdrawal_banks_id', type: 'integer', example: 1, description: 'Bank ID from GET /api/withdrawal-banks'),
                    new OA\Property(property: 'name', type: 'string', example: 'Budi Santoso', maxLength: 255, description: 'Account holder name'),
                    new OA\Property(property: 'account_number', type: 'string', example: '999888', maxLength: 50),
                ],
                type: 'object',
            ),
        ),
        tags: ['Withdrawal Accounts'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Account added',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'The account, same shape as in the list'),
                        new OA\Property(property: 'message', type: 'string', example: 'Withdrawal account added successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error or unknown bank',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The selected withdrawal banks id is invalid.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['withdrawal_banks_id' => ['The selected withdrawal banks id is invalid.']]),
                    ],
                ),
            ),
        ],
    )]
    public function store(StoreWithdrawalAccountRequest $request): JsonResponse
    {
        $account = UserWithdrawals::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ])->load('withdrawalBanks');

        return WithdrawalAccountResource::make($account)
            ->additional(['message' => __('wallet.account_created')])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Patch(
        path: '/api/withdrawal-accounts/{account}',
        description: 'Only the owner of the account can update it. Send only the fields to change.',
        summary: 'Update a withdrawal account',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'withdrawal_banks_id', type: 'integer', example: 2),
                    new OA\Property(property: 'name', type: 'string', example: 'Budi Santoso', maxLength: 255),
                    new OA\Property(property: 'account_number', type: 'string', example: '999888', maxLength: 50),
                ],
                type: 'object',
            ),
        ),
        tags: ['Withdrawal Accounts'],
        parameters: [
            new OA\Parameter(name: 'account', description: 'Withdrawal account ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 4)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Account updated',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'The updated account'),
                        new OA\Property(property: 'message', type: 'string', example: 'Withdrawal account updated successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'The account belongs to someone else', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.')])),
            new OA\Response(response: 404, description: 'Account not found or already deleted', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'No query results for model.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The name field is required.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['name' => ['The name field is required.']]),
                    ],
                ),
            ),
        ],
    )]
    public function update(UpdateWithdrawalAccountRequest $request, UserWithdrawals $account): JsonResponse
    {
        $account->update($request->validated());

        return WithdrawalAccountResource::make($account->load('withdrawalBanks'))
            ->additional(['message' => __('wallet.account_updated')])
            ->response();
    }

    #[OA\Delete(
        path: '/api/withdrawal-accounts/{account}',
        description: 'Soft deletes the account. Withdrawals already requested with it keep their record.',
        summary: 'Delete a withdrawal account',
        security: [['sanctum' => []]],
        tags: ['Withdrawal Accounts'],
        parameters: [
            new OA\Parameter(name: 'account', description: 'Withdrawal account ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 4)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Account deleted',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Withdrawal account deleted successfully.')]),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'The account belongs to someone else', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Forbidden')])),
            new OA\Response(response: 404, description: 'Account not found or already deleted', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'No query results for model.')])),
        ],
    )]
    public function destroy(Request $request, UserWithdrawals $account): JsonResponse
    {
        abort_unless($account->user_id === $request->user()->id, Response::HTTP_FORBIDDEN);

        $account->delete();

        return response()->json([
            'message' => __('wallet.account_deleted'),
        ]);
    }
}
