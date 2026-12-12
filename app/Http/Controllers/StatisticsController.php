<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceStat;
use App\Models\DeviceStatSample;

class StatisticsController extends Controller
{
    /** Nombre de points affiches sur le graphe d'evolution. */
    public const SERIES_POINTS = 120;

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
     * Retourne les derniers points de mesure dans l'ordre chronologique,
     * ainsi que la moyenne des devices connectes (ligne pointillee).
     */
    public function series()
    {
        $samples = DeviceStatSample::orderByDesc('captured_at')
            ->limit(self::SERIES_POINTS)
            ->get()
            ->reverse()
            ->values();

        return response()->json([
            'labels' => $samples->map(fn ($s) => $s->captured_at->format('H:i'))->all(),
            'online' => $samples->pluck('online')->all(),
            'average' => DeviceStat::current()->average_online,
        ]);
    }
}
