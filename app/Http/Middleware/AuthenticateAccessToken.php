<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Auth\AccessTokenService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAccessToken
{
    public function __construct(private readonly AccessTokenService $accessTokens) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            throw new AuthenticationException('Token akses tidak ditemukan.');
        }

        $claims = $this->accessTokens->parse($token);

        if (! $claims) {
            throw new AuthenticationException('Token akses tidak valid atau sudah kedaluwarsa.');
        }

        $user = User::query()->find($claims['sub']);

        if (! $user) {
            throw new AuthenticationException('Akun tidak ditemukan.');
        }

        if (! $user->status->isActive()) {
            throw new AuthenticationException('Akun Anda sedang tidak aktif.');
        }

        $request->setUserResolver(fn (): User => $user);
        Auth::setUser($user);
        $request->attributes->set('access_token_payload', $claims);

        return $next($request);
    }
}
