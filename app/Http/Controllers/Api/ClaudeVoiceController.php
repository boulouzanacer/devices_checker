<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClaudeCall;
use App\Models\Device;
use App\Services\ClaudeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Assistant vocal terrain (cote serveur).
 *
 * L'application mobile transcrit la voix sur l'appareil, puis envoie le
 * texte ici. Claude le structure en lignes de commande. Chaque appel est
 * journalise (table claude_calls) avec le numero de serie de l'appareil,
 * ce qui alimente la rubrique web « Appels Claude ».
 */
class ClaudeVoiceController extends Controller
{
    public function __construct(private readonly ClaudeService $claude)
    {
    }

    /**
     * POST /api/claude/interpret
     *
     * Corps : { device_id, text, locale? }
     * Reponse : { status, client_name, lines: [{product_query, quantity, unit}], notes }
     */
    public function interpret(Request $request)
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:100'],
            'text' => ['required', 'string', 'max:1000'],
            'locale' => ['nullable', 'string', 'max:5'],
        ]);

        $deviceId = $data['device_id'];
        $locale = $data['locale'] ?? 'fr';
        $revendeur = Device::where('device_id', $deviceId)->value('revendeur');

        $startedAt = microtime(true);

        try {
            $result = $this->claude->interpretOrder($data['text'], $locale);

            $this->log([
                'device_id' => $deviceId,
                'revendeur' => $revendeur,
                'action' => 'voice_order',
                'model' => $result['model'],
                'input_text' => $data['text'],
                'output_json' => json_encode([
                    'client_name' => $result['client_name'],
                    'lines' => $result['lines'],
                    'notes' => $result['notes'],
                ], JSON_UNESCAPED_UNICODE),
                'items_count' => count($result['lines']),
                'tokens_input' => $result['usage']['input_tokens'],
                'tokens_output' => $result['usage']['output_tokens'],
                'tokens_total' => $result['usage']['total_tokens'],
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'status' => 'success',
                'error_message' => null,
            ]);

            return response()->json([
                'status' => 'success',
                'client_name' => $result['client_name'],
                'lines' => $result['lines'],
                'notes' => $result['notes'],
            ]);
        } catch (Throwable $e) {
            Log::warning('Claude voice interpret echoue', [
                'device_id' => $deviceId,
                'error' => $e->getMessage(),
            ]);

            $this->log([
                'device_id' => $deviceId,
                'revendeur' => $revendeur,
                'action' => 'voice_order',
                'model' => config('services.anthropic.model'),
                'input_text' => $data['text'],
                'output_json' => null,
                'items_count' => 0,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'status' => 'error',
                'error_message' => mb_substr($e->getMessage(), 0, 1000),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Interpretation impossible.',
            ], 502);
        }
    }

    /**
     * Journalise l'appel sans jamais faire echouer la reponse HTTP.
     */
    private function log(array $attributes): void
    {
        try {
            ClaudeCall::create($attributes);
        } catch (Throwable $e) {
            Log::error('Ecriture claude_calls echouee : ' . $e->getMessage());
        }
    }
}
