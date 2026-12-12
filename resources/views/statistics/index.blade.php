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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3.0.0/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
    <script>
        (function () {
            var seriesUrl = @json(route('statistics.series'));
            var WINDOW_MS = 2 * 60 * 60 * 1000;   // fenetre glissante : 2 h
            var STEP_MS = 2000;                   // un point toutes les 2 s
            var chart = null;
            var onlinePoints = [];                // [{ x: ms, y: online }]
            var averageValue = 0;
            var seeded = false;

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

            // La moyenne est une ligne droite constante sur toute la fenetre.
            function averageLine(now) {
                return [
                    { x: now - WINDOW_MS, y: averageValue },
                    { x: now, y: averageValue }
                ];
            }

            function dropOld(cutoff) {
                while (onlinePoints.length && onlinePoints[0].x < cutoff) {
                    onlinePoints.shift();
                }
            }

            function createChart(canvas) {
                var now = Date.now();

                chart = new Chart(canvas, {
                    type: 'line',
                    data: {
                        datasets: [
                            {
                                label: 'Actual Online',
                                data: onlinePoints,
                                borderColor: '#7c3aed',
                                backgroundColor: 'rgba(124, 58, 237, 0.08)',
                                fill: true,
                                tension: 0,
                                pointRadius: 0,
                                pointHoverRadius: 4,
                                borderWidth: 2.5
                            },
                            {
                                label: 'Moyen Online',
                                data: averageLine(now),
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
                        animation: false,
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
                                // Axe de temps : fenetre glissante de 2 h.
                                type: 'time',
                                min: now - WINDOW_MS,
                                max: now,
                                time: {
                                    tooltipFormat: 'HH:mm:ss',
                                    displayFormats: { minute: 'HH:mm', hour: 'HH:mm' }
                                },
                                ticks: { color: '#9ca3af', maxTicksLimit: 8, autoSkip: true, maxRotation: 0 },
                                grid: { display: false },
                                border: { display: false }
                            }
                        }
                    },
                    plugins: [endLabelPlugin]
                });
            }

            function render(data) {
                var canvas = document.getElementById('statsChart');
                if (!canvas || typeof Chart === 'undefined') return;

                var now = Date.now();
                averageValue = data.average || 0;

                // Premier chargement : on initialise l'historique (2 h).
                if (!seeded) {
                    seeded = true;
                    (data.history || []).forEach(function (p) {
                        onlinePoints.push({ x: p.t, y: p.y });
                    });
                    onlinePoints.push({ x: now, y: data.online });
                    // Au moins deux points pour tracer une ligne des le depart.
                    if (onlinePoints.length === 1) {
                        onlinePoints.unshift({ x: now - STEP_MS, y: data.online });
                    }
                    dropOld(now - WINDOW_MS);

                    createChart(canvas);
                    return;
                }

                // Chargements suivants : le graphe avance d'un point toutes les 2 s,
                // meme si la valeur ne change pas (ligne droite a valeur constante).
                onlinePoints.push({ x: now, y: data.online });
                dropOld(now - WINDOW_MS);

                chart.data.datasets[0].data = onlinePoints;
                chart.data.datasets[1].data = averageLine(now);
                chart.options.scales.x.min = now - WINDOW_MS;
                chart.options.scales.x.max = now;

                // Mise a jour en place, sans animation ni rechargement du graphe.
                chart.update('none');
            }

            function load() {
                fetch(seriesUrl, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(render)
                    .catch(function () {});
            }

            load();
            // Avancement du graphe toutes les 2 s (onglet visible uniquement).
            setInterval(function () {
                if (document.visibilityState === 'visible') { load(); }
            }, STEP_MS);
        })();
    </script>
@endsection
