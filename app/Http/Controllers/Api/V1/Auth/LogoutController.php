<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\Auth\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    /**
     * Revoke the refresh tokens of the current device.
     */
    public function __invoke(Request $request, TokenService $tokenService): JsonResponse
    {
        $claims = $request->attributes->get('access_token_payload', []);
        $device = isset($claims['did']) ? Device::query()->find($claims['did']) : null;

        if ($device && $device->user_id === $request->user()->id) {
            $tokenService->revokeDevice($device, 'logout');
        } else {
            $tokenService->revokeAll($request->user(), 'logout');
        }

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }
}
