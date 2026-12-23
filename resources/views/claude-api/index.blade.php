@extends('layouts.app')

@section('title', 'Claude API - Device Checker')

@section('content')
    <!-- Page header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-green-700">Claude API</h1>
            <p class="text-sm text-gray-500 mt-1">
                Configuration de l'API Claude (Anthropic) utilisée par l'assistant vocal terrain.
            </p>
        </div>
        <form method="POST" action="{{ route('claude-api.test') }}">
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
                <i class="fa-solid fa-robot mr-1 text-indigo-500"></i> Configuration
            </h2>
        </div>
        <form method="POST" action="{{ route('claude-api.update') }}">
            @csrf
            <div class="px-6 py-5 space-y-5">

                {{-- Clé API --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Clé API Claude</label>
                    <div class="relative">
                        <input type="password" name="api_key" id="api_key" autocomplete="off"
                               placeholder="{{ $hasKey ? 'Laisser vide pour conserver la clé actuelle' : 'sk-ant-...' }}"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 pr-11 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <button type="button" onclick="toggleKey()"
                                class="absolute right-2 top-1/2 -translate-y-1/2 p-2 text-gray-400 hover:text-gray-600">
                            <i class="fa-regular fa-eye" id="api_key_icon"></i>
                        </button>
                    </div>
                    <p class="text-xs text-gray-400 mt-1.5">
                        Créez une clé sur
                        <a href="https://console.anthropic.com/settings/keys" target="_blank" class="text-indigo-600 hover:underline">console.anthropic.com</a>.
                        Laissez vide pour ne pas modifier la clé existante.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    {{-- Modèle --}}
                    <div class="sm:col-span-1">
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Modèle</label>
                        <input type="text" name="model" id="model" list="claude_models" value="{{ old('model', $model) }}" required maxlength="100"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <datalist id="claude_models"></datalist>
                        <button type="button" onclick="loadModels()" class="mt-1.5 text-xs text-indigo-600 hover:underline">
                            <i class="fa-solid fa-rotate"></i> Charger les modèles disponibles
                        </button>
                        <p id="models_hint" class="text-xs text-gray-400 mt-1"></p>
                    </div>

                    {{-- Max tokens --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Max tokens</label>
                        <input type="number" name="max_tokens" value="{{ old('max_tokens', $maxTokens) }}" required min="16" max="8192"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    {{-- Timeout --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Délai (s)</label>
                        <input type="number" name="timeout" value="{{ old('timeout', $timeout) }}" required min="5" max="120"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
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

    {{-- Info --}}
    <div class="bg-blue-50 border border-blue-100 rounded-xl p-5 max-w-3xl mt-6 text-sm text-blue-800">
        <p class="font-semibold mb-1"><i class="fa-solid fa-circle-info mr-1"></i> À propos</p>
        <ul class="list-disc list-inside space-y-1 text-blue-700">
            <li>La reconnaissance vocale est faite sur l'appareil ; Claude structure ensuite le texte en lignes de commande.</li>
            <li>Chaque appel est journalisé et consultable dans la rubrique <a href="{{ route('claude-calls.index') }}" class="underline">Appels Claude</a>.</li>
            <li>Le suivi se fait par numéro de série de l'appareil.</li>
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
            fetch('{{ route('claude-api.models') }}', { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    var datalist = document.getElementById('claude_models');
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
