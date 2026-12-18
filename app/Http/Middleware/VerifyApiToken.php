<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiToken
{
    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        $bearer = (string) $request->bearerToken();
        if ($bearer === '') {
            return response()->json(['ok' => false, 'message' => 'API token required.'], 401);
        }
        $hash = hash('sha256', $bearer);
        $token = ApiToken::with('user')->where('token_hash', $hash)->first();
        if (! $token || ! $token->isUsable()) {
            return response()->json(['ok' => false, 'message' => 'Invalid, expired or revoked API token.'], 401);
        }
        // Every protected route must declare the ability it needs; empty abilities never mean "all".
        if ($ability === null || $ability === '' || ! $token->hasAbility($ability)) {
            return response()->json(['ok' => false, 'message' => 'Token lacks the required ability.'], 403);
        }
        $token->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
