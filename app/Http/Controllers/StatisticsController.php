<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceStat;
use App\Models\DeviceStatSample;

class StatisticsController extends Controller
{
    /** Fenetre de temps affichee sur le graphe (en heures). */
    public const WINDOW_HOURS = 2;

    /**
     * Tableau de bord statistique : cartes avec les chiffres cles.
     */
    public function index()
    {
        $stats = DeviceStat::current();

        $data = [
            'peakOnline' => $stats->peak_online,
            'peakOnlineAt' => $stats->peak_online_at,
            'averageOnline' => $stats->average_online,
            'totalDevices' => Device::count(),
            // "Active" = device active (code d'activation renseigne).
            'totalActive' => Device::activated()->count(),
            // "Absent" = device sans code d'activation.
            'totalAbsent' => Device::notActivated()->count(),
            'totalBlocked' => Device::blocked()->count(),
        ];

        return view('statistics.index', $data);
    }

    /**
     * Serie temporelle (JSON) alimentant le graphe du tableau de bord.
     * Retourne l'historique des mesures sur les 2 dernieres heures (points
     * horodates) + la valeur courante du nombre d'online et la moyenne.
     */
    public function series()
    {
        $since = now()->subHours(self::WINDOW_HOURS);

        $history = DeviceStatSample::where('captured_at', '>=', $since)
            ->orderBy('captured_at')
            ->get()
            ->map(fn ($s) => [
                // Millisecondes (format attendu par l'echelle "time" de Chart.js).
                't' => $s->captured_at->getTimestamp() * 1000,
                'y' => $s->online,
            ])
            ->values();

        return response()->json([
            'history' => $history,
            'average' => DeviceStat::current()->average_online,
            'online' => Device::online()->count(),
        ]);
    }
}
