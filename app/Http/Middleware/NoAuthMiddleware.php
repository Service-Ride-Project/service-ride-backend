<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits requests to unauthenticated auth endpoints (login, register, forgot-password) per IP address.
 */
class NoAuthMiddleware
{
    /**
     * Maximum number of attempts allowed per IP address.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * Seconds until an IP address's attempt counter decays.
     */
    private const DECAY_SECONDS = 60;

    /**
     * Reject the request with 429 when the IP has exceeded the attempt limit, otherwise count it and continue.
     *
     * @param  Request  $request  The incoming HTTP request
     * @param  Closure  $next  The next middleware or handler in the pipeline
     * @return Response The 429 JSON response when throttled, or the downstream response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = 'no-auth:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return response()->json([
                'message' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        return $next($request);
    }
}
