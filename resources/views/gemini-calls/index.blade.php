@extends('layouts.app')

@section('title', 'Appels Gemini - Device Checker')

@section('content')
    <!-- Page header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-indigo-700">Appels Gemini</h1>
            <p class="text-sm text-gray-500 mt-1">Assistant vocal terrain : nombre d'appels à l'API Gemini par numéro de série.</p>
        </div>
    </div>

    <!-- Chiffres cles -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="fa-solid fa-microphone-lines"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-gray-900">{{ number_format($totals['calls'], 0, ',', ' ') }}</div>
                    <div class="text-xs text-gray-500 uppercase tracking-wider">Appels totaux</div>
                    <div class="text-xs text-gray-400 mt-0.5">Aujourd'hui : {{ number_format($totals['today'], 0, ',', ' ') }}</div>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-green-50 text-green-600 flex items-center justify-center">
                    <i class="fa-solid fa-mobile-screen"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-gray-900">{{ number_format($totals['devices'], 0, ',', ' ') }}</div>
                    <div class="text-xs text-gray-500 uppercase tracking-wider">Numéros de série</div>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-stopwatch"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-gray-900">{{ number_format($totals['audio'], 1, ',', ' ') }} s</div>
                    <div class="text-xs text-gray-500 uppercase tracking-wider">Audio consommé</div>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-red-50 text-red-600 flex items-center justify-center">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold text-gray-900">{{ number_format($totals['errors'], 0, ',', ' ') }}</div>
                    <div class="text-xs text-gray-500 uppercase tracking-wider">Échecs</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtres -->
    <form method="GET" data-auto-filter class="bg-white rounded-xl border border-gray-200 p-4 mb-6 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[220px]">
            <label class="block text-xs font-medium text-gray-500 mb-1.5">Recherche</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Numéro de série ou revendeur"
                   class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div class="w-48">
            <label class="block text-xs font-medium text-gray-500 mb-1.5">Résultat</label>
            <select name="status" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Tous</option>
                <option value="success" @selected($status === 'success')>Succès</option>
                <option value="error" @selected($status === 'error')>Échec</option>
            </select>
        </div>
        @if($search !== '' || $status)
            <a href="{{ route('gemini-calls.index') }}" class="text-gray-500 hover:text-gray-700 text-sm px-4 py-2.5">Réinitialiser</a>
        @endif
    </form>

    <!-- Appels par numero de serie -->
    <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-2">Appels par numéro de série</h2>
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 text-xs uppercase tracking-wider border-b border-gray-200">
                        <th class="px-6 py-4 font-semibold">Numéro de série</th>
                        <th class="px-6 py-4 font-semibold">Revendeur</th>
                        <th class="px-6 py-4 font-semibold text-right">Nombre d'appels</th>
                        <th class="px-6 py-4 font-semibold text-right">Audio (s)</th>
                        <th class="px-6 py-4 font-semibold text-right">Tokens</th>
                        <th class="px-6 py-4 font-semibold">Dernier appel</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($perDevice as $row)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center">
                                        <i class="fa-solid fa-mobile-screen text-sm"></i>
                                    </div>
                                    <span class="font-semibold text-gray-900">{{ $row->device_id }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-600">{{ $row->revendeur ?: '—' }}</td>
                            <td class="px-6 py-4 text-right">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-600">
                                    {{ number_format((int) $row->calls_count, 0, ',', ' ') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right text-gray-600">{{ number_format((float) $row->audio_total, 1, ',', ' ') }}</td>
                            <td class="px-6 py-4 text-right text-gray-600">{{ number_format((int) $row->tokens_total, 0, ',', ' ') }}</td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $row->last_call_at ? \Illuminate\Support\Carbon::parse($row->last_call_at)->format('Y-m-d H:i') : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                                <i class="fa-solid fa-microphone-lines text-3xl mb-2"></i>
                                <p>Aucun appel Gemini enregistré.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $perDevice->links() }}
        </div>
    </div>

    <!-- Detail des derniers appels -->
    <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-2">Derniers appels</h2>
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 text-xs uppercase tracking-wider border-b border-gray-200">
                        <th class="px-6 py-4 font-semibold">Date</th>
                        <th class="px-6 py-4 font-semibold">Numéro de série</th>
                        <th class="px-6 py-4 font-semibold">Demande</th>
                        <th class="px-6 py-4 font-semibold text-right">Audio (s)</th>
                        <th class="px-6 py-4 font-semibold text-right">Tokens</th>
                        <th class="px-6 py-4 font-semibold">Résultat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($calls as $call)
                        <tr class="hover:bg-gray-50 transition align-top">
                            <td class="px-6 py-4 text-gray-600 whitespace-nowrap">{{ $call->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-6 py-4 font-medium text-gray-900">{{ $call->device_id }}</td>
                            <td class="px-6 py-4 text-gray-600 max-w-[360px]">
                                <span class="line-clamp-2">{{ \Illuminate\Support\Str::limit($call->input_summary, 140) ?: '—' }}</span>
                            </td>
                            <td class="px-6 py-4 text-right text-gray-600">{{ number_format((float) $call->audio_seconds, 1, ',', ' ') }}</td>
                            <td class="px-6 py-4 text-right text-gray-600">{{ number_format((int) $call->tokens_total, 0, ',', ' ') }}</td>
                            <td class="px-6 py-4">
                                @if($call->isError())
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-600" title="{{ $call->error_message }}">
                                        <i class="fa-solid fa-circle-xmark"></i> Échec
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-600">
                                        <i class="fa-solid fa-circle-check"></i> Succès
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                                <i class="fa-solid fa-comment-dots text-3xl mb-2"></i>
                                <p>Aucun appel à afficher.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100">
            {{ $calls->links() }}
        </div>
    </div>
@endsection
