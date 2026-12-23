<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Trace d'un appel a l'API Gemini effectue depuis un appareil.
 *
 * Sert a compter, par numero de serie (device_id), les appels de la
 * journee (quota) et la duree d'audio consommee.
 */
class GeminiCall extends Model
{
    protected $fillable = [
        'device_id',
        'revendeur',
        'action',
        'model',
        'audio_seconds',
        'turns_count',
        'items_count',
        'input_summary',
        'output_json',
        'tokens_input',
        'tokens_output',
        'tokens_total',
        'duration_ms',
        'status',
        'error_message',
    ];

    protected $casts = [
        'audio_seconds' => 'float',
        'turns_count' => 'integer',
        'items_count' => 'integer',
        'tokens_input' => 'integer',
        'tokens_output' => 'integer',
        'tokens_total' => 'integer',
        'duration_ms' => 'integer',
    ];

    public function isError(): bool
    {
        return $this->status === 'error';
    }
}
