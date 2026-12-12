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
                <i class="fa-solid fa-rotate mr-1"></i>Actualisation automatique (2 s)
            </span>
        </div>
        <div class="h-80 relative">
            <canvas id="statsChart"></canvas>
            <div id="statsEmpty" class="absolute inset-0 hidden items-center justify-center text-gray-400 text-sm">
                <i class="fa-solid fa-chart-line mr-2"></i> Aucune donnée pour le moment
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var seriesUrl = @json(route('statistics.series'));
            var chart = null;
            var lastSignature = null;

            // Etiquettes directement sur les courbes (façon photo) : le nom de
            // chaque serie est dessine a l'extremite droite de sa courbe, dans
            // la couleur de la courbe. Remplace la legende.
            var endLabelPlugin = {
                id: 'endLabels',
                afterDatasetsDraw: function (c) {
                    var area = c.chartArea;
                    var ctx = c.ctx;
                    ctx.save();
                    ctx.font = 'bold 11px Inter, system-ui, -apple-system, sans-serif';
                    ctx.textAlign = 'right';
                    ctx.textBaseline = 'bottom';

                    c.data.datasets.forEach(function (ds, i) {
                        var meta = c.getDatasetMeta(i);
                        if (meta.hidden || !meta.data.length) return;
                        var last = meta.data[meta.data.length - 1];
                        var x = Math.min(last.x, area.right) - 4;
                        var y = Math.max(last.y - 6, area.top + 12);
                        ctx.fillStyle = ds.borderColor;
                        ctx.fillText(ds.label, x, y);
                    });

                    ctx.restore();
                }
            };

            function dataSignature(data) {
                return JSON.stringify({
                    l: data.labels,
                    o: data.online,
                    a: data.average
                });
            }

            function render(data) {
                var canvas = document.getElementById('statsChart');
                var empty = document.getElementById('statsEmpty');
                if (!canvas || typeof Chart === 'undefined') return;

                var hasData = data.labels && data.labels.length > 0;

                // Etat vide : pas encore de mesure enregistree.
                if (!hasData) {
                    if (chart) { chart.destroy(); chart = null; }
                    lastSignature = null;
                    canvas.style.display = 'none';
                    empty.classList.remove('hidden');
                    empty.classList.add('flex');
                    return;
                }
                canvas.style.display = '';
                empty.classList.add('hidden');
                empty.classList.remove('flex');

                var signature = dataSignature(data);

                // Graphe deja affiche : on met a jour les donnees en place
                // (sans detruire/redessiner le graphe). Et on ne touche a rien
                // si rien n'a change : seul le bout du graphe evolue.
                if (chart) {
                    if (signature === lastSignature) return;
                    lastSignature = signature;
                    chart.data.labels = data.labels;
                    chart.data.datasets[0].data = data.online;
                    chart.data.datasets[1].data = data.labels.map(function () { return data.average; });
                    // 'none' : mise a jour sans animation, sans rechargement visible.
                    chart.update('none');
                    return;
                }

                lastSignature = signature;

                chart = new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: data.labels,
                        datasets: [
                            {
                                label: 'Actual Online',
                                data: data.online,
                                borderColor: '#7c3aed',
                                backgroundColor: 'rgba(124, 58, 237, 0.08)',
                                fill: true,
                                // Trait droit : une valeur stable donne une ligne
                                // horizontale nette (pas de courbe).
                                tension: 0,
                                pointRadius: 0,
                                pointHoverRadius: 4,
                                borderWidth: 2.5
                            },
                            {
                                // Moyenne : ligne pointillee constante (façon "Average").
                                label: 'Moyen Online',
                                data: data.labels.map(function () { return data.average; }),
                                borderColor: '#9ca3af',
                                backgroundColor: 'transparent',
                                borderDash: [5, 5],
                                fill: false,
                                tension: 0,
                                pointRadius: 0,
                                pointHoverRadius: 0,
                                borderWidth: 2
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        layout: { padding: { right: 8, top: 8 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: 'rgba(17, 24, 39, 0.9)',
                                padding: 10,
                                cornerRadius: 8,
                                displayColors: true
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, color: '#9ca3af', maxTicksLimit: 6 },
                                // Uniquement des fines lignes horizontales, sans cadre.
                                grid: { color: '#eef0f2', drawTicks: false },
                                border: { display: false }
                            },
                            x: {
                                ticks: { color: '#9ca3af', maxTicksLimit: 8, autoSkip: true, maxRotation: 0 },
                                grid: { display: false },
                                border: { display: false }
                            }
                        }
                    },
                    plugins: [endLabelPlugin]
                });
            }

            function load() {
                fetch(seriesUrl, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(render)
                    .catch(function () {});
            }

            load();
            // Verification toutes les 2 s (onglet visible uniquement). Le graphe
            // n'est mis a jour que si les donnees ont change.
            setInterval(function () {
                if (document.visibilityState === 'visible') { load(); }
            }, 2000);
        })();
    </script>
@endsection
