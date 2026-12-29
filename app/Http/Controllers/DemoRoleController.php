<?php

namespace App\Http\Controllers;

use App\Http\Requests\Demo\UpdateDemoRoleRequest;
use Illuminate\Http\JsonResponse;

class DemoRoleController extends Controller
{
    /**
     * Change the role of the demo account (development only).
     */
    public function update(UpdateDemoRoleRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['role' => $request->validated('role')])->save();

        return response()->json([
            'message' => __('demo.role_changed'),
            'user' => $user->fresh(),
        ]);
    }
}
