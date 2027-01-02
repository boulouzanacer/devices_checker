@extends('layouts.app')

@section('title', 'Alarme - Device Checker')

@section('content')
    <!-- Page header -->
    <div class="flex items-center justify-between mb-2">
        <h1 class="text-2xl font-bold text-red-700">Alarme</h1>
        <button type="button" onclick="openModal('modal-add-alarm')" class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-5 py-2.5 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus"></i> CRÉER ALARME
        </button>
    </div>
    <p class="text-sm text-gray-500 mb-6">
        Une alarme est une tâche de blocage créée par <strong>numéro de série</strong>.
        Le device est bloqué <strong>immédiatement</strong> s'il existe déjà, sinon il sera
        bloqué <strong>automatiquement dès sa première connexion</strong> et basculé en liste noire.
    </p>

    <!-- Filters -->
    <form method="GET" action="{{ route('alarms.index') }}" data-auto-filter class="flex flex-wrap items-center gap-3 mb-6">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Rechercher (numéro de série, revendeur, motif)..."
                   class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent">
        </div>
        <span class="text-sm text-gray-500 ml-auto">{{ $total }} alarme(s)</span>
    </form>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 text-xs uppercase tracking-wider border-b border-gray-200">
                        <th class="px-6 py-4 font-semibold">Numéro de série</th>
                        <th class="px-6 py-4 font-semibold w-[1%]">Revendeur</th>
                        <th class="px-6 py-4 font-semibold w-[1%]">Statut</th>
                        <th class="px-6 py-4 font-semibold">Motif</th>
                        <th class="px-6 py-4 font-semibold w-[1%] whitespace-nowrap">Créé par</th>
                        <th class="px-6 py-4 font-semibold w-[1%] whitespace-nowrap">Date</th>
                        <th class="px-6 py-4 font-semibold text-right w-[1%]">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($alarms as $alarm)
                        @php $device = $devices->get($alarm->serial_number); @endphp
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4">
                                <div class="font-semibold {{ $alarm->is_applied ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ $device && $device->name ? $device->name : $alarm->serial_number }}
                                </div>
                                <div class="text-xs font-mono text-gray-400">{{ $alarm->serial_number }}</div>
                            </td>
                            <td class="px-6 py-4 text-gray-600 whitespace-nowrap">{{ $alarm->revendeur ?: '—' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($alarm->is_applied)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-600">
                                        <i class="fa-solid fa-lock"></i> Bloqué
                                    </span>
                                    @if($alarm->blocked_at)
                                        <div class="text-xs text-gray-400 mt-1">{{ $alarm->blocked_at->format('Y-m-d H:i') }}</div>
                                    @endif
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-600">
                                        <i class="fa-solid fa-hourglass-half"></i> En attente
                                    </span>
                                    <div class="text-xs text-gray-400 mt-1">Device non connecté</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-600">{{ $alarm->note ?: '—' }}</td>
                            <td class="px-6 py-4 text-gray-600 whitespace-nowrap">{{ $alarm->user->name ?? '—' }}</td>
                            <td class="px-6 py-4 text-gray-600 whitespace-nowrap">
                                {{ $alarm->created_at ? $alarm->created_at->format('Y-m-d H:i') : '—' }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end">
                                    <form method="POST" action="{{ route('alarms.destroy', $alarm) }}" class="inline" onsubmit="return confirm('Supprimer cette alarme ? Le device associé sera débloqué (retiré de la liste noire).')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Supprimer l'alarme">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                                <i class="fa-solid fa-bell-slash text-3xl mb-2"></i>
                                <p>Aucune alarme. Cliquez sur « Créer alarme » pour bloquer un device par numéro de série.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $alarms->links() }}
        </div>
    </div>

    <!-- ========== MODAL : Créer une alarme ========== -->
    <div id="modal-add-alarm" class="modal hidden fixed inset-0 z-50 bg-black/40 p-4 overflow-y-auto" onclick="backdropClose(event, 'modal-add-alarm')">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg mx-auto mt-16">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h3 class="text-lg font-semibold text-gray-900">Créer une alarme</h3>
                <button type="button" onclick="closeModal('modal-add-alarm')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" action="{{ route('alarms.store') }}">
                @csrf
                <div class="px-6 py-5 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Numéro de série *</label>
                        <input type="text" name="serial_number" required maxlength="100"
                               value="{{ old('serial_number') }}"
                               placeholder="ex: 359632108765432"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-red-500">
                        <p class="text-xs text-gray-400 mt-1">
                            Identifiant unique du device. Le blocage s'applique dès que ce numéro est reconnu.
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Revendeur</label>
                        <input type="text" name="revendeur" maxlength="100" list="revendeurs-list"
                               value="{{ old('revendeur') }}"
                               placeholder="ex: PROVIT"
                               class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-red-500">
                        <datalist id="revendeurs-list">
                            @foreach($revendeurs as $revendeur)
                                <option value="{{ $revendeur }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Motif / commentaire</label>
                        <textarea name="note" rows="3" maxlength="1000"
                                  placeholder="ex: Device volé, non paiement, utilisation frauduleuse..."
                                  class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-red-500">{{ old('note') }}</textarea>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100">
                    <button type="button" onclick="closeModal('modal-add-alarm')" class="text-gray-500 hover:text-gray-700 text-sm px-4 py-2">Annuler</button>
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-semibold px-6 py-2.5 rounded-lg transition">Créer l'alarme</button>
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
