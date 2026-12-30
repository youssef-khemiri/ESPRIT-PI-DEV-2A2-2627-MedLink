<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Chatbot LLM client.
 *
 * This model owns the server-side call to the configured LLM API. It supports
 * the Gemini generateContent format and the OpenAI-compatible chat format used
 * by Groq, so the provider can be swapped from config.php
 * without touching this file.
 *
 * The API key is only read from the configuration array and is sent in a
 * request header. It is never returned to the controller in an error payload.
 */

final class Chatbot
{
    private const MAX_REPLY_LENGTH = 4000;

    /**
     * Ask the configured model for a reply.
     *
     * @param array<string, mixed> $config
     * @param array<int, array{role: string, content: string}> $history
     * @return array{ok: bool, reply?: string, error?: string, http_status?: int, log?: string}
     */
    public static function reply(array $config, array $history, string $message): array
    {
        $style = (string) ($config['api_style'] ?? 'gemini');
        if (!in_array($style, ['gemini', 'openai'], true)) {
            return self::failure('configuration', 503, 'Unsupported API style.');
        }

        $model = trim((string) ($config['model'] ?? ''));
        $apiUrl = trim((string) ($config['api_url'] ?? ''));
        $apiKey = trim((string) ($config['api_key'] ?? ''));
        $systemPrompt = trim((string) ($config['system_prompt'] ?? ''));

        if ($model === '' || $apiUrl === '' || $apiKey === '' || $systemPrompt === '') {
            return self::failure('configuration', 503, 'Incomplete chatbot configuration.');
        }

        if (!preg_match('/^[A-Za-z0-9._:\/-]+$/', $model)) {
            return self::failure('configuration', 503, 'Invalid model name.');
        }

        $apiUrl = str_replace('{model}', rawurlencode($model), $apiUrl);
        $parts = parse_url($apiUrl);

        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return self::failure('configuration', 503, 'The API URL must be an absolute HTTPS URL.');
        }

        $messages = self::normaliseMessages($history, $message);
        if ($messages === []) {
            return self::failure('invalid_input', 422, 'No message to send.');
        }

        $payload = $style === 'gemini'
            ? self::geminiPayload($config, $systemPrompt, $messages)
            : self::openAiPayload($config, $systemPrompt, $messages);

        $encoded = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($encoded === false) {
            return self::failure('configuration', 500, 'The request payload could not be encoded.');
        }

        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($style === 'gemini') {
            $headers[] = 'x-goog-api-key: ' . $apiKey;
        } else {
            $headers[] = 'Authorization: Bearer ' . $apiKey;
        }

        $result = self::request($apiUrl, $encoded, $headers, $config);
        if (empty($result['ok'])) {
            return $result;
        }

        return self::parseResponse($style, (string) ($result['body'] ?? ''));
    }

    /**
     * Clean and merge the client history with the current message.
     *
     * Consecutive messages with the same role are merged, leading assistant
     * messages are dropped, and the last message is always the user message.
     *
     * @param array<int, array{role: string, content: string}> $history
     * @return array<int, array{role: string, content: string}>
     */
    private static function normaliseMessages(array $history, string $message): array
    {
        $message = trim($message);
        if ($message === '') {
            return [];
        }

        $messages = [];

        foreach ($history as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $role = $entry['role'] ?? '';
            $content = $entry['content'] ?? '';

            if (!is_string($role) || !is_string($content)) {
                continue;
            }

            if (!in_array($role, ['user', 'assistant'], true)) {
                continue;
            }

            $content = trim($content);
            if ($content === '') {
                continue;
            }

            if ($messages === [] && $role === 'assistant') {
                continue;
            }

            $lastIndex = count($messages) - 1;
            if ($lastIndex >= 0 && $messages[$lastIndex]['role'] === $role) {
                $messages[$lastIndex]['content'] .= "\n" . $content;
            } else {
                $messages[] = ['role' => $role, 'content' => $content];
            }
        }

        $lastIndex = count($messages) - 1;
        if ($lastIndex >= 0 && $messages[$lastIndex]['role'] === 'user') {
            $messages[$lastIndex]['content'] .= "\n" . $message;
        } else {
            $messages[] = ['role' => 'user', 'content' => $message];
        }

        return $messages;
    }

    /**
     * Gemini generateContent request body.
     *
     * @param array<string, mixed> $config
     * @param array<int, array{role: string, content: string}> $messages
     * @return array<string, mixed>
     */
    private static function geminiPayload(array $config, string $systemPrompt, array $messages): array
    {
        $contents = [];

        foreach ($messages as $message) {
            $contents[] = [
                'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $message['content']]],
            ];
        }

        return [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => (float) ($config['temperature'] ?? 0.4),
                'maxOutputTokens' => (int) ($config['max_output_tokens'] ?? 512),
            ],
        ];
    }

    /**
     * OpenAI-compatible request body (Groq, OpenAI, etc.).
     *
     * @param array<string, mixed> $config
     * @param array<int, array{role: string, content: string}> $messages
     * @return array<string, mixed>
     */
    private static function openAiPayload(array $config, string $systemPrompt, array $messages): array
    {
        $payloadMessages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        foreach ($messages as $message) {
            $payloadMessages[] = [
                'role' => $message['role'],
                'content' => $message['content'],
            ];
        }

        $payload = [
            'model' => (string) ($config['model'] ?? ''),
            'messages' => $payloadMessages,
            'temperature' => (float) ($config['temperature'] ?? 0.4),
            'max_tokens' => (int) ($config['max_output_tokens'] ?? 1024),
            'stream' => false,
        ];

        // Optional provider-specific fields (for example DeepSeek's
        // {"thinking": {"type": "disabled"}}). Existing keys are never
        // overwritten, so the core request shape stays intact.
        $extra = $config['extra_payload'] ?? [];
        if (is_array($extra)) {
            foreach ($extra as $key => $value) {
                if (is_string($key) && $key !== '' && !array_key_exists($key, $payload)) {
                    $payload[$key] = $value;
                }
            }
        }

        return $payload;
    }

    /**
     * Execute the HTTP request with strict timeouts and TLS verification.
     *
     * @param array<int, string> $headers
     * @param array<string, mixed> $config
     * @return array{ok: bool, body?: string, error?: string, http_status?: int, log?: string}
     */
    private static function request(string $url, string $payload, array $headers, array $config): array
    {
        if (!function_exists('curl_init')) {
            return self::failure('configuration', 503, 'The PHP cURL extension is not available.');
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return self::failure('network', 502, 'cURL could not be initialised.');
        }

        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => max(1, (int) ($config['connect_timeout'] ?? 10)),
            CURLOPT_TIMEOUT => max(5, (int) ($config['timeout'] ?? 30)),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'MedLink-Chatbot/1.0',
        ];

        // WAMP's PHP often ships without curl.cainfo, which makes every HTTPS
        // call fail with "unable to get local issuer certificate". On Windows,
        // libcurl can use the native certificate store instead. TLS
        // verification stays enabled.
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $options[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }

        curl_setopt_array($ch, $options);

        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($body === false) {
            if ($errno === CURLE_OPERATION_TIMEDOUT) {
                return self::failure('timeout', 504, 'cURL timeout (errno ' . $errno . ').');
            }

            return self::failure('network', 502, 'cURL error ' . $errno . ': ' . $error);
        }

        if ($status < 200 || $status >= 300) {
            if ($status === 401 || $status === 403) {
                return self::failure('auth', 503, 'Upstream authentication failed with HTTP ' . $status . '.');
            }

            // DeepSeek uses 402 for an empty/invalid balance.
            if ($status === 402) {
                return self::failure('billing', 503, 'Upstream billing error with HTTP 402 (insufficient balance).');
            }

            if ($status === 429) {
                return self::failure('upstream_rate_limit', 429, 'Upstream rate limit with HTTP 429.');
            }

            // A bad model name or malformed request is a configuration problem,
            // not a transient outage.
            if ($status === 400 || $status === 404) {
                return self::failure('configuration', 503, 'Upstream rejected the request with HTTP ' . $status . '.');
            }

            if ($status >= 500) {
                return self::failure('upstream', 502, 'Upstream server error with HTTP ' . $status . '.');
            }

            return self::failure('upstream', 502, 'Unexpected upstream HTTP ' . $status . '.');
        }

        return ['ok' => true, 'body' => (string) $body];
    }

    /**
     * Read the text out of a Gemini or OpenAI-compatible response.
     *
     * @return array{ok: bool, reply?: string, error?: string, http_status?: int, log?: string}
     */
    private static function parseResponse(string $style, string $body): array
    {
        $data = json_decode($body, true, 64);
        if (!is_array($data)) {
            return self::failure('upstream', 502, 'The upstream response was not valid JSON.');
        }

        if ($style === 'gemini') {
            $blockReason = $data['promptFeedback']['blockReason'] ?? null;
            if (is_string($blockReason) && $blockReason !== '') {
                return self::failure('blocked', 422, 'Gemini blocked the prompt: ' . $blockReason . '.');
            }

            $candidates = $data['candidates'] ?? [];
            $text = '';

            if (is_array($candidates) && isset($candidates[0]) && is_array($candidates[0])) {
                $parts = $candidates[0]['content']['parts'] ?? [];
                if (is_array($parts)) {
                    foreach ($parts as $part) {
                        if (!is_array($part) || !isset($part['text']) || !is_string($part['text'])) {
                            continue;
                        }

                        // Gemini 3.x can return internal reasoning parts. Never
                        // surface them as the assistant reply.
                        if (!empty($part['thought'])) {
                            continue;
                        }

                        $text .= $part['text'];
                    }
                }
            }

            $text = trim($text);
            if ($text === '') {
                $finishReason = '';
                if (is_array($candidates) && isset($candidates[0]['finishReason']) && is_string($candidates[0]['finishReason'])) {
                    $finishReason = $candidates[0]['finishReason'];
                }

                $suffix = $finishReason !== '' ? ' (finishReason: ' . $finishReason . ')' : '';

                return $finishReason === 'SAFETY'
                    ? self::failure('blocked', 422, 'Gemini blocked the response' . $suffix . '.')
                    : self::failure('empty', 502, 'Gemini returned no text' . $suffix . '.');
            }
        } else {
            $text = $data['choices'][0]['message']['content'] ?? '';
            if (!is_string($text) || trim($text) === '') {
                return self::failure('empty', 502, 'The upstream API returned no text.');
            }

            $text = trim($text);
        }

        return [
            'ok' => true,
            'reply' => mb_substr($text, 0, self::MAX_REPLY_LENGTH, 'UTF-8'),
        ];
    }

    /**
     * Build a failed result without leaking request headers or the API key.
     *
     * @return array{ok: false, error: string, http_status: int, log: string}
     */
    private static function failure(string $error, int $httpStatus, string $log): array
    {
        return [
            'ok' => false,
            'error' => $error,
            'http_status' => $httpStatus,
            'log' => $log,
        ];
    }
}
