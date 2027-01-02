<?php

namespace App\Http\Controllers;

use App\Models\Alarm;
use App\Models\Device;
use App\Models\DeviceHistory;
use App\Models\Notification;
use App\Models\Revendeur;
use Illuminate\Http\Request;

class AlarmController extends Controller
{
    /**
     * Rubrique Alarme : taches de blocage creees par numero de serie.
     *
     * Le device est bloque immediatement s'il existe deja, sinon il sera
     * bloque automatiquement a sa premiere connexion (voir DeviceCheckController).
     */
    public function index(Request $request)
    {
        $query = Alarm::query()->with('user');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('serial_number', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhere('revendeur', 'like', "%{$search}%");
            });
        }

        $alarms = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $total = Alarm::count();
        $revendeurs = Revendeur::orderBy('name')->pluck('name');

        // Devices correspondant aux numeros de serie de la page courante
        // (pour afficher le nom du device quand il est deja connu).
        $devices = Device::whereIn('device_id', $alarms->pluck('serial_number'))
            ->get()
            ->keyBy('device_id');

        return view('alarms.index', compact('alarms', 'total', 'revendeurs', 'devices'));
    }

    /**
     * Cree une alarme (tache de blocage) pour un numero de serie.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'serial_number' => ['required', 'string', 'max:100', 'unique:alarms,serial_number'],
            'note' => ['nullable', 'string', 'max:1000'],
            'revendeur' => ['nullable', 'string', 'max:100'],
        ]);

        $data['user_id'] = auth()->id();
        $data['is_applied'] = false;

        $alarm = Alarm::create($data);

        // Blocage immediat si le device est deja enregistre.
        $device = Device::where('device_id', $data['serial_number'])->first();
        $blockedNow = false;

        if ($device) {
            $alarm->update(['is_applied' => true, 'blocked_at' => now()]);

            if (! $device->is_blocked) {
                $device->update(['is_blocked' => true]);
                DeviceHistory::record('blocked', $device->device_id, $device->name,
                    $device->revendeur, 'Device bloqué par une alarme.', $request->ip());
                Notification::alarmBlocked($device, 'Alarme créée depuis l\'interface.');
            }

            $blockedNow = true;
        }

        $message = $blockedNow
            ? 'Alarme créée : le device '.$data['serial_number'].' a été bloqué (liste noire).'
            : 'Alarme créée : le device '.$data['serial_number'].' sera bloqué dès sa première connexion.';

        return redirect()->route('alarms.index')->with('success', $message);
    }

    /**
     * Supprime une alarme. Le device associe est retire de la liste noire.
     */
    public function destroy(Alarm $alarm)
    {
        $device = Device::where('device_id', $alarm->serial_number)->first();

        if ($device && $device->is_blocked) {
            $device->update(['is_blocked' => false]);
            DeviceHistory::record('unblocked', $device->device_id, $device->name,
                $device->revendeur, 'Device débloqué (alarme supprimée).');
        }

        $alarm->delete();

        return redirect()->route('alarms.index')->with('success', 'Alarme supprimée.');
    }
}
