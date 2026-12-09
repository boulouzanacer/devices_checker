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
        'online_samples_sum',
        'online_samples_count',
    ];

    protected $casts = [
        'peak_online' => 'integer',
        'peak_online_at' => 'datetime',
        'online_samples_sum' => 'integer',
        'online_samples_count' => 'integer',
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
     * Enregistre un nouvel echantillon du nombre de devices connectes :
     *  - met a jour le record (pic) si le nombre courant le depasse,
     *  - alimente la moyenne (somme + compteur d'echantillons).
     */
    public function recordOnlineSample(int $onlineCount): void
    {
        $updates = [
            'online_samples_sum' => $this->online_samples_sum + $onlineCount,
            'online_samples_count' => $this->online_samples_count + 1,
        ];

        if ($onlineCount > $this->peak_online) {
            $updates['peak_online'] = $onlineCount;
            $updates['peak_online_at'] = now();
        }

        $this->update($updates);
    }

    /**
     * Nombre moyen de devices connectes (arrondi a une decimale).
     */
    public function getAverageOnlineAttribute(): float
    {
        if ($this->online_samples_count === 0) {
            return 0.0;
        }

        return round($this->online_samples_sum / $this->online_samples_count, 1);
    }
}
