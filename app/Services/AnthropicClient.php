<?php

namespace App\Services;

use App\Models\ClaudeSetting;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Client HTTP minimal pour l'API Messages d'Anthropic.
 *
 * Aucun SDK n'est installe : les appels passent par le client HTTP de Laravel.
 * La cle API reste cote serveur et n'est jamais transmise a l'application mobile.
 */
class AnthropicClient
{
    public function __construct(
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly int $maxTokens,
        private readonly float $temperature,
        private readonly ?string $systemPrompt = null,
        private readonly int $timeout = 60,
    ) {
    }

    /** Construit un client a partir de la configuration enregistree. */
    public static function forSetting(ClaudeSetting $setting): self
    {
        return new self(
            $setting->resolvedApiKey(),
            $setting->model ?: (string) config('services.anthropic.model'),
            (int) ($setting->max_tokens ?: config('services.anthropic.max_tokens')),
            (float) $setting->temperature,
            $setting->system_prompt,
            (int) config('services.anthropic.timeout', 60),
        );
    }

    /**
     * Extraction d'une facture/bon d'achat a partir d'une image.
     *
     * @return array{ok:bool,status:int,text:string,data:?array,error:?string,usage:array}
     */
    public function extractInvoice(string $imageBase64, string $mime = 'image/jpeg'): array
    {
        $instruction = "Analyse cette facture ou ce bon d'achat puis retourne uniquement l'objet JSON décrit.";

        return $this->messages([
            [
                'role' => 'user',
                'content' => [
                    [
                        'type' => 'image',
                        'source' => [
                            'type' => 'base64',
                            'media_type' => $this->normalizeMime($mime),
                            'data' => $imageBase64,
                        ],
                    ],
                    ['type' => 'text', 'text' => $instruction],
                ],
            ],
        ]);
    }

    /**
     * Desambiguisation : renvoie pour chaque ligne l'identifiant produit choisi.
     *
     * @param  array<int, array>  $lines
     * @return array{ok:bool,status:int,text:string,data:?array,error:?string,usage:array}
     */
    public function matchLines(array $lines): array
    {
        $payload = json_encode(['lines' => $lines], JSON_UNESCAPED_UNICODE);

        $instruction = "Pour chaque ligne du JSON fourni, choisis dans 'candidates' le produit le plus probable "
            ."(meme si l'ecriture differe : accents, abréviations, unités). Reponds uniquement par un objet JSON "
            ."de la forme {\"mapping\":[{\"index\":0,\"produit_id\":\"\",\"confidence\":0.0,\"reason\":\"\"}]}. "
            ."Si aucun candidat ne convient, utilise produit_id vide et confidence 0.\n\nDonnees :\n" . $payload;

        return $this->messages([
            ['role' => 'user', 'content' => $instruction],
        ], 2048);
    }

    /** Appel de verification utilise par le bouton "Tester la connexion". */
    public function ping(): array
    {
        return $this->messages([
            ['role' => 'user', 'content' => 'Réponds uniquement par le mot: OK'],
        ], 16);
    }

    /**
     * Envoi d'une requete a /v1/messages.
     *
     * @param  array<int, array>  $messages
     * @param  int|null  $maxTokensOverride
     * @return array{ok:bool,status:int,text:string,data:?array,error:?string,usage:array}
     */
    private function messages(array $messages, ?int $maxTokensOverride = null): array
    {
        $result = [
            'ok' => false,
            'status' => 0,
            'text' => '',
            'data' => null,
            'error' => null,
            'usage' => ['input_tokens' => 0, 'output_tokens' => 0],
        ];

        if ($this->apiKey === null || trim($this->apiKey) === '') {
            $result['error'] = "Clé API Claude absente : renseignez-la dans les paramètres.";

            return $result;
        }

        $body = [
            'model' => $this->model,
            'max_tokens' => $maxTokensOverride ?? $this->maxTokens,
            'temperature' => $this->temperature,
            'messages' => $messages,
        ];

        if (is_string($this->systemPrompt) && trim($this->systemPrompt) !== '') {
            $body['system'] = $this->systemPrompt;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => (string) config('services.anthropic.version', '2023-06-01'),
                'content-type' => 'application/json',
            ])
                ->timeout($this->timeout)
                ->post((string) config('services.anthropic.base_url'), $body);
        } catch (Throwable $e) {
            $result['error'] = 'Connexion à Claude impossible : ' . $e->getMessage();

            return $result;
        }

        $result['status'] = $response->status();

        if (! $response->successful()) {
            $result['error'] = $this->extractErrorMessage($response->json(), $response->body());

            return $result;
        }

        $json = $response->json();
        $result['usage'] = [
            'input_tokens' => (int) data_get($json, 'usage.input_tokens', 0),
            'output_tokens' => (int) data_get($json, 'usage.output_tokens', 0),
        ];

        $text = $this->collectText($json);
        $result['text'] = $text;

        if ($text === '') {
            $result['error'] = 'Réponse vide de Claude.';

            return $result;
        }

        $result['data'] = $this->decodeJson($text);
        $result['ok'] = true;

        return $result;
    }

    /** Concatene les blocs texte de la reponse. */
    private function collectText(?array $json): string
    {
        $blocks = data_get($json, 'content', []);

        if (! is_array($blocks)) {
            return '';
        }

        $parts = [];
        foreach ($blocks as $block) {
            if (($block['type'] ?? null) === 'text' && isset($block['text'])) {
                $parts[] = (string) $block['text'];
            }
        }

        return trim(implode("\n", $parts));
    }

    /**
     * Decode le JSON renvoye par le modele en tolerant les balises Markdown
     * et le texte parasite eventuel autour de l'objet.
     */
    private function decodeJson(string $text): ?array
    {
        $clean = trim($text);

        // Retire les clôtures ```json ... ```
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```[a-zA-Z]*\s*/', '', $clean) ?? $clean;
            $clean = preg_replace('/\s*```$/', '', $clean) ?? $clean;
            $clean = trim($clean);
        }

        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Repli : isole le premier objet { ... } de la reponse.
        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');

        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($clean, $start, $end - $start + 1), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /** Extrait le message d'erreur renvoye par l'API Anthropic. */
    private function extractErrorMessage(?array $json, string $fallback): string
    {
        $message = data_get($json, 'error.message');

        if (is_string($message) && trim($message) !== '') {
            return trim($message);
        }

        return mb_substr(trim($fallback), 0, 500);
    }

    /** Restreint le type MIME aux valeurs acceptees par l'API. */
    private function normalizeMime(string $mime): string
    {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        return in_array($mime, $allowed, true) ? $mime : 'image/jpeg';
    }
}
