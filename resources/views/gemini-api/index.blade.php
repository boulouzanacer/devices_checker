@extends('layouts.app')

@section('title', 'Gemini API - Device Checker')

@section('content')
    <!-- Page header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-green-700">Gemini API</h1>
            <p class="text-sm text-gray-500 mt-1">
                Configuration de l'API Gemini (Google) utilisée par l'assistant vocal terrain.
            </p>
        </div>
        <form method="POST" action="{{ route('gemini-api.test') }}">
            @csrf
            <button type="submit" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm font-semibold px-5 py-2.5 rounded-lg flex items-center gap-2 transition">
                <i class="fa-solid fa-plug-circle-check"></i> Tester la connexion
            </button>
        </form>
    </div>

    {{-- Statut --}}
    <div class="bg-white rounded-xl border border-gray-200 p-6 mb-6 max-w-3xl">
        <div class="flex items-center gap-3">
            @if($hasKey)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-600">
                    <i class="fa-solid fa-circle-check"></i> Clé configurée
                </span>
                <code class="text-xs text-gray-600 bg-gray-50 border border-gray-200 rounded px-2 py-1">{{ $maskedKey }}</code>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-600">
                    <i class="fa-solid fa-circle-xmark"></i> Aucune clé configurée
                </span>
            @endif
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-600">
                <i class="fa-solid fa-gauge-high"></i> {{ $usedToday }} appel(s) aujourd'hui
            </span>
        </div>
        <p class="text-sm text-gray-500 mt-3">
            La clé est stockée côté serveur (base de données) et n'est jamais exposée à l'application mobile.
            Elle prend le pas sur la valeur éventuelle du fichier <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">.env</code>.
        </p>
    </div>

    {{-- Formulaire --}}
    <div class="bg-white rounded-xl border border-gray-200 max-w-3xl">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="text-sm font-semibold text-gray-700">
                <i class="fa-solid fa-wand-magic-sparkles mr-1 text-indigo-500"></i> Configuration
            </h2>
        </div>
        <form method="POST" action="{{ route('gemini-api.update') }}">
            @csrf
            <div class="px-6 py-5 space-y-5">

                {{-- Clé API --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Clé API Gemini</label>
                    <div class="relative">
                        <input type="password" name="api_key" id="api_key" autocomplete="off"
                               placeholder="{{ $hasKey ? 'Laisser vide pour conserver la clé actuelle' : 'AIza...' }}"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 pr-11 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <button type="button" onclick="toggleKey()"
                                class="absolute right-2 top-1/2 -translate-y-1/2 p-2 text-gray-400 hover:text-gray-600">
                            <i class="fa-regular fa-eye" id="api_key_icon"></i>
                        </button>
                    </div>
                    <p class="text-xs text-gray-400 mt-1.5">
                        Créez une clé sur
                        <a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-indigo-600 hover:underline">aistudio.google.com</a>.
                        Laissez vide pour ne pas modifier la clé existante.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    {{-- Modèle --}}
                    <div class="sm:col-span-1">
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Modèle</label>
                        <input type="text" name="model" id="model" list="gemini_models" value="{{ old('model', $model) }}" required maxlength="100"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <datalist id="gemini_models"></datalist>
                        <button type="button" onclick="loadModels()" class="mt-1.5 text-xs text-indigo-600 hover:underline">
                            <i class="fa-solid fa-rotate"></i> Charger les modèles disponibles
                        </button>
                        <p id="models_hint" class="text-xs text-gray-400 mt-1"></p>
                    </div>

                    {{-- Max tokens --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Max tokens</label>
                        <input type="number" name="max_output_tokens" value="{{ old('max_output_tokens', $maxOutputTokens) }}" required min="16" max="65536"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    {{-- Timeout --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Délai (s)</label>
                        <input type="number" name="timeout" value="{{ old('timeout', $timeout) }}" required min="5" max="300"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    {{-- Quota quotidien --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Quota / appareil / jour</label>
                        <input type="number" name="daily_quota" value="{{ old('daily_quota', $dailyQuota) }}" required min="0" max="100000"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <p class="text-xs text-gray-400 mt-1.5">0 = illimité</p>
                    </div>

                    {{-- Durée audio max --}}
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Durée audio max (s)</label>
                        <input type="number" name="max_audio_seconds" value="{{ old('max_audio_seconds', $maxAudioSeconds) }}" required min="0" max="600"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <p class="text-xs text-gray-400 mt-1.5">Mesurée côté serveur sur l'enregistrement. 0 = illimité</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-2.5 rounded-lg transition text-sm">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Enregistrer
                </button>
            </div>
        </form>
    </div>

    {{-- Usage récent --}}
    <div class="bg-white rounded-xl border border-gray-200 max-w-5xl mt-6 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="text-sm font-semibold text-gray-700">
                <i class="fa-solid fa-clock-rotate-left mr-1 text-indigo-500"></i> Derniers appels
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Date</th>
                        <th class="px-4 py-2.5 text-left">N° série</th>
                        <th class="px-4 py-2.5 text-left">Revendeur</th>
                        <th class="px-4 py-2.5 text-left">Modèle</th>
                        <th class="px-4 py-2.5 text-right">Audio (s)</th>
                        <th class="px-4 py-2.5 text-right">Tours</th>
                        <th class="px-4 py-2.5 text-right">Tokens</th>
                        <th class="px-4 py-2.5 text-left">État</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($recentCalls as $call)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2.5 text-gray-600 whitespace-nowrap">{{ $call->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-gray-700">{{ $call->device_id }}</td>
                            <td class="px-4 py-2.5 text-gray-600">{{ $call->revendeur ?: '—' }}</td>
                            <td class="px-4 py-2.5 text-gray-600 text-xs">{{ $call->model ?: '—' }}</td>
                            <td class="px-4 py-2.5 text-right text-gray-600">{{ number_format((float) $call->audio_seconds, 1) }}</td>
                            <td class="px-4 py-2.5 text-right text-gray-600">{{ $call->turns_count }}</td>
                            <td class="px-4 py-2.5 text-right text-gray-600">{{ $call->tokens_total }}</td>
                            <td class="px-4 py-2.5">
                                @if($call->isError())
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs bg-red-50 text-red-600">
                                        <i class="fa-solid fa-circle-xmark"></i> Erreur
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs bg-green-50 text-green-600">
                                        <i class="fa-solid fa-circle-check"></i> OK
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-6 text-center text-gray-400">Aucun appel enregistré.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Info --}}
    <div class="bg-blue-50 border border-blue-100 rounded-xl p-5 max-w-3xl mt-6 text-sm text-blue-800">
        <p class="font-semibold mb-1"><i class="fa-solid fa-circle-info mr-1"></i> À propos</p>
        <ul class="list-disc list-inside space-y-1 text-blue-700">
            <li>Le vendeur parle : l'audio est envoyé à Gemini qui comprend la demande et appelle les outils.</li>
            <li>Les outils (recherche client/produit, ajout au panier) sont exécutés sur l'appareil, sur sa base locale.</li>
            <li>Le serveur applique le quota quotidien par appareil et la durée audio maximale.</li>
            <li>Chaque appel est journalisé ci-dessus et rattaché au numéro de série de l'appareil.</li>
        </ul>
    </div>

    <script>
        function toggleKey() {
            var input = document.getElementById('api_key');
            var icon = document.getElementById('api_key_icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fa-regular fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fa-regular fa-eye';
            }
        }

        function loadModels() {
            var hint = document.getElementById('models_hint');
            hint.textContent = 'Chargement...';
            fetch('{{ route('gemini-api.models') }}', { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    var datalist = document.getElementById('gemini_models');
                    datalist.innerHTML = '';
                    (data.models || []).forEach(function (id) {
                        var opt = document.createElement('option');
                        opt.value = id;
                        datalist.appendChild(opt);
                    });
                    hint.textContent = data.message || '';
                })
                .catch(function () { hint.textContent = 'Impossible de charger la liste des modèles.'; });
        }

        document.addEventListener('DOMContentLoaded', loadModels);
    </script>
@endsection
