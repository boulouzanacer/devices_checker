<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ClaudeService;
use Illuminate\Http\Request;

/**
 * Rubrique web « Claude API » : saisie de la configuration de l'API Claude
 * (cle, modele, limites) utilisee par l'assistant vocal terrain.
 *
 * La cle est stockee en base (table settings) afin d'eviter l'edition
 * manuelle du fichier .env. Elle n'est jamais affichee en clair.
 */
class ClaudeApiController extends Controller
{
    /**
     * Affiche le formulaire de configuration Claude.
     */
    public function index()
    {
        $apiKey = Setting::get('anthropic_api_key') ?: config('services.anthropic.key');

        return view('claude-api.index', [
            'hasKey' => ! empty($apiKey),
            'maskedKey' => $this->mask($apiKey),
            'model' => Setting::get('anthropic_model') ?: config('services.anthropic.model', 'claude-sonnet-5-5'),
            'maxTokens' => (int) (Setting::get('anthropic_max_tokens') ?: config('services.anthropic.max_tokens', 1024)),
            'timeout' => (int) (Setting::get('anthropic_timeout') ?: config('services.anthropic.timeout', 30)),
        ]);
    }

    /**
     * Enregistre la configuration Claude.
     * La cle n'est mise a jour que si un nouveau secret est saisi.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'api_key' => ['nullable', 'string', 'max:500'],
            'model' => ['required', 'string', 'max:100'],
            'max_tokens' => ['required', 'integer', 'min:16', 'max:8192'],
            'timeout' => ['required', 'integer', 'min:5', 'max:120'],
        ], [
            'model.required' => 'Le modele est obligatoire.',
            'max_tokens.required' => 'Le nombre maximal de tokens est obligatoire.',
            'max_tokens.min' => 'Le nombre de tokens doit etre au moins 16.',
            'timeout.required' => 'Le delai d\'attente est obligatoire.',
            'timeout.min' => 'Le delai doit etre au moins 5 secondes.',
        ]);

        if ($request->filled('api_key')) {
            Setting::set('anthropic_api_key', trim((string) $request->input('api_key')));
        }

        Setting::set('anthropic_model', $data['model']);
        Setting::set('anthropic_max_tokens', (string) $data['max_tokens']);
        Setting::set('anthropic_timeout', (string) $data['timeout']);

        return redirect()->route('claude-api.index')->with('success', 'Configuration Claude enregistrée.');
    }

    /**
     * Teste la configuration courante par un appel minimal a l'API Claude.
     */
    public function test(ClaudeService $claude)
    {
        $result = $claude->testConnection();

        if ($result['ok']) {
            return redirect()->route('claude-api.index')->with('success', $result['message']);
        }

        return redirect()->route('claude-api.index')
            ->withErrors(['anthropic' => $result['message']]);
    }

    /**
     * Renvoie (JSON) la liste des modeles disponibles pour la cle courante.
     * Utilise par le formulaire pour alimenter la liste deroulante.
     */
    public function models(ClaudeService $claude)
    {
        return response()->json($claude->listModels());
    }

    /**
     * Masque la cle pour l'affichage (ex : sk-ant-a••••••••f9c2).
     */
    private function mask(?string $key): string
    {
        if (empty($key)) {
            return '';
        }

        $length = strlen($key);
        if ($length <= 12) {
            return str_repeat('•', $length);
        }

        return substr($key, 0, 6) . str_repeat('•', 8) . substr($key, -4);
    }
}
