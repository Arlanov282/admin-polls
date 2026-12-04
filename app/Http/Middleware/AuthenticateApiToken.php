<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// AuthenticatesRequests — чтобы Laravel ставил этот middleware раньше throttle (сначала 401, потом 429)
class AuthenticateApiToken implements AuthenticatesRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        $token = $plain
            ? ApiToken::where('token_hash', ApiToken::hash($plain))->whereNull('revoked_at')->first()
            : null;

        if (! $token) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        ApiToken::whereKey($token->id)->update(['last_used_at' => now()]);
        $request->attributes->set('api_token_id', $token->id);

        return $next($request);
    }
}
