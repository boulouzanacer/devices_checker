<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ApiDeviceController extends Controller
{
    /**
     * Liste des devices exposes aux clients externes (authentifies par token).
     *
     * Retourne tous les devices presents en base. Pour chaque device : le
     * numero de serie, l'application, l'activation, le revendeur, l'etat
     * (actif / desactive), l'anomalie et les parametres de connexion
     * remontes par l'application mobile.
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
                    'anomalie' => $this->anomalieLabel($device->anomalie),
                    // Parametres de connexion (reglages de l'application mobile).
                    'db_path' => $device->db_path,
                    'ip' => $device->ip,
                    'synchronised_mode' => $device->synchronised_mode,
                    'type_logiciel' => $device->type_logiciel,
                    'safe_event_user' => $device->safe_event_user,
                    'safe_event_pass' => $device->safe_event_pass,
                    'use_safe_event' => $device->use_safe_event,
                ];
            })->values(),
        ]);
    }

    /**
     * Met a jour le champ ANOMALIE d'un device, identifie par son numero de
     * serie. Valeurs acceptees pour "anomalie" : "oui", "non", ou null/"-"
     * pour reinitialiser (device non encore verifie).
     */
    public function updateAnomalie(Request $request)
    {
        $request->validate([
            'serial_number' => ['required', 'string', 'max:100'],
            // "present" : la cle doit etre fournie ; "nullable" : null accepte.
            'anomalie' => ['present', 'nullable'],
        ]);

        $device = Device::where('device_id', $request->input('serial_number'))->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'error' => 'Device introuvable pour ce numéro de série.',
            ], 404);
        }

        $anomalie = $this->normalizeAnomalie($request->input('anomalie'));

        $device->update(['anomalie' => $anomalie]);

        return response()->json([
            'success' => true,
            'message' => 'Anomalie mise à jour.',
            'device' => [
                'serial_number' => $device->device_id,
                'anomalie' => $this->anomalieLabel($anomalie),
            ],
        ]);
    }

    /**
     * Convertit la valeur recue en booleen stockable.
     * true = OUI, false = NON, null = non encore verifie.
     */
    private function normalizeAnomalie(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null || $value === '' || $value === '-' || $value === '—') {
            return null;
        }

        $normalized = strtolower(trim((string) $value));

        if (in_array($normalized, ['oui', 'yes', 'true', 'vrai', '1'], true)) {
            return true;
        }

        if (in_array($normalized, ['non', 'no', 'false', 'faux', '0'], true)) {
            return false;
        }

        throw ValidationException::withMessages([
            'anomalie' => 'Valeur invalide. Accepté : "oui", "non", ou null/"-" pour réinitialiser.',
        ]);
    }

    /** Libelle d'affichage de l'anomalie : "oui", "non" ou "-". */
    private function anomalieLabel(?bool $anomalie): string
    {
        if ($anomalie === null) {
            return '-';
        }

        return $anomalie ? 'oui' : 'non';
    }
}
