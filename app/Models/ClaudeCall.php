<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClaudeCall extends Model
{
    protected $fillable = [
        'device_id',
        'device_name',
        'revendeur',
        'model',
        'mode',
        'status',
        'http_status',
        'image_bytes',
        'input_tokens',
        'output_tokens',
        'items_count',
        'latency_ms',
        'error_message',
        'ip_address',
    ];

    protected $casts = [
        'http_status' => 'integer',
        'image_bytes' => 'integer',
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
        'items_count' => 'integer',
        'latency_ms' => 'integer',
    ];

    /** Modes d'appel et libelle affiche. */
    public const MODES = [
        'extract' => 'Extraction',
        'match' => 'Correspondance',
        'test' => 'Test',
    ];

    public function getModeLabelAttribute(): string
    {
        return self::MODES[$this->mode] ?? $this->mode;
    }

    /** Libelle du statut affiche dans la liste. */
    public function getStatusLabelAttribute(): string
    {
        return $this->status === 'success' ? 'Succès' : 'Erreur';
    }

    /** Enregistre un appel dans le journal. */
    public static function record(array $attributes): self
    {
        return static::create($attributes);
    }
}
