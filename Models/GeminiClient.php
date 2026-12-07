<?php
namespace Models;

/**
 * Appel minimal de l'API Gemini (Google) via cURL.
 * generate() renvoie le texte de la réponse, ou null en cas de problème
 * (clé absente, réseau, quota, réponse bloquée) : l'assistant retombe alors sur son moteur local.
 */
class GeminiClient {
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function __construct(private string $apiKey, private string $model, private int $timeout = 15) {}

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

        // Une seule nouvelle tentative si Google est momentanément surchargé (429/500/503) ou injoignable.
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $ch = curl_init(self::ENDPOINT . rawurlencode($this->model) . ':generateContent');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => (int)($options['timeout'] ?? $this->timeout),
                // La clé voyage dans un en-tête, jamais dans l'URL (elle n'apparaît donc pas dans les journaux).
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $this->apiKey],
            ]);
            $raw = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            $temporary = $raw === false || in_array($status, [429, 500, 503], true);
            if (!$temporary || $attempt === 2) break;
            usleep(800000);
        }

        if ($raw === false || $status !== 200) {
            error_log('[nutrition-chat] Gemini indisponible (HTTP ' . $status . ($curlError ? ', ' . $curlError : '') . ').');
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
