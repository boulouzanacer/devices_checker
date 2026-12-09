<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceStatSample extends Model
{
    use HasFactory;

    /** Intervalle minimal entre deux mesures (en secondes). */
    public const INTERVAL_SECONDS = 60;

    protected $fillable = [
        'online',
        'active',
        'absent',
        'captured_at',
    ];

    protected $casts = [
        'online' => 'integer',
        'active' => 'integer',
        'absent' => 'integer',
        'captured_at' => 'datetime',
    ];

    /**
     * Enregistre un point de mesure si l'intervalle minimal est ecoule.
     * Appelee a chaque heartbeat : les mesures restent ainsi regulieres
     * (une ligne par minute au maximum) sans surcharger la base.
     */
    public static function capture(int $intervalSeconds = self::INTERVAL_SECONDS): void
    {
        $last = static::orderByDesc('captured_at')->first();

        if ($last && $last->captured_at->greaterThan(now()->subSeconds($intervalSeconds))) {
            return;
        }

        static::create([
            'online' => Device::online()->count(),
            'active' => Device::activated()->count(),
            'absent' => Device::notActivated()->count(),
            'captured_at' => now(),
        ]);
    }
}
