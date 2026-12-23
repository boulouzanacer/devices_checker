<?php

namespace App\Http\Controllers;

use App\Models\GeminiCall;
use App\Models\Setting;
use App\Services\GeminiService;
use Illuminate\Http\Request;

/**
 * Rubrique web « Gemini API » : configuration de l'assistant vocal terrain
 * (cle, modele, quota quotidien par appareil, duree audio maximale).
 *
 * La cle est stockee en base (table settings) et n'est jamais exposee au
 * mobile : celui-ci passe par le relais serveur, ce qui permet de compter
 * les appels et de faire respecter le quota.
 */
class GeminiApiController extends Controller
{
    /**
     * Affiche le formulaire de configuration Gemini et l'usage du jour.
     */
    public function index()
    {
        $apiKey = Setting::get('gemini_api_key') ?: config('services.gemini.key');

        return view('gemini-api.index', [
            'hasKey' => ! empty($apiKey),
            'maskedKey' => $this->mask($apiKey),
            'model' => Setting::get('gemini_model') ?: config('services.gemini.model', 'gemini-2.5-flash'),
            'maxOutputTokens' => (int) (Setting::get('gemini_max_output_tokens') ?: config('services.gemini.max_output_tokens', 2048)),
            'timeout' => (int) (Setting::get('gemini_timeout') ?: config('services.gemini.timeout', 60)),
            'dailyQuota' => (int) Setting::get('gemini_daily_quota', 0),
            'maxAudioSeconds' => (int) (Setting::get('gemini_max_audio_seconds') ?: config('services.gemini.max_audio_seconds', 30)),
            'recentCalls' => GeminiCall::orderByDesc('id')->limit(20)->get(),
            'usedToday' => GeminiCall::whereDate('created_at', now()->toDateString())->count(),
        ]);
    }

    /**
     * Enregistre la configuration Gemini.
     * La cle n'est mise a jour que si un nouveau secret est saisi.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'api_key' => ['nullable', 'string', 'max:500'],
            'model' => ['required', 'string', 'max:100'],
            'max_output_tokens' => ['required', 'integer', 'min:16', 'max:65536'],
            'timeout' => ['required', 'integer', 'min:5', 'max:300'],
            'daily_quota' => ['required', 'integer', 'min:0', 'max:100000'],
            'max_audio_seconds' => ['required', 'integer', 'min:0', 'max:600'],
        ], [
            'model.required' => 'Le modele est obligatoire.',
            'max_output_tokens.required' => 'Le nombre maximal de tokens est obligatoire.',
            'timeout.required' => 'Le delai d\'attente est obligatoire.',
            'daily_quota.required' => 'Le quota quotidien est obligatoire (0 = illimite).',
            'max_audio_seconds.required' => 'La duree audio maximale est obligatoire (0 = illimite).',
        ]);

        if ($request->filled('api_key')) {
            Setting::set('gemini_api_key', trim((string) $request->input('api_key')));
        }

        Setting::set('gemini_model', $data['model']);
        Setting::set('gemini_max_output_tokens', (string) $data['max_output_tokens']);
        Setting::set('gemini_timeout', (string) $data['timeout']);
        Setting::set('gemini_daily_quota', (string) $data['daily_quota']);
        Setting::set('gemini_max_audio_seconds', (string) $data['max_audio_seconds']);

        return redirect()->route('gemini-api.index')->with('success', 'Configuration Gemini enregistrée.');
    }

    /**
     * Teste la configuration courante par un appel minimal a l'API Gemini.
     */
    public function test(GeminiService $gemini)
    {
        $result = $gemini->testConnection();

        if ($result['ok']) {
            return redirect()->route('gemini-api.index')->with('success', $result['message']);
        }

        return redirect()->route('gemini-api.index')
            ->withErrors(['gemini' => $result['message']]);
    }

    /**
     * Renvoie (JSON) la liste des modeles disponibles pour la cle courante.
     */
    public function models(GeminiService $gemini)
    {
        return response()->json($gemini->listModels());
    }

    /**
     * Masque la cle pour l'affichage (ex : AIzaSy••••••••f9c2).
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
