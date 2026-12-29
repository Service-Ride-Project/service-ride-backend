<?php

namespace App\Http\Controllers;

use App\Http\Requests\Region\ValidatePostalCodeRequest;
use App\Http\Requests\Region\ValidateRegionRequest;
use App\Services\RegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class RegionController extends Controller
{
    public function __construct(private RegionService $regions) {}

    #[OA\Get(
        path: '/api/regions/provinces',
        summary: 'List all provinces',
        tags: ['Regions'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of provinces',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                    ],
                ),
            ),
            new OA\Response(response: 503, description: 'Regions service unavailable'),
        ],
    )]
    public function provinces(): JsonResponse
    {
        return $this->respond(fn () => $this->data($this->regions->provinces()));
    }

    #[OA\Get(
        path: '/api/regions/regencies',
        summary: 'List regencies and cities, optionally filtered by province',
        tags: ['Regions'],
        parameters: [
            new OA\Parameter(
                name: 'province_code',
                description: 'Province code (2 digits). Empty returns all regencies.',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', example: '11'),
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of regencies'),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 503, description: 'Regions service unavailable'),
        ],
    )]
    public function regencies(Request $request): JsonResponse
    {
        $request->validate(['province_code' => ['nullable', 'string', 'size:2']]);

        return $this->respond(fn () => $this->data($this->regions->regencies($request->query('province_code'))));
    }

    #[OA\Get(
        path: '/api/regions/regencies/{code}/districts',
        summary: 'List districts in a regency or city',
        tags: ['Regions'],
        parameters: [
            new OA\Parameter(
                name: 'code',
                description: 'Regency code in PP.KK format',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string', example: '11.01'),
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of districts'),
            new OA\Response(response: 400, description: 'Invalid code format'),
            new OA\Response(response: 404, description: 'Regency not found'),
            new OA\Response(response: 503, description: 'Regions service unavailable'),
        ],
    )]
    public function districts(string $code): JsonResponse
    {
        if (! preg_match('/^\d{2}\.\d{2}$/', $code)) {
            return $this->error(Response::HTTP_BAD_REQUEST, 'invalid_argument', 'input tidak valid');
        }

        return $this->respond(function () use ($code) {
            $districts = $this->regions->districts($code);

            return $districts === null
                ? $this->error(Response::HTTP_NOT_FOUND, 'not_found', 'data tidak ditemukan')
                : $this->data($districts);
        });
    }

    #[OA\Get(
        path: '/api/regions/postal-codes/{postalCode}',
        summary: 'List every location that uses a postal code',
        tags: ['Regions'],
        parameters: [
            new OA\Parameter(
                name: 'postalCode',
                description: '5-digit postal code',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string', pattern: '^\d{5}$', example: '10110'),
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of locations; one postal code can cover up to 9 districts'),
            new OA\Response(response: 400, description: 'Postal code is not 5 digits'),
            new OA\Response(response: 404, description: 'Postal code not found'),
            new OA\Response(response: 503, description: 'Regions service unavailable'),
        ],
    )]
    public function postalCode(string $postalCode): JsonResponse
    {
        if (! preg_match('/^\d{5}$/', $postalCode)) {
            return $this->error(Response::HTTP_BAD_REQUEST, 'invalid_argument', 'input tidak valid');
        }

        return $this->respond(function () use ($postalCode) {
            $locations = $this->regions->postalLocations($postalCode);

            return $locations === null
                ? $this->error(Response::HTTP_NOT_FOUND, 'not_found', 'data tidak ditemukan')
                : $this->data($locations);
        });
    }

    #[OA\Post(
        path: '/api/regions/validate/region',
        summary: 'Check that a province, regency and district belong together',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['province_code'],
                properties: [
                    new OA\Property(property: 'province_code', type: 'string', example: '11', maxLength: 2),
                    new OA\Property(property: 'regency_code', type: 'string', example: '11.01', maxLength: 5),
                    new OA\Property(property: 'district_code', type: 'string', example: '11.01.01', maxLength: 8),
                ],
            ),
        ),
        tags: ['Regions'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Validation result. Always 200; check valid and errors.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            properties: [
                                new OA\Property(property: 'valid', type: 'boolean', example: true),
                                new OA\Property(property: 'errors', type: 'array', items: new OA\Items(type: 'object')),
                            ],
                            type: 'object',
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 503, description: 'Regions service unavailable'),
        ],
    )]
    public function validateRegion(ValidateRegionRequest $request): JsonResponse
    {
        return $this->respond(fn () => $this->data($this->regions->validateRegion($request->validated())));
    }

    #[OA\Post(
        path: '/api/regions/validate/postal-code',
        summary: 'Check that a postal code exists, optionally matched to a region filter',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['postal_code'],
                properties: [
                    new OA\Property(property: 'postal_code', type: 'string', pattern: '^\d{5}$', example: '10110'),
                    new OA\Property(property: 'province_code', type: 'string', example: '31', maxLength: 2),
                    new OA\Property(property: 'regency_code', type: 'string', example: '31.71', maxLength: 5),
                    new OA\Property(property: 'district_code', type: 'string', example: '31.71.01', maxLength: 8),
                ],
            ),
        ),
        tags: ['Regions'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Validation result. Always 200; check valid, errors and matches.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            properties: [
                                new OA\Property(property: 'valid', type: 'boolean', example: true),
                                new OA\Property(property: 'errors', type: 'array', items: new OA\Items(type: 'object')),
                                new OA\Property(property: 'matches', type: 'array', items: new OA\Items(type: 'object')),
                            ],
                            type: 'object',
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 503, description: 'Regions service unavailable'),
        ],
    )]
    public function validatePostalCode(ValidatePostalCodeRequest $request): JsonResponse
    {
        return $this->respond(fn () => $this->data($this->regions->validatePostalCode($request->validated())));
    }

    private function respond(callable $callback): JsonResponse
    {
        try {
            return $callback();
        } catch (RuntimeException) {
            return $this->error(Response::HTTP_SERVICE_UNAVAILABLE, 'internal', 'layanan wilayah sedang tidak tersedia');
        }
    }

    private function data(mixed $data): JsonResponse
    {
        return response()->json(['data' => $data]);
    }

    private function error(int $status, string $code, string $message): JsonResponse
    {
        return response()->json(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}
