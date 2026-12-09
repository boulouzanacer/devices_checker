@extends('layouts.app')

@section('title', 'Statistiques - Device Checker')

@section('content')
    <!-- Page header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-indigo-700">Statistiques</h1>
            <p class="text-sm text-gray-500 mt-1">Tableau de bord des chiffres clés du parc de devices.</p>
        </div>
    </div>

    <!-- Cartes (tableau de bord) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <!-- Top online : pic simultané + date/heure -->
        <div class="aspect-square rounded-2xl bg-gradient-to-br from-indigo-600 to-indigo-500 text-white p-5 flex flex-col justify-between shadow-lg">
            <div class="flex items-start justify-between">
                <span class="text-xs uppercase tracking-wider font-semibold opacity-90">Top Online</span>
                <i class="fa-solid fa-trophy opacity-80"></i>
            </div>
            <div>
                <div class="text-5xl font-bold leading-none">{{ $peakOnline }}</div>
                <div class="text-xs opacity-90 mt-2">Pic simultané</div>
            </div>
            <div class="text-xs opacity-90 leading-tight">
                @if($peakOnlineAt)
                    <i class="fa-regular fa-clock mr-1"></i>{{ $peakOnlineAt->format('d/m/Y H:i') }}
                @else
                    Aucune donnée
                @endif
            </div>
        </div>

        <!-- Moyenne online -->
        <div class="aspect-square rounded-2xl bg-gradient-to-br from-violet-600 to-violet-500 text-white p-5 flex flex-col justify-between shadow-lg">
            <div class="flex items-start justify-between">
                <span class="text-xs uppercase tracking-wider font-semibold opacity-90">Moyenne Online</span>
                <i class="fa-solid fa-chart-line opacity-80"></i>
            </div>
            <div>
                <div class="text-5xl font-bold leading-none">{{ $averageOnline }}</div>
                <div class="text-xs opacity-90 mt-2">Devices en ligne</div>
            </div>
            <div class="text-xs opacity-90 leading-tight">
                <i class="fa-solid fa-calculator mr-1"></i>Moyenne sur la période
            </div>
        </div>

        <!-- Total devices -->
        <div class="aspect-square rounded-2xl bg-white border border-gray-200 p-5 flex flex-col justify-between shadow-sm">
            <div class="flex items-start justify-between">
                <span class="text-xs uppercase tracking-wider font-semibold text-gray-500">Total Devices</span>
                <span class="w-8 h-8 rounded-lg bg-gray-100 text-gray-600 flex items-center justify-center">
                    <i class="fa-solid fa-desktop"></i>
                </span>
            </div>
            <div class="text-5xl font-bold leading-none text-gray-900">{{ $totalDevices }}</div>
            <div class="text-xs text-gray-400">Tous les devices enregistrés</div>
        </div>

        <!-- Total active -->
        <div class="aspect-square rounded-2xl bg-white border border-gray-200 p-5 flex flex-col justify-between shadow-sm">
            <div class="flex items-start justify-between">
                <span class="text-xs uppercase tracking-wider font-semibold text-gray-500">Total Active</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
            <div class="text-5xl font-bold leading-none text-emerald-600">{{ $totalActive }}</div>
            <div class="text-xs text-gray-400">Devices activés</div>
        </div>

        <!-- Total absent -->
        <div class="aspect-square rounded-2xl bg-white border border-gray-200 p-5 flex flex-col justify-between shadow-sm">
            <div class="flex items-start justify-between">
                <span class="text-xs uppercase tracking-wider font-semibold text-gray-500">Total Absent</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-circle-question"></i>
                </span>
            </div>
            <div class="text-5xl font-bold leading-none text-amber-600">{{ $totalAbsent }}</div>
            <div class="text-xs text-gray-400">Sans code d'activation</div>
        </div>

        <!-- Total bloqué -->
        <div class="aspect-square rounded-2xl bg-white border border-gray-200 p-5 flex flex-col justify-between shadow-sm">
            <div class="flex items-start justify-between">
                <span class="text-xs uppercase tracking-wider font-semibold text-gray-500">Total Bloqué</span>
                <span class="w-8 h-8 rounded-lg bg-red-50 text-red-600 flex items-center justify-center">
                    <i class="fa-solid fa-ban"></i>
                </span>
            </div>
            <div class="text-5xl font-bold leading-none text-red-600">{{ $totalBlocked }}</div>
            <div class="text-xs text-gray-400">Devices en liste noire</div>
        </div>
    </div>

    <!-- Graphe d'évolution dans le temps -->
    <div class="mt-6 bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-gray-800">Évolution dans le temps</h2>
            <span class="text-xs text-gray-400">
                <i class="fa-solid fa-rotate mr-1"></i>Actualisation automatique (30 s)
            </span>
        </div>
        <div class="h-80">
            <canvas id="statsChart"></canvas>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var seriesUrl = @json(route('statistics.series'));
            var chart = null;

            function render(data) {
                var ctx = document.getElementById('statsChart');
                if (!ctx || typeof Chart === 'undefined') return;

                if (chart) { chart.destroy(); }

                chart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: data.labels,
                        datasets: [
                            {
                                label: 'Moyen Online',
                                data: data.online,
                                borderColor: '#7c3aed',
                                backgroundColor: 'rgba(124, 58, 237, 0.12)',
                                fill: true,
                                tension: 0.35,
                                pointRadius: 0,
                                borderWidth: 2
                            },
                            {
                                label: 'Total Active',
                                data: data.active,
                                borderColor: '#059669',
                                backgroundColor: 'rgba(5, 150, 105, 0.12)',
                                fill: false,
                                tension: 0.35,
                                pointRadius: 0,
                                borderWidth: 2
                            },
                            {
                                label: 'Total Absent',
                                data: data.absent,
                                borderColor: '#d97706',
                                backgroundColor: 'rgba(217, 119, 6, 0.12)',
                                fill: false,
                                tension: 0.35,
                                pointRadius: 0,
                                borderWidth: 2
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { position: 'bottom' } },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } },
                            x: { ticks: { maxTicksLimit: 12 } }
                        }
                    }
                });
            }

            function load() {
                fetch(seriesUrl, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(render)
                    .catch(function () {});
            }

            load();
            // Rafraichissement du graphe toutes les 30 s (onglet visible uniquement).
            setInterval(function () {
                if (document.visibilityState === 'visible') { load(); }
            }, 30000);
        })();
    </script>
@endsection
