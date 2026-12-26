@extends('layouts.app')

@section('title', 'API Claude - Device Checker')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-green-700">API Claude</h1>
            <p class="text-sm text-gray-500 mt-1">Extraction des factures et bons d'achat par vision (Anthropic).</p>
        </div>
        <a href="{{ route('claude.calls') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">
            <i class="fa-solid fa-microchip mr-1"></i> Voir les appels
        </a>
    </div>

    @unless(auth()->user()->isAdmin())
        <div class="bg-white rounded-xl border border-gray-200 p-6 max-w-3xl text-sm text-gray-500">
            La configuration de l'API Claude est réservée aux administrateurs.
        </div>
    @else
        {{-- Etat du service --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
                <div class="text-xs text-gray-500 mb-1">Service</div>
                @if($setting->is_enabled)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-600">
                        <i class="fa-solid fa-circle-check mr-1"></i> Activé
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-500">
                        <i class="fa-solid fa-circle-pause mr-1"></i> Désactivé
                    </span>
                @endif
            </div>
            <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
                <div class="text-xs text-gray-500 mb-1">Clé API</div>
                @if($setting->hasStoredKey())
                    <span class="text-sm font-semibold text-gray-800">Enregistrée</span>
                @elseif($hasEnvKey)
                    <span class="text-sm font-semibold text-gray-800">Depuis .env</span>
                @else
                    <span class="text-sm font-semibold text-red-600">Manquante</span>
                @endif
            </div>
            <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
                <div class="text-xs text-gray-500 mb-1">Appels ce mois</div>
                <div class="text-xl font-bold text-gray-800">{{ number_format($callsThisMonth, 0, ',', ' ') }}</div>
            </div>
            <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
                <div class="text-xs text-gray-500 mb-1">Tokens ce mois</div>
                <div class="text-xl font-bold text-gray-800">{{ number_format($tokensThisMonth, 0, ',', ' ') }}</div>
            </div>
        </div>

        @if($setting->last_tested_at)
            <div class="mb-6 text-sm rounded-lg px-4 py-3 border {{ $setting->last_test_status === 'success' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700' }}">
                Dernier test : {{ $setting->last_tested_at->format('Y-m-d H:i') }} —
                {{ $setting->last_test_message }}
            </div>
        @endif

        {{-- Formulaire de configuration --}}
        <form method="POST" action="{{ route('claude.settings.update') }}" class="bg-white rounded-xl border border-gray-200 max-w-3xl">
            @csrf

            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-700">Configuration</h2>
                <label class="toggle-switch">
                    <input type="checkbox" name="is_enabled" value="1" {{ $setting->is_enabled ? 'checked' : '' }}>
                    <span class="toggle-slider"></span>
                </label>
            </div>

            <div class="px-6 py-5 space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Clé API Anthropic</label>
                    <div class="flex items-center gap-2">
                        <input type="password" name="api_key" autocomplete="new-password"
                               placeholder="{{ $setting->hasStoredKey() ? '•••••••••••• (laisser vide pour conserver)' : 'sk-ant-...' }}"
                               class="flex-1 min-w-0 border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <button type="submit" formaction="{{ route('claude.settings.test') }}"
                                class="shrink-0 whitespace-nowrap border border-indigo-200 text-indigo-600 hover:bg-indigo-50 font-semibold px-4 py-2.5 rounded-lg transition text-sm">
                            <i class="fa-solid fa-plug-circle-check mr-1"></i> Tester la connexion
                        </button>
                    </div>
                    @if($setting->hasStoredKey() && $setting->maskedApiKey())
                        <p class="text-xs text-gray-500 mt-1 font-mono">Clé enregistrée : {{ $setting->maskedApiKey() }}</p>
                    @endif
                    <p class="text-xs text-gray-400 mt-1">
                        Stockée chiffrée côté serveur. Elle n'est jamais transmise à l'application mobile.
                    </p>
                    @if($setting->hasStoredKey())
                        <label class="inline-flex items-center gap-2 mt-2 text-xs text-red-600">
                            <input type="checkbox" name="clear_api_key" value="1" class="rounded border-gray-300">
                            Supprimer la clé enregistrée
                        </label>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Modèle</label>
                        <select name="model" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @foreach($models as $value => $label)
                                <option value="{{ $value }}" {{ $setting->model === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quota mensuel (0 = illimité)</label>
                        <input type="number" name="monthly_quota" min="0" value="{{ $setting->monthly_quota }}"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tokens max</label>
                        <input type="number" name="max_tokens" min="256" max="64000" value="{{ $setting->max_tokens }}"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Température (0 à 1)</label>
                        <input type="number" name="temperature" step="0.1" min="0" max="1" value="{{ $setting->temperature }}"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Consigne système (prompt d'extraction)</label>
                    <textarea name="system_prompt" rows="10"
                              class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-xs font-mono leading-relaxed focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ $setting->system_prompt ?: \App\Models\ClaudeSetting::defaultSystemPrompt() }}</textarea>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-2.5 rounded-lg transition text-sm">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Enregistrer
                </button>
            </div>
        </form>
    @endunless
@endsection
