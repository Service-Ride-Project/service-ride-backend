<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    /**
     * Languages the API can answer in. Anything else falls back to Indonesian.
     */
    private const SUPPORTED = ['id', 'en', 'zh'];

    /**
     * Use the language from the Accept-Language header for validation and API messages.
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($request->getPreferredLanguage(self::SUPPORTED) ?? 'id');

        return $next($request);
    }
}
