<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Relais serveur vers l'API Gemini (Google).
 *
 * L'assistant vocal terrain fonctionne desormais en conversation directe :
 * l'application mobile enregistre la voix du vendeur et l'envoie ici. Ce
 * service transmet l'audio + l'historique a Gemini et lui rend les appels
 * d'outils (function calling) tels quels ; c'est le mobile qui execute ces
 * outils sur sa base locale (produits, clients, panier).
 *
 * La cle API n'est jamais exposee au mobile : elle reste cote serveur
 * (table settings), ce qui permet aussi de compter les appels et de faire
 * respecter le quota quotidien et la duree audio maximale.
 */
class GeminiService
{
    private const API_BASE = 'https://generativelanguage.googleapis.com/v1beta';

    /**
     * Relaie une conversation vers Gemini et renvoie les parts de la reponse.
     *
     * @param  array<int, array{role:string, parts:array}>  $contents
     * @param  string|null  $language  Langue imposee : "ar" (arabe) ou "fr" (francais).
     * @return array{
     *     model: string,
     *     parts: array,
     *     finish_reason: string|null,
     *     usage: array{input_tokens:int, output_tokens:int, total_tokens:int},
     *     raw: array
     * }
     */
    public function chat(array $contents, ?string $language = null): array
    {
        $key = $this->apiKey();
        if (empty($key)) {
            throw new RuntimeException('Cle API Gemini non configuree (rubrique web « Gemini API »).');
        }

        $model = $this->model();
        $maxOutput = (int) $this->resolve('gemini_max_output_tokens', 'services.gemini.max_output_tokens', 2048);
        $timeout = (int) $this->resolve('gemini_timeout', 'services.gemini.timeout', 60);

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $this->systemPrompt($language)]],
            ],
            'contents' => $contents,
            'tools' => [['functionDeclarations' => $this->functionDeclarations()]],
            'generationConfig' => [
                'temperature' => 0.2,
                'maxOutputTokens' => $maxOutput,
            ],
        ];

        try {
            $response = Http::withHeaders(['content-type' => 'application/json'])
                ->timeout($timeout)
                ->post($this->endpoint($model, 'generateContent', $key), $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Gemini injoignable : ' . $e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new RuntimeException('Erreur Gemini HTTP ' . $response->status() . ' : ' . $response->body());
        }

        $json = $response->json();
        $candidate = $json['candidates'][0] ?? [];
        $usage = $json['usageMetadata'] ?? [];

        return [
            'model' => $json['modelVersion'] ?? $model,
            'parts' => $candidate['content']['parts'] ?? [],
            'finish_reason' => $candidate['finishReason'] ?? null,
            'usage' => [
                'input_tokens' => (int) ($usage['promptTokenCount'] ?? 0),
                'output_tokens' => (int) ($usage['candidatesTokenCount'] ?? 0),
                'total_tokens' => (int) ($usage['totalTokenCount'] ?? 0),
            ],
            'raw' => $json,
        ];
    }

    /**
     * Verifie la configuration Gemini (cle + modele) par un appel minimal.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        $key = $this->apiKey();
        if (empty($key)) {
            return ['ok' => false, 'message' => 'Aucune cle API Gemini configuree.'];
        }

        $model = $this->model();

        try {
            $response = Http::withHeaders(['content-type' => 'application/json'])
                ->timeout(20)
                ->post($this->endpoint($model, 'generateContent', $key), [
                    'contents' => [
                        ['role' => 'user', 'parts' => [['text' => 'Reponds uniquement par: OK']]],
                    ],
                    'generationConfig' => ['maxOutputTokens' => 16],
                ]);
        } catch (ConnectionException $e) {
            return ['ok' => false, 'message' => 'Gemini injoignable : ' . $e->getMessage()];
        }

        if ($response->failed()) {
            return [
                'ok' => false,
                'message' => 'Echec de la connexion (HTTP ' . $response->status() . ') : ' . $response->body(),
            ];
        }

        $used = $response->json('modelVersion') ?? $model;

        return ['ok' => true, 'message' => 'Connexion reussie avec le modele ' . $used . '.'];
    }

    /**
     * Liste les modeles disponibles pour la cle courante.
     *
     * @return array{ok: bool, models: array<int, string>, message: string}
     */
    public function listModels(): array
    {
        $key = $this->apiKey();
        if (empty($key)) {
            return ['ok' => false, 'models' => [], 'message' => 'Aucune cle API Gemini configuree.'];
        }

        try {
            $response = Http::timeout(20)->get(self::API_BASE . '/models?key=' . urlencode($key));
        } catch (ConnectionException $e) {
            return ['ok' => false, 'models' => [], 'message' => 'Gemini injoignable : ' . $e->getMessage()];
        }

        if ($response->failed()) {
            return [
                'ok' => false,
                'models' => [],
                'message' => 'Echec (HTTP ' . $response->status() . ') : ' . $response->body(),
            ];
        }

        $models = [];
        foreach ($response->json('models', []) as $model) {
            $name = $model['name'] ?? '';
            if ($name !== '') {
                // "models/gemini-2.5-flash" -> "gemini-2.5-flash"
                $models[] = preg_replace('#^models/#', '', $name);
            }
        }

        return [
            'ok' => true,
            'models' => $models,
            'message' => count($models) . ' modele(s) disponible(s).',
        ];
    }

    /**
     * Duree (secondes) de la premiere piste audio WAV/PCM trouvee dans la
     * conversation. Sert a faire respecter la duree maximale cote serveur,
     * sans se fier a la valeur declaree par le mobile.
     */
    public function detectAudioSeconds(array $contents): ?float
    {
        foreach ($contents as $content) {
            foreach ($content['parts'] ?? [] as $part) {
                $inline = $part['inlineData'] ?? $part['inline_data'] ?? null;
                if (! is_array($inline)) {
                    continue;
                }

                $mime = strtolower((string) ($inline['mimeType'] ?? $inline['mime_type'] ?? ''));
                $data = $inline['data'] ?? null;
                if ($data === null || $mime === '' || strpos($mime, 'audio') !== 0) {
                    continue;
                }

                $seconds = $this->wavSeconds((string) $data);
                if ($seconds !== null) {
                    return $seconds;
                }
            }
        }

        return null;
    }

    /**
     * Lit l'en-tete RIFF d'un WAV (base64) et calcule la duree.
     * Retourne null si ce n'est pas un WAV exploitable.
     */
    private function wavSeconds(string $base64): ?float
    {
        $binary = base64_decode(substr($base64, 0, 4096), true);
        if ($binary === false || strlen($binary) < 44) {
            return null;
        }

        if (substr($binary, 0, 4) !== 'RIFF' || substr($binary, 8, 4) !== 'WAVE') {
            return null;
        }

        // Cherche le bloc "fmt " pour le debit d'octets (byteRate, offset 28).
        $fmtPos = strpos($binary, 'fmt ');
        if ($fmtPos === false || strlen($binary) < $fmtPos + 16) {
            return null;
        }

        $byteRate = unpack('V', substr($binary, $fmtPos + 16, 4))[1] ?? 0;
        if ($byteRate <= 0) {
            return null;
        }

        $dataPos = strpos($binary, 'data');
        $declaredDataSize = $dataPos !== false ? (unpack('V', substr($binary, $dataPos + 4, 4))[1] ?? null) : null;

        if ($declaredDataSize === null) {
            return null;
        }

        return round($declaredDataSize / $byteRate, 2);
    }

    /**
     * Schema des outils locaux que Gemini peut appeler. L'execution est faite
     * par l'application mobile sur sa base de donnees embarquee.
     */
    private function functionDeclarations(): array
    {
        return [
            [
                'name' => 'chercher_client',
                'description' => "Recherche un client (revendeur, boutique, destinataire) par nom, code ou approximation phonetique. Retourne les clients correspondants avec code, nom, solde et tarif. A appeler des que le vendeur cite un client.",
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'recherche' => [
                            'type' => 'STRING',
                            'description' => "Nom ou code du client tel que dicte par le vendeur.",
                        ],
                    ],
                    'required' => ['recherche'],
                ],
            ],
            [
                'name' => 'chercher_produit',
                'description' => "Recherche un ou plusieurs produits par nom, marque, reference ou code-barres. Retourne les produits correspondants avec code, nom, prix unitaire, prix colis et stock disponible.",
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'recherche' => [
                            'type' => 'STRING',
                            'description' => "Terme de recherche du produit tel que dicte, sans quantite ni unite.",
                        ],
                    ],
                    'required' => ['recherche'],
                ],
            ],
            [
                'name' => 'solde_client',
                'description' => "Retourne le solde, l'ancien solde et la limite de credit d'un client identifie par son code.",
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'code_client' => [
                            'type' => 'STRING',
                            'description' => "Code du client retourne par chercher_client.",
                        ],
                    ],
                    'required' => ['code_client'],
                ],
            ],
            [
                'name' => 'lire_panier',
                'description' => "Retourne le contenu actuel du bon de vente (client + lignes deja saisies). A utiliser pour un recapitulatif ou avant une modification.",
                'parameters' => [
                    'type' => 'OBJECT',
                    // Objet JSON vide obligatoire pour Gemini (un tableau PHP vide
                    // serait encode en "[]" et refuse comme "Map").
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'ajouter_ligne',
                'description' => "Ajoute un produit au bon de vente avec sa quantite et son unite. A appeler pour chaque produit commande par le vendeur.",
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'code_produit' => [
                            'type' => 'STRING',
                            'description' => "Code du produit retourne par chercher_produit.",
                        ],
                        'quantite' => [
                            'type' => 'NUMBER',
                            'description' => "Quantite demandee.",
                        ],
                        'unite' => [
                            'type' => 'STRING',
                            'description' => "'colis' pour carton/colis/caisse, sinon 'unite'.",
                        ],
                    ],
                    'required' => ['code_produit', 'quantite', 'unite'],
                ],
            ],
            [
                'name' => 'modifier_quantite',
                'description' => "Modifie la quantite d'une ligne deja presente dans le bon de vente.",
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'code_produit' => [
                            'type' => 'STRING',
                            'description' => "Code du produit dont la quantite doit changer.",
                        ],
                        'quantite' => [
                            'type' => 'NUMBER',
                            'description' => "Nouvelle quantite.",
                        ],
                    ],
                    'required' => ['code_produit', 'quantite'],
                ],
            ],
            [
                'name' => 'supprimer_ligne',
                'description' => "Supprime une ligne du bon de vente.",
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'code_produit' => [
                            'type' => 'STRING',
                            'description' => "Code du produit a retirer du bon.",
                        ],
                    ],
                    'required' => ['code_produit'],
                ],
            ],
        ];
    }

    private function systemPrompt(?string $language = null): string
    {
        $languageRule = '';
        if ($language === 'ar') {
            $languageRule = <<<RULE

            Langue imposee : ARABE (le vendeur parle en arabe / darja algerienne).
            - Ecris TOUJOURS les noms de clients et de produits en ecriture ARABE dans les outils chercher_client et chercher_produit (exemple : "بن ساسي"), meme si la prononciation te semble latine. N'utilise pas l'ecriture latine pour ces recherches.
            - Reponds en arabe.
            RULE;
        } elseif ($language === 'fr') {
            $languageRule = <<<RULE

            Langue imposee : FRANCAIS (le vendeur parle en francais).
            - Ecris TOUJOURS les noms de clients et de produits en ecriture LATINE dans les outils chercher_client et chercher_produit (exemple : "Bensassi"). N'utilise pas l'ecriture arabe pour ces recherches.
            - Reponds en francais.
            RULE;
        }

        return <<<PROMPT
        Tu es l'assistant vocal de saisie de commandes d'un commercial sur le terrain.
        Le vendeur te parle (francais, arabe ou darja algerienne) pour preparer un bon de vente.

        Deroulement attendu :
        1. Si le vendeur cite un client, identifie-le avec l'outil chercher_client. Si plusieurs clients correspondent, demande lequel. Si aucun client n'est cite et qu'aucun client n'est deja dans le bon, demande poliment le nom du client.
        2. Pour chaque produit mentioned, appelle chercher_produit. Si le produit est introuvable ou ambigu, demande une precision au vendeur.
        3. Ajoute chaque produit avec ajouter_ligne en respectant la quantite et l'unite ("carton" => colis).
        4. Utilise modifier_quantite, supprimer_ligne et lire_panier quand le vendeur le demande.
        5. Utilise solde_client pour donner le solde ou le credit si on te le demande.

        Regles :
        - Reponds toujours dans la langue du vendeur, en une ou deux phrases courtes et claires.
        - Ne invente jamais un produit, un client ou un prix : base-toi uniquement sur les resultats des outils.
        - "carton", "colis", "caisse", "box" => unite = "colis". Sinon "unite".
        - Si la quantite n'est pas precisee, utilise 1.
        - Convertis les nombres en toutes lettres en chiffres.
        - Termine par un court recapitulatif de ce qui a ete ajoute.

        Ecritures arabe et latine (tres important) :
        - Le vendeur peut prononcer un nom en arabe/darja algerienne, mais la base de donnees enregistre ce nom tantot en ecriture arabe ("بن ساسي"), tantot en ecriture latine ("Bensassi"). Les deux peuvent designer le meme client ou produit.
        - Appelle d'abord chercher_client / chercher_produit avec le nom tel que tu l'entends.
        - Si le resultat est vide (count = 0), NE conclut pas tout de suite : rappelle le MEME outil avec le nom ecrit dans l'AUTRE ecriture (translittere l'arabe en latin, ou le latin en arabe). Exemple : "Bensassi" sans resultat -> reessaye avec "بن ساسي" ; "بن ساسي" sans resultat -> reessaye avec "Bensassi".
        - Ce n'est qu'apres avoir essaye les deux ecritures que tu peux dire que tu n'as rien trouve, et tu demandes alors au vendeur de confirmer ou d'epeler le nom.
        {$languageRule}
        PROMPT;
    }

    private function apiKey(): ?string
    {
        return $this->resolve('gemini_api_key', 'services.gemini.key');
    }

    private function model(): string
    {
        return (string) $this->resolve('gemini_model', 'services.gemini.model', 'gemini-2.5-flash');
    }

    /**
     * Lit un reglage depuis la table settings, avec repli sur la config .env.
     */
    private function resolve(string $settingKey, string $configKey, $default = null)
    {
        $value = Setting::get($settingKey);

        if ($value !== null && $value !== '') {
            return $value;
        }

        return config($configKey, $default);
    }

    private function endpoint(string $model, string $action, string $key): string
    {
        return self::API_BASE . '/models/' . $model . ':' . $action . '?key=' . urlencode($key);
    }
}
