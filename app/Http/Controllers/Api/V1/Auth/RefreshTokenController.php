<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\RefreshTokenRequest;
use App\Services\Auth\TokenService;
use Illuminate\Http\JsonResponse;

class RefreshTokenController extends Controller
{
    /**
     * Rotate the refresh token into a fresh token pair.
     */
    public function __invoke(RefreshTokenRequest $request, TokenService $tokenService): JsonResponse
    {
        $token = $tokenService->rotate(
            $request->string('refresh_token')->toString(),
            $request->deviceData(),
        );

        return response()->json([
            'message' => 'Token berhasil diperbarui.',
            'data' => [
                'token' => $token,
            ],
        ]);
    }
}
