<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alarm;
use App\Models\Device;
use App\Models\DeviceHistory;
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
     * Bloque ou debloque un device, identifie par son numero de serie.
     *
     * Corps attendu :
     *   - serial_number : numero de serie du device (requis)
     *   - action : "block" ou "unblock" (alias acceptes, cf. normalizeAction)
     *
     * Le blocage place le device en liste noire (mode evaluation cote mobile).
     * Le deblocage retire le device de la liste noire et supprime l'alarme de
     * blocage associee si elle existe.
     */
    public function block(Request $request)
    {
        $request->validate([
            'serial_number' => ['required', 'string', 'max:100'],
            'action' => ['required', 'string'],
        ]);

        $device = Device::where('device_id', $request->input('serial_number'))->first();

        if (! $device) {
            return response()->json([
                'success' => false,
                'error' => 'Device introuvable pour ce numéro de série.',
            ], 404);
        }

        $block = $this->normalizeAction($request->input('action'));

        if ($block) {
            if (! $device->is_blocked) {
                $device->update(['is_blocked' => true]);
                DeviceHistory::record('blocked', $device->device_id, $device->name,
                    $device->revendeur, 'Device bloqué depuis l\'API.');
            }

            return response()->json([
                'success' => true,
                'message' => 'Device bloqué.',
                'device' => [
                    'serial_number' => $device->device_id,
                    'blocked' => true,
                    'enabled' => false,
                ],
            ]);
        }

        // Deblocage : retire le device de la liste noire et supprime l'alarme
        // de blocage associee si elle existe.
        $wasBlocked = $device->is_blocked;
        $device->update(['is_blocked' => false]);

        if ($wasBlocked) {
            DeviceHistory::record('unblocked', $device->device_id, $device->name,
                $device->revendeur, 'Device débloqué depuis l\'API.');
        }

        $alarmRemoved = Alarm::where('serial_number', $device->device_id)->delete() > 0;

        return response()->json([
            'success' => true,
            'message' => $alarmRemoved
                ? 'Device débloqué. L\'alarme de blocage associée a été supprimée.'
                : 'Device débloqué.',
            'device' => [
                'serial_number' => $device->device_id,
                'blocked' => false,
                'enabled' => true,
            ],
        ]);
    }

    /**
     * Convertit l'action recue en booleen : true = bloquer, false = debloquer.
     */
    private function normalizeAction(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) $value));

        if (in_array($normalized, ['block', 'bloquer', 'bloque', 'bloqué', 'lock', '1', 'true', 'oui', 'yes'], true)) {
            return true;
        }

        if (in_array($normalized, ['unblock', 'debloquer', 'débloquer', 'debloque', 'débloqué', 'unlock', '0', 'false', 'non', 'no'], true)) {
            return false;
        }

        throw ValidationException::withMessages([
            'action' => 'Valeur invalide. Accepté : "block" ou "unblock".',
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
