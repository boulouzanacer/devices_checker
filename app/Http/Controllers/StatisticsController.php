<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceStat;

class StatisticsController extends Controller
{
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
            'totalActive' => Device::where('activation_code', '>', 0)->count(),
            // "Absent" = device sans code d'activation.
            'totalAbsent' => Device::where(function ($q) {
                $q->whereNull('activation_code')->orWhere('activation_code', 0);
            })->count(),
            'totalBlocked' => Device::where('is_blocked', true)->count(),
        ];

        return view('statistics.index', $data);
    }
}
