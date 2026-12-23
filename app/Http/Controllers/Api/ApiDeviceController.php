<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\Request;

class ApiDeviceController extends Controller
{
    /**
     * Liste des devices exposee aux clients externes (authentifies par token).
     *
     * Retourne pour chaque device : le numero de serie, l'application,
     * l'activation, le revendeur et l'etat (actif / desactive).
     */
    public function index(Request $request)
    {
        $devices = Device::orderByDesc('last_seen')->get();

        return response()->json([
            'success' => true,
            'count' => $devices->count(),
            'devices' => $devices->map(function (Device $device) {
                $activation = (int) ($device->activation_code ?? 0);

                return [
                    'serial_number' => $device->device_id,
                    'application' => $device->app_name,
                    'activation' => $activation,
                    'activated' => $activation > 0,
                    'reseller' => $device->revendeur,
                    'enabled' => !$device->is_blocked,
                ];
            })->values(),
        ]);
    }
}
