<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class ClaudeSetting extends Model
{
    public const DEFAULT_MODEL = 'claude-sonnet-4-5';

    protected $fillable = [
        'is_enabled',
        'api_key',
        'model',
        'max_tokens',
        'temperature',
        'system_prompt',
        'monthly_quota',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'max_tokens' => 'integer',
        'temperature' => 'float',
        'monthly_quota' => 'integer',
        'last_tested_at' => 'datetime',
    ];

    /**
     * Ligne unique de configuration (creee a la premiere consultation).
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'is_enabled' => false,
            'model' => config('services.anthropic.model', self::DEFAULT_MODEL),
            'max_tokens' => (int) config('services.anthropic.max_tokens', 4096),
            'temperature' => 0,
            'system_prompt' => self::defaultSystemPrompt(),
        ]);
    }

    /**
     * Cle API : celle enregistree depuis l'interface, sinon celle du .env.
     * La valeur en base est chiffree (voir accessor/mutator ci-dessous).
     */
    public function resolvedApiKey(): ?string
    {
        $key = null;

        try {
            $key = $this->api_key;
        } catch (DecryptException $e) {
            // Valeur en base non chiffree ou cle applicative changee : on ignore.
            $key = null;
        }

        if (! is_string($key) || trim($key) === '') {
            $key = config('services.anthropic.key');
        }

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    /** Indique si le service est pret a etre appele. */
    public function isReady(): bool
    {
        return $this->is_enabled && $this->resolvedApiKey() !== null;
    }

    /** Indique si une cle est deja enregistree (sans la reveler). */
    public function hasStoredKey(): bool
    {
        try {
            return is_string($this->api_key) && trim($this->api_key) !== '';
        } catch (DecryptException $e) {
            return false;
        }
    }

    /**
     * Version masquee de la cle enregistree, pour l'afficher dans le dashboard
     * (ex: sk-ant-api••••••••1234). Renvoie null si aucune cle lisible.
     */
    public function maskedApiKey(): ?string
    {
        try {
            $key = $this->api_key;
        } catch (DecryptException $e) {
            return null;
        }

        if (! is_string($key)) {
            return null;
        }

        $key = trim($key);

        if ($key === '') {
            return null;
        }

        if (strlen($key) <= 12) {
            return str_repeat('•', strlen($key));
        }

        return substr($key, 0, 8) . '••••••••' . substr($key, -4);
    }

    /** Chiffre la cle avant enregistrement. */
    public function setApiKeyAttribute($value): void
    {
        if ($value === null || trim((string) $value) === '') {
            return;
        }

        $this->attributes['api_key'] = Crypt::encryptString(trim((string) $value));
    }

    /**
     * Dechiffre la cle a la lecture : la valeur stockee en base est chiffree.
     * Sans cet accesseur, la valeur chiffree serait renvoyee telle quelle a
     * l'API Anthropic (erreur "invalid x-api-key").
     */
    public function getApiKeyAttribute($value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException $e) {
            return null;
        }
    }

    /** Consigne du systeme par defaut : regles d'extraction des factures. */
    public static function defaultSystemPrompt(): string
    {
        return implode("\n", [
            "Tu es un moteur d'extraction de factures et de bons d'achat (fournisseurs algeriens).",
            "Tu reponds UNIQUEMENT par un objet JSON valide, sans texte, sans commentaire et sans balises Markdown.",
            "",
            "Regles :",
            "- Le fournisseur a rechercher est le VENDEUR (emetteur de la facture), pas l'acheteur.",
            "- Les dates doivent etre au format JJ/MM/AAAA.",
            "- Les nombres utilisent le point comme separateur decimal (ex: 1250.50).",
            "- Si une information est absente ou illisible, retourne une chaine vide ou 0 (jamais null).",
            "- 'line_items' doit contenir une entree par ligne de produit detectee sur la facture.",
            "- 'codebarre' : code-barres ou code article imprime, sinon chaine vide.",
            "- 'tax_rate' : taux de TVA en pourcentage (ex: 19), sinon 0.",
            "",
            "Structure attendue :",
            '{"seller_name":"","seller_address":"","seller_tel":"","seller_nif":"","seller_rc":"","seller_ai":"","seller_nis":"",'
            .'"invoice_number":"","invoice_date":"","currency":"DA",'
            .'"subtotal":0,"tax_total":0,"total":0,'
            .'"line_items":[{"code":"","codebarre":"","description":"","quantity":0,"unit_price":0,"remise":0,"tax_rate":0,"line_total":0}]}',
        ]);
    }
}
