<?php

namespace App\Http\Middleware;

use App\Enums\UserStatusEnum;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Blocks authenticated features for accounts that are blocked or whose
 * email address is not verified yet.
 *
 * Apply to every feature route behind auth:api. Logout and the email
 * verification endpoints stay outside it so a pending account can still
 * complete verification.
 */
class EnsureAccountVerified
{
    /**
     * Continue only for a verified, non-blocked account.
     *
     * @param Request $request Authenticated request (auth:api already applied).
     * @param Closure(Request): (SymfonyResponse) $next Downstream handler.
     * @return SymfonyResponse The next handler's response, or 403 when the
     *         account is blocked (checked first) or its email is unverified.
     */
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $user = $request->user();

        if ((int) $user->status === UserStatusEnum::Blocked->value) {
            return response()->json([
                'message' => __('auth.access.blocked'),
            ], Response::HTTP_FORBIDDEN);
        }

        if ($user->email_verified_at === null) {
            return response()->json([
                'message' => __('auth.access.unverified'),
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
