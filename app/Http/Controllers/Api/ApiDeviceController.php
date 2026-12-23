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
     * Seuls les devices "a verifier" sont retournes : ceux dont l'anomalie n'a
     * pas encore ete renseignee (anomalie nulle) ET qui possedent un code
     * d'activation.
     *
     * Retourne pour chaque device : le numero de serie, l'application,
     * l'activation, le revendeur, l'etat (actif / desactive) et l'anomalie.
     */
    public function index(Request $request)
    {
        $devices = Device::whereNull('anomalie')
            ->activated()
            ->orderByDesc('last_seen')
            ->get();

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
