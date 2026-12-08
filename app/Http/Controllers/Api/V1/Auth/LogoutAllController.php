<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutAllController extends Controller
{
    /**
     * Revoke every refresh token and device owned by the account.
     */
    public function __invoke(Request $request, TokenService $tokenService): JsonResponse
    {
        $tokenService->revokeAll($request->user(), 'logout_all');

        return response()->json([
            'message' => 'Semua sesi berhasil diakhiri.',
        ]);
    }
}
