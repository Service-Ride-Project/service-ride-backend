<?php

namespace App\Http\Controllers;

use App\Http\Resources\WithdrawalBankResource;
use App\Models\WithdrawalBanks;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class WithdrawalBankController extends Controller
{
    #[OA\Get(
        path: '/api/withdrawal-banks',
        description: 'Banks a withdrawal account can be added with, with the fee charged per withdrawal.',
        summary: 'List banks for withdrawal accounts',
        security: [['sanctum' => []]],
        tags: ['Withdrawal Accounts'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Banks, by name',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'id', type: 'integer', example: 1),
                                    new OA\Property(property: 'name', type: 'string', example: 'BCA'),
                                    new OA\Property(property: 'logo', type: 'string', format: 'uri', nullable: true, example: 'http://localhost/storage/withdrawal-banks/bca.png'),
                                    new OA\Property(property: 'fee', type: 'integer', example: 6500, description: 'Fee in rupiah charged per withdrawal'),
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
    public function index(): AnonymousResourceCollection
    {
        return WithdrawalBankResource::collection(
            WithdrawalBanks::orderBy('name')->get()
        );
    }
}
