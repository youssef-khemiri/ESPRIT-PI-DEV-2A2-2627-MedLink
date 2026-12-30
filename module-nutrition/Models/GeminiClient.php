<?php
namespace Models;

/**
 * Appel minimal de l'API Gemini (Google) via cURL.
 * generate() renvoie le texte de la réponse, ou null en cas de problème
 * (clé absente, réseau, quota, réponse bloquée) : l'assistant retombe alors sur son moteur local.
 * Les modèles Gemini sont souvent saturés (« high demand », HTTP 503) : si le modèle principal ne répond pas,
 * les modèles de secours sont essayés l'un après l'autre.
 * Utilisée aussi par le chatbot du site MEDLINK (controllers/ChatController.php).
 */
class GeminiClient {
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/';
    private const MAX_SECONDS = 25; // durée maximale d'une réponse, tous modèles confondus

    /** @param string[] $fallbackModels modèles essayés si le principal est saturé ou retiré */
    public function __construct(private string $apiKey, private string $model, private int $timeout = 15, private array $fallbackModels = []) {}

    /** Modèles à essayer, dans l'ordre (principal d'abord, sans doublon). */
    private function models(): array {
        $list = array_merge([$this->model], $this->fallbackModels);
        return array_values(array_unique(array_filter(array_map('trim', $list), fn($m) => $m !== '')));
    }

    public function enabled(): bool {
        return $this->apiKey !== '' && $this->model !== '';
    }

    /**
     * @param array $history  [['role' => 'user'|'model', 'text' => '...'], ...]
     * @param array $options  'json' (bool : réponse JSON), 'maxTokens', 'temperature', 'timeout' (secondes)
     */
    public function generate(string $system, array $history, string $message, array $options = []): ?string {
        if (!$this->enabled() || !function_exists('curl_init')) return null;

        $contents = [];
        foreach ($history as $h) {
            $role = ($h['role'] ?? '') === 'model' ? 'model' : 'user';
            $text = trim((string)($h['text'] ?? ''));
            if ($text === '') continue;
            $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
        }
        // La conversation doit commencer par le visiteur.
        while ($contents && $contents[0]['role'] !== 'user') array_shift($contents);
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        $body = json_encode([
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => $contents,
            'generationConfig' => array_filter([
                'temperature' => $options['temperature'] ?? 0.3,
                'maxOutputTokens' => $options['maxTokens'] ?? 2048,
                'responseMimeType' => !empty($options['json']) ? 'application/json' : null,
            ], fn($v) => $v !== null),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === false) return null;

        // Modèle saturé (429/500/503), retiré (404) ou injoignable : on passe au modèle suivant.
        // Clé refusée ou requête invalide (400/401/403) : inutile d'insister, on s'arrête.
        // Si tous les modèles sont saturés, un second tour est fait après une courte pause (pics de quelques secondes).
        $start = microtime(true);
        $raw = false;
        $status = 0;
        $tried = [];
        $models = $this->models();
        $queue = array_merge($models, ['@pause'], $models);
        $gone = []; // modèles retirés (404) : inutile de les réessayer au second tour
        foreach ($queue as $model) {
            if ($model === '@pause') { usleep(1500000); continue; }
            if (isset($gone[$model])) continue;
            $left = self::MAX_SECONDS - (microtime(true) - $start);
            if ($left < 3) break;
            $ch = curl_init(self::ENDPOINT . rawurlencode($model) . ':generateContent');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => (int)min($options['timeout'] ?? $this->timeout, $left),
                // La clé voyage dans un en-tête, jamais dans l'URL (elle n'apparaît donc pas dans les journaux).
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $this->apiKey],
            ]);
            $raw = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            $tried[] = $model . ' : HTTP ' . $status . ($curlError ? ' (' . $curlError . ')' : '');
            if ($raw !== false && $status === 200) break;
            if (in_array($status, [400, 401, 403], true)) break;
            if ($status === 404) $gone[$model] = true;
        }

        if ($raw === false || $status !== 200) {
            error_log('[gemini] aucune réponse — ' . implode(' ; ', $tried));
            return null;
        }
        $data = json_decode((string)$raw, true);
        $parts = $data['candidates'][0]['content']['parts'] ?? null;
        if (!is_array($parts)) return null; // réponse bloquée ou vide

        $text = '';
        foreach ($parts as $p) {
            if (!empty($p['thought'])) continue;
            $text .= (string)($p['text'] ?? '');
        }
        $text = trim(str_replace(['**', '__', '`'], '', $text));
        return $text !== '' ? $text : null;
    }
}
