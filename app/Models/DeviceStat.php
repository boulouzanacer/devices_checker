<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceStat extends Model
{
    use HasFactory;

    protected $fillable = [
        'peak_online',
        'peak_online_at',
    ];

    protected $casts = [
        'peak_online' => 'integer',
        'peak_online_at' => 'datetime',
    ];

    /**
     * Ligne unique de statistiques (id = 1). Elle est creee automatiquement
     * au premier appel si elle n'existe pas encore.
     */
    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }

    /**
     * Met a jour le record de connexions simultanees si le nombre courant
     * depasse l'ancien pic. Retourne true si un nouveau record est enregistre.
     */
    public function recordOnlinePeak(int $onlineCount): bool
    {
        if ($onlineCount <= $this->peak_online) {
            return false;
        }

        $this->update([
            'peak_online' => $onlineCount,
            'peak_online_at' => now(),
        ]);

        return true;
    }
}
