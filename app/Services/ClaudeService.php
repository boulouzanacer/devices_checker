<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Appel de l'API Claude (Anthropic) cote serveur.
 *
 * Role : transformer une phrase dictee par le vendeur (« 3 cartons d'eau
 * Ifri et 2 Coca ») en lignes de commande structurees exploitables par
 * l'application mobile.
 *
 * La reconnaissance vocale est faite sur l'appareil : cette classe ne
 * traite que du texte. La cle API n'est jamais exposee au mobile.
 */
class ClaudeService
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';
    private const MODELS_URL = 'https://api.anthropic.com/v1/models';
    private const API_VERSION = '2023-06-01';
    private const TOOL_NAME = 'submit_order_lines';

    /**
     * Structure une demande en langage naturel en lignes de commande.
     *
     * @return array{
     *     model: string,
     *     client_name: string,
     *     lines: array<int, array{product_query: string, quantity: float, unit: string}>,
     *     notes: string|null,
     *     usage: array{input_tokens:int, output_tokens:int, total_tokens:int},
     *     raw: array
     * }
     */
    public function interpretOrder(string $text, string $locale = 'fr'): array
    {
        $key = $this->resolve('anthropic_api_key', 'services.anthropic.key');
        if (empty($key)) {
            throw new RuntimeException('Cle API Claude non configuree (rubrique web « Claude API »).');
        }

        $model = $this->resolve('anthropic_model', 'services.anthropic.model');
        $maxTokens = (int) $this->resolve('anthropic_max_tokens', 'services.anthropic.max_tokens', 1024);
        $timeout = (int) $this->resolve('anthropic_timeout', 'services.anthropic.timeout', 30);

        $payload = [
            'model' => $model,
            'max_tokens' => $maxTokens,
            'system' => $this->systemPrompt($locale),
            'messages' => [
                ['role' => 'user', 'content' => $this->userPrompt($text)],
            ],
            'tools' => [$this->toolDefinition()],
            // Force Claude a repondre uniquement via l'outil (sortie structuree).
            'tool_choice' => ['type' => 'tool', 'name' => self::TOOL_NAME],
        ];

        try {
            $response = Http::withHeaders([
                'x-api-key' => $key,
                'anthropic-version' => self::API_VERSION,
                'content-type' => 'application/json',
            ])
                ->timeout($timeout)
                ->retry(2, 300, throw: false)
                ->post(self::API_URL, $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Claude injoignable : ' . $e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new RuntimeException(
                'Erreur Claude HTTP ' . $response->status() . ' : ' . $response->body()
            );
        }

        $json = $response->json();
        $lines = $this->extractToolInput($json);

        $usage = $json['usage'] ?? [];

        return [
            'model' => $json['model'] ?? $model,
            'client_name' => trim((string) ($lines['client_name'] ?? '')),
            'lines' => $lines['lines'] ?? [],
            'notes' => $lines['notes'] ?? null,
            'usage' => [
                'input_tokens' => (int) ($usage['input_tokens'] ?? 0),
                'output_tokens' => (int) ($usage['output_tokens'] ?? 0),
                'total_tokens' => (int) (($usage['input_tokens'] ?? 0) + ($usage['output_tokens'] ?? 0)),
            ],
            'raw' => $json,
        ];
    }

    /**
     * Verifie que la configuration Claude est valide (cle + modele) par un
     * appel minimal. Utilise par le bouton « Tester la connexion » de la
     * rubrique web « Claude API ».
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        $key = $this->resolve('anthropic_api_key', 'services.anthropic.key');
        if (empty($key)) {
            return ['ok' => false, 'message' => 'Aucune cle API Claude configuree.'];
        }

        $model = $this->resolve('anthropic_model', 'services.anthropic.model');

        try {
            $response = Http::withHeaders([
                'x-api-key' => $key,
                'anthropic-version' => self::API_VERSION,
                'content-type' => 'application/json',
            ])
                ->timeout(15)
                ->post(self::API_URL, [
                    'model' => $model,
                    'max_tokens' => 16,
                    'messages' => [
                        ['role' => 'user', 'content' => 'Reponds uniquement par: OK'],
                    ],
                ]);
        } catch (ConnectionException $e) {
            return ['ok' => false, 'message' => 'Claude injoignable : ' . $e->getMessage()];
        }

        if ($response->failed()) {
            return [
                'ok' => false,
                'message' => 'Echec de la connexion (HTTP ' . $response->status() . ') : ' . $response->body(),
            ];
        }

        $usedModel = $response->json('model') ?? $model;

        return ['ok' => true, 'message' => 'Connexion reussie avec le modele ' . $usedModel . '.'];
    }

    /**
     * Liste les modeles disponibles pour la cle courante (endpoint /v1/models).
     * Permet a la rubrique web « Claude API » de proposer les identifiants
     * a jour (les anciens modeles finissent par etre retires).
     *
     * @return array{ok: bool, models: array<int, string>, message: string}
     */
    public function listModels(): array
    {
        $key = $this->resolve('anthropic_api_key', 'services.anthropic.key');
        if (empty($key)) {
            return ['ok' => false, 'models' => [], 'message' => 'Aucune cle API Claude configuree.'];
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $key,
                'anthropic-version' => self::API_VERSION,
            ])
                ->timeout(15)
                ->get(self::MODELS_URL, ['limit' => 100]);
        } catch (ConnectionException $e) {
            return ['ok' => false, 'models' => [], 'message' => 'Claude injoignable : ' . $e->getMessage()];
        }

        if ($response->failed()) {
            return [
                'ok' => false,
                'models' => [],
                'message' => 'Echec (HTTP ' . $response->status() . ') : ' . $response->body(),
            ];
        }

        $models = [];
        foreach ($response->json('data', []) as $model) {
            if (! empty($model['id'])) {
                $models[] = $model['id'];
            }
        }

        return [
            'ok' => true,
            'models' => $models,
            'message' => count($models) . ' modele(s) disponible(s).',
        ];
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

    /**
     * Recupere l'objet renvoye par Claude via l'outil force.
     */
    private function extractToolInput(array $json): array
    {
        foreach ($json['content'] ?? [] as $block) {
            if (($block['type'] ?? null) === 'tool_use' && ($block['name'] ?? null) === self::TOOL_NAME) {
                return is_array($block['input'] ?? null) ? $block['input'] : [];
            }
        }

        throw new RuntimeException('Reponse Claude inattendue : aucun resultat structure.');
    }

    /**
     * Description de l'outil : schema de sortie impose a Claude.
     */
    private function toolDefinition(): array
    {
        return [
            'name' => self::TOOL_NAME,
            'description' => "Enregistre les lignes de commande/devis extraites de la demande orale du vendeur.",
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'client_name' => [
                        'type' => 'string',
                        'description' => "Nom (ou code) du client / revendeur / destinataire mentionne dans la dictee. Chaine vide si le vendeur ne cite aucun client.",
                    ],
                    'lines' => [
                        'type' => 'array',
                        'description' => 'Liste des produits demandes, dans l\'ordre mentionne.',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'product_query' => [
                                    'type' => 'string',
                                    'description' => "Terme de recherche du produit tel que dicte (nom, marque, reference ou code-barres), sans quantite.",
                                ],
                                'quantity' => [
                                    'type' => 'number',
                                    'description' => "Quantite demandee. Vaut 1 si aucune quantite n'est precisee.",
                                ],
                                'unit' => [
                                    'type' => 'string',
                                    'enum' => ['unite', 'colis'],
                                    'description' => "'colis' si le vendeur parle de carton/colis/caisse, sinon 'unite'.",
                                ],
                            ],
                            'required' => ['product_query', 'quantity', 'unit'],
                        ],
                    ],
                    'notes' => [
                        'type' => 'string',
                        'description' => 'Information complementaire (remise, observation, precision) ou chaine vide.',
                    ],
                ],
                'required' => ['client_name', 'lines'],
            ],
        ];
    }

    private function systemPrompt(string $locale): string
    {
        $language = $locale === 'ar' ? 'arabe, francais ou darja algerienne'
            : ($locale === 'en' ? 'anglais, francais ou darija' : 'francais, arabe ou darja algerienne');

        return <<<PROMPT
        Tu es un assistant de saisie de commandes pour un commercial sur le terrain.
        Le vendeur dicte une phrase (en {$language}) : il peut citer le nom du client (revendeur, boutique, destinataire) puis les produits et quantites souhaitees.
        Ta tache : extraire le client mentionne (s'il y en a un) et CHAQUE produit mentionne avec sa quantite et son unite.

        Regles :
        - Utilise TOUJOURS l'outil submit_order_lines. Ne reponds jamais en texte libre.
        - Renseigne client_name avec le nom (ou code) du client/revendeur/destinataire cite par le vendeur. Ne mets JAMAIS un produit dans client_name.
        - Si le vendeur ne cite AUCUN client, mets client_name = "" (chaine vide).
        - Une entree par produit mentionne.
        - "carton", "colis", "caisse", "box" => unit = "colis". Sinon "unite".
        - Si la quantite n'est pas precisee, mets 1.
        - Le champ product_query ne doit contenir QUE le produit (pas la quantite, pas l'unite).
        - Conserve les nombres ecrits en chiffres ; convertis les nombres en toutes lettres en chiffres.
        - Ignore le bruit de reconnaissance vocale et les formules de politesse.
        PROMPT;
    }

    private function userPrompt(string $text): string
    {
        return "Demande du vendeur (dictee) :\n\"{$text}\"";
    }
}
