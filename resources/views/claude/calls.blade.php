@extends('layouts.app')

@section('title', 'Appels Claude - Device Checker')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-green-700">Appels Claude</h1>
            <p class="text-sm text-gray-500 mt-1">Historique des appels à l'API par numéro de série.</p>
        </div>
        <a href="{{ route('claude.settings') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">
            <i class="fa-solid fa-robot mr-1"></i> Configuration
        </a>
    </div>

    {{-- Indicateurs du jour --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
            <div class="text-xs text-gray-500 mb-1">Appels aujourd'hui</div>
            <div class="text-xl font-bold text-gray-800">{{ number_format($callsToday, 0, ',', ' ') }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
            <div class="text-xs text-gray-500 mb-1">Taux d'erreur</div>
            <div class="text-xl font-bold {{ $errorRate > 0 ? 'text-red-600' : 'text-gray-800' }}">{{ $errorRate }} %</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
            <div class="text-xs text-gray-500 mb-1">Tokens aujourd'hui</div>
            <div class="text-xl font-bold text-gray-800">{{ number_format($tokensToday, 0, ',', ' ') }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
            <div class="text-xs text-gray-500 mb-1">Latence moyenne</div>
            <div class="text-xl font-bold text-gray-800">{{ number_format($avgLatency, 0, ',', ' ') }} ms</div>
        </div>
    </div>

    {{-- Filtres --}}
    <form method="GET" action="{{ route('claude.calls') }}" data-auto-filter class="flex flex-wrap items-center gap-3 mb-6">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="N° de série, device ou revendeur..."
                   class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
        </div>
        <select name="model" class="border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">Tous les modèles</option>
            @foreach($models as $m)
                <option value="{{ $m }}" {{ request('model') === $m ? 'selected' : '' }}>{{ $m }}</option>
            @endforeach
        </select>
        <select name="mode" class="border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">Tous les modes</option>
            @foreach($modes as $key => $label)
                <option value="{{ $key }}" {{ request('mode') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status" class="border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">Tous les statuts</option>
            <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Succès</option>
            <option value="error" {{ request('status') === 'error' ? 'selected' : '' }}>Erreur</option>
        </select>
        <input type="date" name="from" value="{{ request('from') }}" title="Du"
               class="border border-gray-200 rounded-lg px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <input type="date" name="to" value="{{ request('to') }}" title="Au"
               class="border border-gray-200 rounded-lg px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
        @if(request()->hasAny(['search', 'model', 'mode', 'status', 'from', 'to']))
            <a href="{{ route('claude.calls') }}" class="text-sm text-gray-500 hover:text-gray-700 px-2">Réinitialiser</a>
        @endif
    </form>

    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 text-xs uppercase tracking-wider border-b border-gray-200">
                        <th class="px-6 py-4 font-semibold">Date</th>
                        <th class="px-6 py-4 font-semibold">Device</th>
                        <th class="px-6 py-4 font-semibold">Revendeur</th>
                        <th class="px-6 py-4 font-semibold">Modèle</th>
                        <th class="px-6 py-4 font-semibold">Mode</th>
                        <th class="px-6 py-4 font-semibold">Statut</th>
                        <th class="px-6 py-4 font-semibold">Tokens</th>
                        <th class="px-6 py-4 font-semibold">Latence</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($calls as $call)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-gray-600 whitespace-nowrap">
                                {{ $call->created_at ? $call->created_at->format('Y-m-d H:i:s') : '—' }}
                                <div class="text-xs text-gray-400">{{ $call->created_at ? $call->created_at->diffForHumans() : '' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $call->device_name ?: '—' }}</div>
                                <div class="text-xs text-gray-400 font-mono">{{ $call->device_id ?: '—' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @if($call->revendeur)
                                    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-600 border border-indigo-100">
                                        {{ $call->revendeur }}
                                    </span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-600 font-mono text-xs">{{ $call->model ?: '—' }}</td>
                            <td class="px-6 py-4 text-gray-600">{{ $call->mode_label }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $badge = $call->status === 'success' ? 'bg-green-50 text-green-600' : 'bg-red-50 text-red-600';
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $badge }}">
                                    {{ $call->status_label }}
                                </span>
                                @if($call->error_message)
                                    <div class="text-xs text-red-500 mt-1 max-w-xs truncate" title="{{ $call->error_message }}">
                                        {{ $call->error_message }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-600 whitespace-nowrap">
                                {{ number_format($call->input_tokens + $call->output_tokens, 0, ',', ' ') }}
                                @if($call->items_count)
                                    <div class="text-xs text-gray-400">{{ $call->items_count }} ligne(s)</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-600 whitespace-nowrap">{{ number_format($call->latency_ms, 0, ',', ' ') }} ms</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-400">
                                <i class="fa-solid fa-microchip text-3xl mb-2"></i>
                                <p>Aucun appel enregistré.</p>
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
