<?php

namespace App\Http\Controllers;

use App\Models\ClaudeCall;
use App\Models\ClaudeSetting;
use App\Services\AnthropicClient;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClaudeSettingController extends Controller
{
    /** Modeles proposes dans la liste deroulante. */
    public const MODELS = [
        'claude-sonnet-4-5' => 'Claude Sonnet 4.5 (équilibré)',
        'claude-opus-4-1' => 'Claude Opus 4.1 (puissant)',
        'claude-haiku-4-5' => 'Claude Haiku 4.5 (rapide)',
    ];

    /**
     * Formulaire de configuration de l'API Claude.
     */
    public function edit()
    {
        $setting = ClaudeSetting::current();

        $monthStart = now()->startOfMonth();
        $callsThisMonth = ClaudeCall::where('created_at', '>=', $monthStart)->count();
        $tokensThisMonth = (int) ClaudeCall::where('created_at', '>=', $monthStart)
            ->selectRaw('COALESCE(SUM(input_tokens + output_tokens), 0) as total')
            ->value('total');

        return view('settings.claude', [
            'setting' => $setting,
            'models' => self::MODELS,
            'callsThisMonth' => $callsThisMonth,
            'tokensThisMonth' => $tokensThisMonth,
            'hasEnvKey' => ! empty(config('services.anthropic.key')),
        ]);
    }

    /**
     * Enregistre la configuration.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'model' => ['required', 'string', Rule::in(array_keys(self::MODELS))],
            'max_tokens' => ['required', 'integer', 'min:256', 'max:64000'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:1'],
            'monthly_quota' => ['nullable', 'integer', 'min:0'],
            'system_prompt' => ['nullable', 'string', 'max:20000'],
            'api_key' => ['nullable', 'string', 'max:500'],
        ]);

        $setting = ClaudeSetting::current();

        $setting->is_enabled = $request->boolean('is_enabled');
        $setting->model = $data['model'];
        $setting->max_tokens = (int) $data['max_tokens'];
        $setting->temperature = (float) $data['temperature'];
        $setting->monthly_quota = (int) ($data['monthly_quota'] ?? 0);
        $setting->system_prompt = $data['system_prompt'] ?? ClaudeSetting::defaultSystemPrompt();

        // La cle n'est ecrasee que si une nouvelle valeur est saisie.
        if (! empty($data['api_key'])) {
            $setting->api_key = $data['api_key'];
        }

        // Suppression explicite de la cle enregistree.
        if ($request->boolean('clear_api_key')) {
            $setting->attributes['api_key'] = null;
        }

        $setting->save();

        return redirect()
            ->route('claude.settings')
            ->with('success', 'Configuration Claude enregistrée.');
    }

    /**
     * Test de connexion a l'API Claude.
     *
     * La cle saisie dans le formulaire est utilisee si elle est presente :
     * on peut donc tester une cle avant de l'enregistrer.
     */
    public function test(Request $request)
    {
        $setting = ClaudeSetting::current();

        $typedKey = trim((string) $request->input('api_key', ''));

        $client = $typedKey !== ''
            ? new AnthropicClient(
                $typedKey,
                $setting->model ?: (string) config('services.anthropic.model'),
                (int) ($setting->max_tokens ?: config('services.anthropic.max_tokens')),
                (float) $setting->temperature,
                $setting->system_prompt,
                (int) config('services.anthropic.timeout', 60),
            )
            : AnthropicClient::forSetting($setting);

        $startedAt = microtime(true);
        $result = $client->ping();
        $latency = (int) round((microtime(true) - $startedAt) * 1000);

        $setting->forceFill([
            'last_tested_at' => now(),
            'last_test_status' => $result['ok'] ? 'success' : 'error',
            'last_test_message' => $result['ok']
                ? 'Connexion réussie (' . $latency . ' ms).'
                : ($result['error'] ?? 'Échec du test.'),
        ])->save();

        ClaudeCall::record([
            'device_id' => null,
            'device_name' => $setting->model,
            'model' => $setting->model,
            'mode' => 'test',
            'status' => $result['ok'] ? 'success' : 'error',
            'http_status' => $result['status'] ?: null,
            'input_tokens' => $result['usage']['input_tokens'] ?? 0,
            'output_tokens' => $result['usage']['output_tokens'] ?? 0,
            'latency_ms' => $latency,
            'error_message' => $result['ok'] ? null : $result['error'],
        ]);

        if ($result['ok']) {
            return back()->with('success', 'Connexion à Claude réussie (' . $latency . ' ms).');
        }

        return back()->withErrors([
            'claude_test' => $result['error'] ?? 'Échec du test de connexion.',
        ]);
    }
}
