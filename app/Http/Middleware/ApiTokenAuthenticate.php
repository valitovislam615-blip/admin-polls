<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();

        if (!$plainToken) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $hash = hash('sha256', $plainToken);
        $token = ApiToken::where('token_hash', $hash)
            ->whereNull('revoked_at')
            ->first();

        if (!$token) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $rateKey = 'api_token:' . $token->id;
        if (RateLimiter::tooManyAttempts($rateKey, 60)) {
            return response()->json(['message' => 'Too Many Requests'], 429);
        }
        RateLimiter::hit($rateKey, 60);

        $token->forceFill(['last_used_at' => now()])->saveQuietly();
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
