<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\GeminiCall;
use App\Models\Setting;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Assistant vocal terrain (relais Gemini).
 *
 * Le mobile enregistre la voix du vendeur puis envoie ici l'audio et
 * l'historique de la conversation. Le serveur transmet a Gemini et rend
 * les parts de la reponse (texte ou appels d'outils). Les outils sont
 * executes par le mobile sur sa base locale.
 *
 * Le serveur fait respecter le quota quotidien par appareil et la duree
 * d'audio maximale, et journalise chaque appel (table gemini_calls).
 */
class GeminiVoiceController extends Controller
{
    /** Nombre maximal d'echanges (tours) acceptes dans une requete. */
    private const MAX_CONTENTS = 40;

    public function __construct(private readonly GeminiService $gemini)
    {
    }

    /**
     * POST /api/gemini/voice-chat
     *
     * Corps : { device_id, contents: [...], audio_seconds?, turns_count?, items_count?, summary? }
     * Reponse : { status, parts: [...], finish_reason, usage, remaining_quota }
     */
    public function chat(Request $request)
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:100'],
            'contents' => ['required', 'array', 'min:1', 'max:' . self::MAX_CONTENTS],
            'audio_seconds' => ['nullable', 'numeric', 'min:0', 'max:600'],
            'turns_count' => ['nullable', 'integer', 'min:1', 'max:200'],
            'items_count' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'language' => ['nullable', 'string', 'in:ar,fr'],
        ]);

        $deviceId = $data['device_id'];
        $revendeur = Device::where('device_id', $deviceId)->value('revendeur');

        // 1) Quota quotidien par appareil (0 = illimite).
        $quota = (int) Setting::get('gemini_daily_quota', 0);
        $usedToday = GeminiCall::where('device_id', $deviceId)
            ->whereDate('created_at', now()->toDateString())
            ->where('status', 'success')
            ->count();

        if ($quota > 0 && $usedToday >= $quota) {
            return response()->json([
                'status' => 'error',
                'message' => "Quota quotidien atteint ({$usedToday}/{$quota}) pour cet appareil.",
                'remaining_quota' => 0,
            ], 429);
        }

        // 2) Duree audio maximale : mesuree cote serveur sur le WAV, avec
        //    repli sur la valeur declaree par le mobile.
        $maxSeconds = (int) Setting::get('gemini_max_audio_seconds', 30);
        $audioSeconds = $this->gemini->detectAudioSeconds($data['contents'])
            ?? (float) ($data['audio_seconds'] ?? 0);

        if ($maxSeconds > 0 && $audioSeconds > $maxSeconds) {
            return response()->json([
                'status' => 'error',
                'message' => "Audio trop long ({$audioSeconds}s). Maximum autorise : {$maxSeconds}s.",
                'remaining_quota' => max(0, $quota - $usedToday),
            ], 422);
        }

        $startedAt = microtime(true);

        try {
            $result = $this->gemini->chat($data['contents'], $data['language'] ?? null);

            $this->log([
                'device_id' => $deviceId,
                'revendeur' => $revendeur,
                'action' => 'voice_chat',
                'model' => $result['model'],
                'audio_seconds' => $audioSeconds,
                'turns_count' => (int) ($data['turns_count'] ?? count($data['contents'])),
                'items_count' => (int) ($data['items_count'] ?? 0),
                'input_summary' => $data['summary'] ?? null,
                'output_json' => json_encode($result['parts'], JSON_UNESCAPED_UNICODE),
                'tokens_input' => $result['usage']['input_tokens'],
                'tokens_output' => $result['usage']['output_tokens'],
                'tokens_total' => $result['usage']['total_tokens'],
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'status' => 'success',
                'error_message' => null,
            ]);

            return response()->json([
                'status' => 'success',
                'parts' => $result['parts'],
                'finish_reason' => $result['finish_reason'],
                'usage' => $result['usage'],
                'remaining_quota' => $quota > 0 ? max(0, $quota - $usedToday - 1) : null,
            ]);
        } catch (Throwable $e) {
            Log::warning('Gemini voice chat echoue', [
                'device_id' => $deviceId,
                'error' => $e->getMessage(),
            ]);

            $this->log([
                'device_id' => $deviceId,
                'revendeur' => $revendeur,
                'action' => 'voice_chat',
                'model' => Setting::get('gemini_model') ?: config('services.gemini.model'),
                'audio_seconds' => $audioSeconds,
                'turns_count' => (int) ($data['turns_count'] ?? count($data['contents'])),
                'items_count' => (int) ($data['items_count'] ?? 0),
                'input_summary' => $data['summary'] ?? null,
                'output_json' => null,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'status' => 'error',
                'error_message' => mb_substr($e->getMessage(), 0, 1000),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Assistant vocal indisponible.',
            ], 502);
        }
    }

    /**
     * Journalise l'appel sans jamais faire echouer la reponse HTTP.
     */
    private function log(array $attributes): void
    {
        try {
            GeminiCall::create($attributes);
        } catch (Throwable $e) {
            Log::error('Ecriture gemini_calls echouee : ' . $e->getMessage());
        }
    }
}
