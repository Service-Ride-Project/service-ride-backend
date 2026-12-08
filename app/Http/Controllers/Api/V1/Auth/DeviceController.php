<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\Auth\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function __construct(private readonly TokenService $tokenService) {}

    /**
     * List every device that has been used to sign in to the account.
     */
    public function index(Request $request): JsonResponse
    {
        $devices = $request->user()
            ->devices()
            ->orderByDesc('last_used_at')
            ->get()
            ->map(fn (Device $device): array => [
                'id' => $device->id,
                'device_identifier' => $device->device_identifier,
                'device_name' => $device->device_name,
                'platform' => $device->platform,
                'ip_address' => $device->ip_address,
                'user_agent' => $device->user_agent,
                'last_used_at' => $device->last_used_at?->toIso8601String(),
                'revoked_at' => $device->revoked_at?->toIso8601String(),
                'created_at' => $device->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'data' => [
                'devices' => $devices,
            ],
        ]);
    }

    /**
     * Revoke a device and all refresh tokens issued to it.
     */
    public function destroy(Request $request, Device $device): JsonResponse
    {
        abort_unless($device->user_id === $request->user()->id, 404);

        $this->tokenService->revokeDevice($device, 'user_revoked');

        return response()->json([
            'message' => 'Perangkat berhasil dikeluarkan.',
        ]);
    }
}
