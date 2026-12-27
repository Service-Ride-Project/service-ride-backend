<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Restricts a route to specific account kinds.
 *
 * Usage: ->middleware('account:business') for routes whose rows must be owned
 * by a business member of any staff role, ->middleware('account:user') for shopping flows that
 * business and staff accounts must not use.
 */
class EnsureAccountRole
{
    /**
     * Continue only when the caller's account role token is listed.
     *
     * @param Request $request Authenticated request.
     * @param Closure(Request): (SymfonyResponse) $next Downstream handler.
     * @param array<int, string> $roles Allowed role tokens: user, super_admin,
     *        or business (any business.* role). An empty list rejects everyone.
     * @return SymfonyResponse The next handler's response, or 403 with the
     *         message naming the account kind the route needs.
     */
    public function handle(Request $request, Closure $next, string ...$roles): SymfonyResponse
    {
        $current = $request->user()->role;

        if (in_array($current->wire(), $roles, true)) {
            return $next($request);
        }

        $requiresBusiness = in_array('business', $roles, true);

        if ($requiresBusiness && $current->isBusinessAccount()) {
            return $next($request);
        }

        return response()->json([
            'message' => $requiresBusiness
                ? __('business.access.requires_business_account')
                : __('business.access.requires_user_account'),
        ], Response::HTTP_FORBIDDEN);
    }
}
