<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'serial_number',
        'title',
        'message',
        'data',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
    ];

    /**
     * Une notification est "non lue" tant que read_at est null.
     */
    public function getIsUnreadAttribute(): bool
    {
        return $this->read_at === null;
    }

    /**
     * Notification : un device a ete bloque par une alarme.
     */
    public static function alarmBlocked(Device $device, ?string $reason = null): self
    {
        $label = $device->name ?: $device->device_id;

        return static::create([
            'type' => 'alarm_blocked',
            'serial_number' => $device->device_id,
            'title' => 'Device bloqué par une alarme',
            'message' => 'Le device '.$label.' ('.$device->device_id.') a été bloqué'
                .($device->revendeur ? ' — revendeur : '.$device->revendeur : '').'.',
            'data' => [
                'device_name' => $device->name,
                'revendeur' => $device->revendeur,
                'reason' => $reason,
            ],
        ]);
    }
}
