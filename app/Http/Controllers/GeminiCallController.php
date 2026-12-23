<?php

namespace App\Http\Controllers;

use App\Models\GeminiCall;
use Illuminate\Http\Request;

/**
 * Rubrique web « Appels Gemini ».
 *
 * Identifie, pour chaque numero de serie, le nombre d'appels effectues a
 * l'API Gemini (assistant vocal terrain), la duree d'audio consommee, ainsi
 * que le detail des derniers appels.
 */
class GeminiCallController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        // --- Detail des appels (filtrable) ---
        $callsQuery = GeminiCall::query();

        if ($search !== '') {
            // Recherche par numero de serie ou revendeur.
            $callsQuery->where(function ($q) use ($search) {
                $q->where('device_id', 'like', "%{$search}%")
                    ->orWhere('revendeur', 'like', "%{$search}%");
            });
        }

        if (in_array($status, ['success', 'error'], true)) {
            $callsQuery->where('status', $status);
        }

        $calls = $callsQuery
            ->orderByDesc('created_at')
            ->paginate(25, ['*'], 'calls_page')
            ->withQueryString();

        // --- Agregat par numero de serie ---
        $perDeviceQuery = GeminiCall::query()
            ->selectRaw('device_id')
            ->selectRaw('MAX(revendeur) as revendeur')
            ->selectRaw('COUNT(*) as calls_count')
            ->selectRaw('SUM(audio_seconds) as audio_total')
            ->selectRaw('SUM(tokens_total) as tokens_total')
            ->selectRaw('MAX(created_at) as last_call_at')
            ->groupBy('device_id')
            ->orderByDesc('calls_count');

        if ($search !== '') {
            $perDeviceQuery->where(function ($q) use ($search) {
                $q->where('device_id', 'like', "%{$search}%")
                    ->orWhere('revendeur', 'like', "%{$search}%");
            });
        }

        $perDevice = $perDeviceQuery
            ->paginate(15, ['*'], 'devices_page')
            ->withQueryString();

        // --- Chiffres cles ---
        $totals = [
            'calls' => GeminiCall::count(),
            'devices' => GeminiCall::query()->distinct()->count('device_id'),
            'audio' => round((float) GeminiCall::sum('audio_seconds'), 1),
            'errors' => GeminiCall::where('status', 'error')->count(),
            'today' => GeminiCall::whereDate('created_at', now()->toDateString())->count(),
        ];

        return view('gemini-calls.index', compact('calls', 'perDevice', 'totals', 'search', 'status'));
    }
}
