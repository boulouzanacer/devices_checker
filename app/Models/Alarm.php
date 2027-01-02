<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alarm extends Model
{
    use HasFactory;

    protected $fillable = [
        'serial_number',
        'note',
        'revendeur',
        'user_id',
        'is_applied',
        'blocked_at',
    ];

    protected $casts = [
        'is_applied' => 'boolean',
        'blocked_at' => 'datetime',
    ];

    /**
     * Utilisateur ayant cree l'alarme.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Device correspondant au numero de serie de l'alarme (peut etre absent
     * tant que le device ne s'est pas encore connecte).
     */
    public function device()
    {
        return $this->hasOne(Device::class, 'device_id', 'serial_number');
    }
}
