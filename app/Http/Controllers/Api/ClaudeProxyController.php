<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClaudeCall;
use App\Models\ClaudeSetting;
use App\Models\Device;
use App\Services\AnthropicClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Proxy serveur vers l'API Claude (Anthropic).
 *
 * L'application mobile n'embarque jamais la cle API : elle appelle ces points
 * d'entree authentifies par token (middleware api.token) et le serveur se
 * charge de contacter Anthropic. Chaque appel est journalise dans claude_calls.
 */
class ClaudeProxyController extends Controller
{
    /**
     * Extraction d'une facture a partir d'une image (base64).
     */
    public function extract(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:100'],
            'image_base64' => ['required', 'string'],
            'mime' => ['nullable', 'string', 'max:50'],
        ]);

        $setting = ClaudeSetting::current();

        if (! $setting->isReady()) {
            return $this->error('Service Claude indisponible : activez-le dans les paramètres du serveur.', 503);
        }

        if ($this->quotaExceeded($setting)) {
            return $this->error('Quota mensuel d\'appels Claude atteint.', 429);
        }

        $image = $this->cleanBase64($data['image_base64']);

        if ($image === '') {
            return $this->error('Image invalide ou vide.', 422);
        }

        $client = AnthropicClient::forSetting($setting);
        $startedAt = microtime(true);
        $result = $client->extractInvoice($image, $data['mime'] ?? 'image/jpeg');
        $latency = (int) round((microtime(true) - $startedAt) * 1000);

        $invoice = is_array($result['data']) ? $result['data'] : null;
        $itemsCount = $invoice !== null && is_array($invoice['line_items'] ?? null)
            ? count($invoice['line_items'])
            : 0;

        $call = $this->log($request, $data['device_id'], $setting, 'extract', $result, $latency, [
            'image_bytes' => (int) (strlen($image) * 3 / 4),
            'items_count' => $itemsCount,
        ]);

        if (! $result['ok']) {
            return $this->error($result['error'] ?? 'Échec de l\'extraction.', 502);
        }

        if ($invoice === null) {
            return $this->error('Réponse illisible de Claude (JSON attendu).', 502);
        }

        return response()->json([
            'status' => 'success',
            'call_id' => $call->id,
            'model' => $setting->model,
            'latency_ms' => $latency,
            'usage' => $result['usage'],
            'invoice' => $invoice,
        ]);
    }

    /**
     * Desambiguisation d'une liste de lignes par rapport a des candidats locaux.
     */
    public function match(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:100'],
            'lines' => ['required', 'array', 'max:200'],
            'lines.*.index' => ['required', 'integer'],
            'lines.*.label' => ['nullable', 'string', 'max:255'],
            'lines.*.candidates' => ['nullable', 'array', 'max:20'],
        ]);

        $setting = ClaudeSetting::current();

        if (! $setting->isReady()) {
            return $this->error('Service Claude indisponible : activez-le dans les paramètres du serveur.', 503);
        }

        if ($this->quotaExceeded($setting)) {
            return $this->error('Quota mensuel d\'appels Claude atteint.', 429);
        }

        $client = AnthropicClient::forSetting($setting);
        $startedAt = microtime(true);
        $result = $client->matchLines($data['lines']);
        $latency = (int) round((microtime(true) - $startedAt) * 1000);

        $mapping = is_array($result['data']['mapping'] ?? null) ? $result['data']['mapping'] : [];

        $this->log($request, $data['device_id'], $setting, 'match', $result, $latency, [
            'items_count' => count($mapping),
        ]);

        if (! $result['ok']) {
            return $this->error($result['error'] ?? 'Échec de la correspondance.', 502);
        }

        return response()->json([
            'status' => 'success',
            'model' => $setting->model,
            'latency_ms' => $latency,
            'usage' => $result['usage'],
            'mapping' => $mapping,
        ]);
    }

    /** Indique si le quota mensuel configure est atteint (0 = illimite). */
    private function quotaExceeded(ClaudeSetting $setting): bool
    {
        if ((int) $setting->monthly_quota <= 0) {
            return false;
        }

        $used = ClaudeCall::where('created_at', '>=', now()->startOfMonth())->count();

        return $used >= (int) $setting->monthly_quota;
    }

    /** Enregistre l'appel dans le journal (succes comme erreur). */
    private function log(
        Request $request,
        string $deviceId,
        ClaudeSetting $setting,
        string $mode,
        array $result,
        int $latency,
        array $extra = []
    ): ClaudeCall {
        $device = Device::where('device_id', $deviceId)->first();

        return ClaudeCall::record(array_merge([
            'device_id' => $deviceId,
            'device_name' => $device?->name,
            'revendeur' => $device?->revendeur,
            'model' => $setting->model,
            'mode' => $mode,
            'status' => $result['ok'] ? 'success' : 'error',
            'http_status' => $result['status'] ?: null,
            'input_tokens' => $result['usage']['input_tokens'] ?? 0,
            'output_tokens' => $result['usage']['output_tokens'] ?? 0,
            'latency_ms' => $latency,
            'error_message' => $result['ok'] ? null : $result['error'],
            'ip_address' => $request->ip(),
        ], $extra));
    }

    /** Reponse d'erreur normalisee. */
    private function error(string $message, int $status): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], $status);
    }

    /** Retire un eventuel prefixe data-URI et les espaces de la chaine base64. */
    private function cleanBase64(string $value): string
    {
        if (str_contains($value, ',')) {
            $value = substr($value, strpos($value, ',') + 1);
        }

        return preg_replace('/\s+/', '', $value) ?? '';
    }
}
