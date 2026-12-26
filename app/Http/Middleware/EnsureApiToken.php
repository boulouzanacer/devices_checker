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
        // Toutes les routes de ce groupe sont une API : on force l'attente de
        // JSON pour qu'une erreur de validation reponde en JSON (422) au lieu
        // de rediriger vers la page web (302), ce qui casserait les clients.
        $request->headers->set('Accept', 'application/json');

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
