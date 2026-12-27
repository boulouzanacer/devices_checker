<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'name',
        'revendeur',
        'is_blocked',
        'first_seen',
        'last_seen',
        'last_disconnect',
        'heartbeat_count',
        'app_version',
        'android_version',
        'device_model',
        'device_brand',
        'app_name',
        'activation_code',
        'anomalie',
        'ip',
        'db_path',
        'synchronised_mode',
        'type_logiciel',
        'safe_event_user',
        'safe_event_pass',
        'use_safe_event',
    ];

    protected $casts = [
        'is_blocked' => 'boolean',
        'first_seen' => 'datetime',
        'last_seen' => 'datetime',
        'last_disconnect' => 'datetime',
        'heartbeat_count' => 'integer',
        'activation_code' => 'integer',
        'anomalie' => 'boolean',
        'synchronised_mode' => 'boolean',
        'use_safe_event' => 'boolean',
    ];

    /**
     * Delai (en minutes) au-dela duquel un device est considere hors ligne.
     * Aligne sur le heartbeat mobile (45 s) : la marge de 1 min evite tout
     * clignotement entre deux heartbeats.
     */
    public const ONLINE_WINDOW_MINUTES = 1;

    /**
     * Device "en ligne" si :
     *  - son dernier contact (last_seen) date de moins de ONLINE_WINDOW_MINUTES, ET
     *  - aucun signal de sortie (last_disconnect) n'est posterieur a ce dernier
     *    contact : dans ce cas l'application a signale son arret et le device est
     *    bascule hors ligne immediatement.
     */
    public function getIsOnlineAttribute(): bool
    {
        if ($this->last_seen === null) {
            return false;
        }

        if ($this->last_disconnect !== null
            && $this->last_disconnect->greaterThanOrEqualTo($this->last_seen)) {
            return false;
        }

        return $this->last_seen->greaterThan(now()->subMinutes(self::ONLINE_WINDOW_MINUTES));
    }

    public function scopeBlocked($query)
    {
        return $query->where('is_blocked', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_blocked', false);
    }

    /**
     * Devices actives (code d'activation renseigne).
     */
    public function scopeActivated($query)
    {
        return $query->where('activation_code', '>', 0);
    }

    /**
     * Devices non actives ("Absent" : aucun code d'activation).
     */
    public function scopeNotActivated($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('activation_code')->orWhere('activation_code', 0);
        });
    }

    /**
     * Devices actuellement en ligne. Meme logique que l'accesseur is_online,
     * mais exprimee en SQL pour permettre le filtrage et le comptage.
     */
    public function scopeOnline($query)
    {
        $cutoff = now()->subMinutes(self::ONLINE_WINDOW_MINUTES);

        return $query->whereNotNull('last_seen')
            ->where('last_seen', '>', $cutoff)
            ->where(function ($q) {
                $q->whereNull('last_disconnect')
                    ->orWhereColumn('last_disconnect', '<', 'last_seen');
            });
    }

    /**
     * Complement exact du scope online (devices hors ligne).
     */
    public function scopeOffline($query)
    {
        $cutoff = now()->subMinutes(self::ONLINE_WINDOW_MINUTES);

        return $query->where(function ($q) use ($cutoff) {
            $q->whereNull('last_seen')
                ->orWhere('last_seen', '<=', $cutoff)
                ->orWhere(function ($q2) {
                    $q2->whereNotNull('last_disconnect')
                        ->whereColumn('last_disconnect', '>=', 'last_seen');
                });
        });
    }
}
