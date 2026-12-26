<?php

namespace App\Http\Controllers;

use App\Models\ClaudeCall;
use Illuminate\Http\Request;

class ClaudeCallController extends Controller
{
    /**
     * Journal des appels a l'API Claude (par numero de serie).
     */
    public function index(Request $request)
    {
        $query = ClaudeCall::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('device_id', 'like', "%{$search}%")
                    ->orWhere('device_name', 'like', "%{$search}%")
                    ->orWhere('revendeur', 'like', "%{$search}%");
            });
        }

        if ($model = $request->input('model')) {
            $query->where('model', $model);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($mode = $request->input('mode')) {
            $query->where('mode', $mode);
        }

        if ($from = $request->input('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->input('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $calls = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        // Indicateurs du jour.
        $today = ClaudeCall::whereDate('created_at', now()->toDateString());
        $callsToday = (clone $today)->count();
        $errorsToday = (clone $today)->where('status', '!=', 'success')->count();
        $tokensToday = (int) (clone $today)
            ->selectRaw('COALESCE(SUM(input_tokens + output_tokens), 0) as total')
            ->value('total');
        $avgLatency = (int) round((float) (clone $today)->avg('latency_ms'));

        $errorRate = $callsToday > 0 ? round($errorsToday / $callsToday * 100, 1) : 0.0;

        $models = ClaudeCall::query()
            ->whereNotNull('model')
            ->distinct()
            ->orderBy('model')
            ->pluck('model');

        return view('claude.calls', [
            'calls' => $calls,
            'models' => $models,
            'modes' => ClaudeCall::MODES,
            'total' => ClaudeCall::count(),
            'callsToday' => $callsToday,
            'errorRate' => $errorRate,
            'tokensToday' => $tokensToday,
            'avgLatency' => $avgLatency,
        ]);
    }
}
