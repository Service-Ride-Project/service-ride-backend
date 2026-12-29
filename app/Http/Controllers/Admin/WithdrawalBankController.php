<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreWithdrawalBankRequest;
use App\Http\Requests\Admin\UpdateWithdrawalBankRequest;
use App\Http\Resources\WithdrawalBankResource;
use App\Models\WithdrawalBanks;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class WithdrawalBankController extends Controller
{
    private const LOGO_DIRECTORY = 'withdrawal-banks';

    #[OA\Post(
        path: '/api/admin/withdrawal-banks',
        description: 'Adds a bank that users can withdraw to. The logo is stored on the public disk.',
        summary: 'Create a withdrawal bank (admin)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['name', 'logo', 'fee'],
                    properties: [
                        new OA\Property(property: 'name', type: 'string', example: 'BCA', maxLength: 255),
                        new OA\Property(property: 'logo', type: 'string', format: 'binary', description: 'jpg, jpeg, png or webp, max 2 MB'),
                        new OA\Property(property: 'fee', type: 'integer', example: 6500, minimum: 0, description: 'Fee in rupiah charged per withdrawal'),
                    ],
                    type: 'object',
                ),
            ),
        ),
        tags: ['Admin - Withdrawal Banks'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Bank created',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'The bank, same shape as in GET /api/withdrawal-banks'),
                        new OA\Property(property: 'message', type: 'string', example: 'Withdrawal bank created successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The logo field is required.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['logo' => ['The logo field is required.']]),
                    ],
                ),
            ),
        ],
    )]
    public function store(StoreWithdrawalBankRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['logo'] = $request->file('logo')->store(self::LOGO_DIRECTORY, 'public');

        $bank = WithdrawalBanks::create($data);

        return WithdrawalBankResource::make($bank)
            ->additional(['message' => __('wallet.bank_created')])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Post(
        path: '/api/admin/withdrawal-banks/{bank}',
        description: 'Updates a bank. This is a POST because a file upload must be sent as multipart/form-data, which PATCH cannot carry in PHP. Send only the fields to change; a new logo replaces the old file.',
        summary: 'Update a withdrawal bank (admin)',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    properties: [
                        new OA\Property(property: 'name', type: 'string', example: 'BCA', maxLength: 255),
                        new OA\Property(property: 'logo', type: 'string', format: 'binary', description: 'jpg, jpeg, png or webp, max 2 MB'),
                        new OA\Property(property: 'fee', type: 'integer', example: 4000, minimum: 0),
                    ],
                    type: 'object',
                ),
            ),
        ),
        tags: ['Admin - Withdrawal Banks'],
        parameters: [
            new OA\Parameter(name: 'bank', description: 'Withdrawal bank ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Bank updated',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', description: 'The updated bank'),
                        new OA\Property(property: 'message', type: 'string', example: 'Withdrawal bank updated successfully.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
            new OA\Response(response: 404, description: 'Bank not found or deleted', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'No query results for model.')])),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The fee field must be an integer.'),
                        new OA\Property(property: 'errors', type: 'object', example: ['fee' => ['The fee field must be an integer.']]),
                    ],
                ),
            ),
        ],
    )]
    public function update(UpdateWithdrawalBankRequest $request, WithdrawalBanks $bank): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $previous = $bank->logo;
            $data['logo'] = $request->file('logo')->store(self::LOGO_DIRECTORY, 'public');

            if ($previous !== null) {
                Storage::disk('public')->delete($previous);
            }
        }

        $bank->update($data);

        return WithdrawalBankResource::make($bank)
            ->additional(['message' => __('wallet.bank_updated')])
            ->response();
    }

    #[OA\Delete(
        path: '/api/admin/withdrawal-banks/{bank}',
        description: 'Soft deletes the bank. It disappears from the list, and withdrawal accounts that use it can no longer be withdrawn to.',
        summary: 'Delete a withdrawal bank (admin)',
        security: [['sanctum' => []]],
        tags: ['Admin - Withdrawal Banks'],
        parameters: [
            new OA\Parameter(name: 'bank', description: 'Withdrawal bank ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Bank deleted',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Withdrawal bank deleted successfully.')]),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')])),
            new OA\Response(response: 403, description: 'Not an admin', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Only admins can perform this action.')])),
            new OA\Response(response: 404, description: 'Bank not found or already deleted', content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'No query results for model.')])),
        ],
    )]
    public function destroy(WithdrawalBanks $bank): JsonResponse
    {
        $bank->delete();

        return response()->json([
            'message' => __('wallet.bank_deleted'),
        ]);
    }
}
