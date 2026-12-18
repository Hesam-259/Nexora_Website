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
        $token = ApiToken::where('token_hash', $hash)->first();
        if (! $token || ($token->expires_at && $token->expires_at->isPast())) {
            return response()->json(['ok' => false, 'message' => 'Invalid or expired API token.'], 401);
        }
        if ($ability && is_array($token->abilities) && count($token->abilities) > 0 && ! in_array($ability, $token->abilities, true) && ! in_array('*', $token->abilities, true)) {
            return response()->json(['ok' => false, 'message' => 'Token lacks the required ability.'], 403);
        }
        $token->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
