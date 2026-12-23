<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Trace d'un appel a l'API Claude effectue depuis un appareil.
 *
 * Permet de savoir, par numero de serie (device_id), combien d'appels
 * Claude ont ete effectues et avec quel resultat.
 */
class ClaudeCall extends Model
{
    protected $fillable = [
        'device_id',
        'revendeur',
        'action',
        'model',
        'input_text',
        'output_json',
        'items_count',
        'tokens_input',
        'tokens_output',
        'tokens_total',
        'duration_ms',
        'status',
        'error_message',
    ];

    protected $casts = [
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
