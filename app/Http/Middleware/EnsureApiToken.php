<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (empty($token)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // 1) Token gere depuis l'interface (table api_tokens).
        $apiToken = ApiToken::where('token', $token)
            ->where('is_active', true)
            ->first();

        if ($apiToken) {
            // Trace de derniere utilisation, limitee a une mise a jour par minute
            // pour ne pas penaliser les heartbeats frequents (45 s).
            if ($apiToken->last_used_at === null
                || $apiToken->last_used_at->lt(now()->subMinute())) {
                $apiToken->forceFill(['last_used_at' => now()])->save();
            }

            return $next($request);
        }

        // 2) Token historique partage (application mobile), configure dans .env.
        $legacy = config('app.device_checker_api_token');

        if (!empty($legacy) && hash_equals($legacy, $token)) {
            return $next($request);
        }

        return response()->json(['error' => 'Unauthorized'], 401);
    }
}
