<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Reglage applicatif cle/valeur.
 *
 * Petite surcouche de stockage pour les parametres modifiables depuis
 * l'interface web (ex : configuration Claude). Un cache en memoire evite
 * de relire la table plusieurs fois par requete.
 */
class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    /** Cache memoire de tous les reglages (cle => valeur). */
    protected static ?array $cache = null;

    /**
     * Lit un reglage. Renvoie $default si absent ou vide.
     */
    public static function get(string $key, $default = null)
    {
        $all = static::allCached();

        if (! array_key_exists($key, $all)) {
            return $default;
        }

        $value = $all[$key];

        return ($value === null || $value === '') ? $default : $value;
    }

    /**
     * Ecrit (cree ou met a jour) un reglage.
     */
    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        static::$cache = null;
    }

    /**
     * Supprime un reglage.
     */
    public static function forget(string $key): void
    {
        static::query()->where('key', $key)->delete();
        static::$cache = null;
    }

    private static function allCached(): array
    {
        if (static::$cache === null) {
            static::$cache = static::query()->pluck('value', 'key')->toArray();
        }

        return static::$cache;
    }
}
