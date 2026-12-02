<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Autentikasi REST API lewat header "Authorization: Bearer <token>" atau "X-API-Key". Token hanya disimpan dalam bentuk hash. */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken() ?: $request->header('X-API-Key');
        $token = $plain ? ApiToken::with('user')->where('token_hash', ApiToken::hash($plain))->first() : null;

        if (! $token || ! $token->isUsable() || ! $token->user?->is_active) {
            return response()->json(['message' => 'Token API tidak valid, kedaluwarsa, atau dicabut.'], 401);
        }
        $token->forceFill(['last_used_at' => now()])->saveQuietly();
        $request->setUserResolver(fn () => $token->user);

        return $next($request);
    }
}
