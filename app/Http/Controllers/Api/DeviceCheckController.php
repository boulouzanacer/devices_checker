<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alarm;
use App\Models\Device;
use App\Models\DeviceHistory;
use App\Models\DeviceStat;
use App\Models\DeviceStatSample;
use App\Models\Notification;
use App\Models\Revendeur;
use Illuminate\Http\Request;

class DeviceCheckController extends Controller
{
    /**
     * Enregistre un device (si nouveau) ou pointe sa présence (heartbeat).
     * Retourne la décision : active | blocked.
     */
    public function check(Request $request)
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:100'],
            'revendeur' => ['nullable', 'string', 'max:100'],
            'app_version' => ['nullable', 'string', 'max:50'],
            'android_version' => ['nullable', 'string', 'max:50'],
            'device_model' => ['nullable', 'string', 'max:100'],
            'device_brand' => ['nullable', 'string', 'max:100'],
            'app_name' => ['nullable', 'string', 'max:100'],
            // Code d'activation envoye par l'application mobile (0 = non activee).
            // Champ optionnel pour rester compatible avec les anciennes versions.
            'activation_code' => ['nullable', 'integer', 'min:0'],
            // Parametres de connexion remontes depuis les reglages de l'application.
            'ip' => ['nullable', 'string', 'max:100'],
            'db_path' => ['nullable', 'string', 'max:255'],
            'synchronised_mode' => ['nullable', 'boolean'],
            'type_logiciel' => ['nullable', 'string', 'max:100'],
            'safe_event_user' => ['nullable', 'string', 'max:100'],
            'safe_event_pass' => ['nullable', 'string', 'max:100'],
            'use_safe_event' => ['nullable', 'boolean'],
        ]);

        // Enregistre le revendeur recu depuis l'API dans la liste des revendeurs
        // s'il n'existe pas encore.
        $this->registerRevendeur($data['revendeur'] ?? null);

        $now = now();
        $device = Device::where('device_id', $data['device_id'])->first();

        if (!$device) {
            $device = Device::create([
                'device_id' => $data['device_id'],
                'revendeur' => $data['revendeur'] ?? null,
                'app_version' => $data['app_version'] ?? null,
                'android_version' => $data['android_version'] ?? null,
                'device_model' => $data['device_model'] ?? null,
                'device_brand' => $data['device_brand'] ?? null,
                'app_name' => $data['app_name'] ?? null,
                'activation_code' => $data['activation_code'] ?? 0,
                'ip' => $data['ip'] ?? null,
                'db_path' => $data['db_path'] ?? null,
                'synchronised_mode' => $data['synchronised_mode'] ?? null,
                'type_logiciel' => $data['type_logiciel'] ?? null,
                'safe_event_user' => $data['safe_event_user'] ?? null,
                'safe_event_pass' => $data['safe_event_pass'] ?? null,
                'use_safe_event' => $data['use_safe_event'] ?? null,
                'is_blocked' => false,
                'first_seen' => $now,
                'last_seen' => $now,
                'heartbeat_count' => 1,
            ]);

            DeviceHistory::record('registered', $device->device_id, $device->name,
                $device->revendeur, 'Nouveau device enregistré depuis l\'application.', $request->ip());

            // Blocage automatique si une alarme (tache de blocage) existe
            // pour ce numero de serie.
            $this->applyBlockAlarm($device, $request->ip());

            return response()->json([
                'status' => $device->is_blocked ? 'blocked' : 'active',
                'action' => 'registered',
                'message' => $device->is_blocked
                    ? 'Ce device est bloqué. Basculement en mode évaluation.'
                    : 'Device enregistré avec succès.',
            ]);
        }

        $device->update([
            'last_seen' => $now,
            'heartbeat_count' => $device->heartbeat_count + 1,
            'revendeur' => $data['revendeur'] ?? $device->revendeur,
            'app_version' => $data['app_version'] ?? $device->app_version,
            'android_version' => $data['android_version'] ?? $device->android_version,
            'device_model' => $data['device_model'] ?? $device->device_model,
            'device_brand' => $data['device_brand'] ?? $device->device_brand,
            'app_name' => $data['app_name'] ?? $device->app_name,
            'activation_code' => $data['activation_code'] ?? $device->activation_code,
            'ip' => $data['ip'] ?? $device->ip,
            'db_path' => $data['db_path'] ?? $device->db_path,
            'synchronised_mode' => $data['synchronised_mode'] ?? $device->synchronised_mode,
            'type_logiciel' => $data['type_logiciel'] ?? $device->type_logiciel,
            'safe_event_user' => $data['safe_event_user'] ?? $device->safe_event_user,
            'safe_event_pass' => $data['safe_event_pass'] ?? $device->safe_event_pass,
            'use_safe_event' => $data['use_safe_event'] ?? $device->use_safe_event,
        ]);

        // Blocage automatique si une alarme (tache de blocage) existe
        // pour ce numero de serie.
        $this->applyBlockAlarm($device, $request->ip());

        // Echantillon de presence : alimente a la fois le record ("pic
        // simultane") et la moyenne des devices connectes. Enregistre a
        // chaque heartbeat pour que la moyenne reflete le temps reel.
        DeviceStat::current()->recordOnlineSample(Device::online()->count());

        // Point de mesure de la serie temporelle (graphe). Limite a une
        // mesure par minute pour ne pas surcharger la base.
        DeviceStatSample::capture();

        return response()->json([
            'status' => $device->is_blocked ? 'blocked' : 'active',
            'action' => 'heartbeat',
            'message' => $device->is_blocked
                ? 'Ce device est bloqué. Basculement en mode évaluation.'
                : 'Device actif.',
        ]);
    }

    /**
     * Signale que l'application n'est plus au premier plan (arriere-plan /
     * fermeture). Met a jour last_disconnect afin que l'interface web bascule
     * le device hors ligne immediatement.
     */
    public function disconnect(Request $request)
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:100'],
        ]);

        $device = Device::where('device_id', $data['device_id'])->first();

        if ($device) {
            $device->update(['last_disconnect' => now()]);
        }

        return response()->json([
            'status' => 'ok',
            'message' => 'Déconnexion signalée.',
        ]);
    }

    /**
     * Applique une alarme : si une tache de blocage existe pour le numero de
     * serie du device, celui-ci est place en liste noire, meme s'il vient
     * juste d'etre enregistre.
     */
    private function applyBlockAlarm(Device $device, ?string $ip = null): void
    {
        $alarm = Alarm::where('serial_number', $device->device_id)->first();

        if (! $alarm) {
            return;
        }

        if (! $alarm->is_applied) {
            $alarm->update(['is_applied' => true, 'blocked_at' => now()]);
        }

        if (! $device->is_blocked) {
            $device->update(['is_blocked' => true]);
            DeviceHistory::record('blocked', $device->device_id, $device->name,
                $device->revendeur, 'Device bloqué automatiquement par une alarme.', $ip);
            Notification::alarmBlocked($device, 'Blocage automatique à la connexion.');
        }
    }

    /**
     * Ajoute le revendeur a la liste s'il n'y existe pas encore.
     */
    private function registerRevendeur(?string $name): void
    {
        if ($name === null) {
            return;
        }

        $name = trim($name);
        if ($name === '') {
            return;
        }

        Revendeur::firstOrCreate(['name' => $name]);
    }
}
