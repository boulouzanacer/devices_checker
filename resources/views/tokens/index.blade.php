@extends('layouts.app')

@section('title', 'Tokens API - Device Checker')

@section('content')
    <!-- Page header -->
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-green-700">Tokens API</h1>
        <button type="button" onclick="openModal('modal-add-token')" class="bg-gray-900 hover:bg-black text-white text-sm font-semibold px-5 py-2.5 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus"></i> AJOUTER TOKEN
        </button>
    </div>

    <p class="text-sm text-gray-500 mb-4">
        Les tokens permettent d'authentifier les clients de l'API (en-tête <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">Authorization: Bearer &lt;token&gt;</code>).
        Le token historique embarqué dans l'application mobile reste toujours valide.
    </p>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 text-xs uppercase tracking-wider border-b border-gray-200">
                        <th class="px-6 py-4 font-semibold">Nom</th>
                        <th class="px-6 py-4 font-semibold">Token</th>
                        <th class="px-6 py-4 font-semibold">Statut</th>
                        <th class="px-6 py-4 font-semibold">Dernière utilisation</th>
                        <th class="px-6 py-4 font-semibold">Créé le</th>
                        <th class="px-6 py-4 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($tokens as $token)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center">
                                        <i class="fa-solid fa-key text-sm"></i>
                                    </div>
                                    <span class="font-semibold text-gray-900">{{ $token->name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <code class="text-xs text-gray-600 bg-gray-50 border border-gray-200 rounded px-2 py-1 max-w-[220px] truncate inline-block align-middle">{{ $token->token }}</code>
                                    <button type="button"
                                            onclick="copyToken(this, '{{ $token->token }}')"
                                            class="p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition"
                                            title="Copier le token">
                                        <i class="fa-regular fa-copy"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if($token->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-600">
                                        <i class="fa-solid fa-circle-check"></i> Actif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-600">
                                        <i class="fa-solid fa-circle-xmark"></i> Désactivé
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $token->last_used_at ? $token->last_used_at->format('Y-m-d H:i') : '—' }}
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $token->created_at ? $token->created_at->format('Y-m-d') : '—' }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <form method="POST" action="{{ route('tokens.toggle', $token) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="p-2 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition" title="{{ $token->is_active ? 'Désactiver' : 'Activer' }}">
                                            <i class="fa-solid {{ $token->is_active ? 'fa-toggle-on text-green-500' : 'fa-toggle-off' }}"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('tokens.regenerate', $token) }}" class="inline" onsubmit="return confirm('Régénérer ce token ? L\'ancien token sera immédiatement invalide.')">
                                        @csrf
                                        <button type="submit" class="p-2 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="Régénérer">
                                            <i class="fa-solid fa-rotate"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('tokens.destroy', $token) }}" class="inline" onsubmit="return confirm('Supprimer ce token ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Supprimer">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                                <i class="fa-solid fa-key text-3xl mb-2"></i>
                                <p>Aucun token API. Cliquez sur « Ajouter token » pour en créer un.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $tokens->links() }}
        </div>
    </div>

    <!-- ========== MODAL : Ajouter un token ========== -->
    <div id="modal-add-token" class="modal hidden fixed inset-0 z-50 bg-black/40 p-4 overflow-y-auto" onclick="backdropClose(event, 'modal-add-token')">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg mx-auto mt-16">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h3 class="text-lg font-semibold text-gray-900">Ajouter un token API</h3>
                <button type="button" onclick="closeModal('modal-add-token')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" action="{{ route('tokens.store') }}">
                @csrf
                <div class="px-6 py-5 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Nom *</label>
                        <input type="text" name="name" required maxlength="100"
                               placeholder="ex: Partenaire PROVIT"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <p class="text-xs text-gray-400">
                        Le token sera généré automatiquement et affiché dans la liste.
                    </p>
                </div>
                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100">
                    <button type="button" onclick="closeModal('modal-add-token')" class="text-gray-500 hover:text-gray-700 text-sm px-4 py-2">Annuler</button>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-2.5 rounded-lg transition">Créer le token</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) {
            var m = document.getElementById(id);
            if (!m) return;
            m.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
        function closeModal(id) {
            var m = document.getElementById(id);
            if (!m) return;
            m.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
        function backdropClose(event, id) {
            if (event.target === event.currentTarget) {
                closeModal(id);
            }
        }
        function copyToken(button, value) {
            navigator.clipboard.writeText(value).then(function () {
                var icon = button.querySelector('i');
                icon.className = 'fa-solid fa-check text-green-600';
                setTimeout(function () {
                    icon.className = 'fa-regular fa-copy';
                }, 1500);
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal').forEach(function (m) {
                    m.classList.add('hidden');
                });
                document.body.classList.remove('overflow-hidden');
            }
        });
    </script>
@endsection
