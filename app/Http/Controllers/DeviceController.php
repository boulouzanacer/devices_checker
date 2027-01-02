<?php

namespace App\Http\Controllers;

use App\Models\Alarm;
use App\Models\Device;
use App\Models\DeviceHistory;
use App\Models\Revendeur;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index(Request $request)
    {
        $query = Device::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('device_id', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($revendeur = $request->input('revendeur')) {
            $query->where('revendeur', $revendeur);
        }

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_blocked', false);
            } elseif ($status === 'blocked') {
                $query->where('is_blocked', true);
            }
        }

        if ($version = $request->input('version')) {
            $query->where('app_version', $version);
        }

        // Filtre de presence : en ligne / hors ligne.
        if ($presence = $request->input('presence')) {
            if ($presence === 'online') {
                $query->online();
            } elseif ($presence === 'offline') {
                $query->offline();
            }
        }

        if ($activation = $request->input('activation')) {
            if ($activation === 'active') {
                $query->activated();
            } elseif ($activation === 'absent') {
                $query->notActivated();
            }
        }

        // Filtre anomalie : oui / non / non verifie.
        if ($anomalie = $request->input('anomalie')) {
            if ($anomalie === 'oui') {
                $query->where('anomalie', true);
            } elseif ($anomalie === 'non') {
                $query->where('anomalie', false);
            } elseif ($anomalie === 'none') {
                $query->whereNull('anomalie');
            }
        }

        // Tri "online first" : les devices en ligne d'abord (0), puis les
        // hors ligne (1). A l'interieur de chaque groupe, le plus recent
        // (last_seen) en premier.
        $cutoff = now()->subMinutes(Device::ONLINE_WINDOW_MINUTES);
        $devices = $query
            ->orderByRaw(
                'CASE WHEN last_seen > ? AND (last_disconnect IS NULL OR last_disconnect < last_seen) THEN 0 ELSE 1 END',
                [$cutoff]
            )
            ->orderByDesc('last_seen')
            ->paginate(50)
            ->withQueryString();
        // Total des devices correspondant aux filtres actifs (et non le total global).
        $total = $devices->total();
        $revendeurs = Revendeur::orderBy('name')->pluck('name');
        $versions = Device::whereNotNull('app_version')
            ->where('app_version', '!=', '')
            ->distinct()
            ->orderByDesc('app_version')
            ->pluck('app_version');

        return view('devices.index', compact('devices', 'total', 'revendeurs', 'versions'));
    }

    public function create()
    {
        return view('devices.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:100', 'unique:devices,device_id'],
            'name' => ['nullable', 'string', 'max:100'],
            'revendeur' => ['nullable', 'string', 'max:100'],
        ]);

        $data['is_blocked'] = false;
        $data['first_seen'] = now();
        $data['last_seen'] = now();

        Device::create($data);
        $this->registerRevendeur($data['revendeur'] ?? null);

        DeviceHistory::record('registered', $data['device_id'], $data['name'] ?? null,
            $data['revendeur'] ?? null, 'Device ajouté depuis l\'interface.');

        return redirect()->route('devices.index')->with('success', 'Device ajouté.');
    }

    public function show(Device $device)
    {
        return view('devices.show', compact('device'));
    }

    public function edit(Device $device)
    {
        return view('devices.edit', compact('device'));
    }

    public function update(Request $request, Device $device)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'revendeur' => ['nullable', 'string', 'max:100'],
        ]);

        $device->update($data);
        $this->registerRevendeur($data['revendeur'] ?? null);

        DeviceHistory::record('updated', $device->device_id, $device->name,
            $device->revendeur, 'Device modifié depuis l\'interface.');

        return redirect()->route('devices.index')->with('success', 'Device mis à jour.');
    }

    public function destroy(Device $device)
    {
        // Un device bloque est en liste noire : il est protege et ne peut pas
        // etre supprime. Sinon, la suppression le re-enregistrerait
        // automatiquement comme actif au prochain lancement de l'app mobile.
        if ($device->is_blocked) {
            return back()->withErrors([
                'device' => 'Ce device est en liste noire (bloqué) : débloquez-le avant de le supprimer.',
            ]);
        }

        DeviceHistory::record('deleted', $device->device_id, $device->name,
            $device->revendeur, 'Device supprimé depuis l\'interface.');

        $device->delete();
        return redirect()->route('devices.index')->with('success', 'Device supprimé.');
    }

    public function toggleBlock(Device $device)
    {
        // Le blocage ne modifie pas la presence (last_seen / last_disconnect) :
        // le statut Online/Offline doit refleter uniquement l'etat reel de
        // l'application mobile, independamment du fait que le device soit bloque.
        $device->update([
            'is_blocked' => !$device->is_blocked,
        ]);

        if ($device->is_blocked) {
            DeviceHistory::record('blocked', $device->device_id, $device->name,
                $device->revendeur, 'Device bloqué depuis l\'interface.');

            return back()->with('success', 'Device bloqué.');
        }

        DeviceHistory::record('unblocked', $device->device_id, $device->name,
            $device->revendeur, 'Device débloqué depuis l\'interface.');

        // Le device est debloque : la tache de blocage (alarme) n'a plus lieu
        // d'etre, on la supprime si elle existe.
        $alarmRemoved = Alarm::where('serial_number', $device->device_id)->delete() > 0;

        return back()->with('success', $alarmRemoved
            ? 'Device débloqué. L\'alarme de blocage associée a été supprimée.'
            : 'Device débloqué.');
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
