<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office chatbot send-message endpoint (POST ?page=chatbot&action=message).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Chatbot.php';
require_once __DIR__ . '/../../Models/ChatbotMessage.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('SendMessage')) {
    final class SendMessage
    {
        public function run(): void
        {
            @ini_set('display_errors', '0');

            try {
                $this->handle();
            } catch (Throwable $e) {
                error_log('[chatbot] Unhandled error: ' . $e->getMessage());
                marketplace_chatbot_fail(500, 'server_error', 'Une erreur est survenue. Réessayez plus tard.');
            }
        }

        private function handle(): void
        {
            $data = marketplace_chatbot_read_json(65536);

            $config = marketplace_chatbot_config();
            if (!marketplace_chatbot_is_configured($config)) {
                marketplace_chatbot_fail(
                    503,
                    'configuration',
                    'Le chatbot n\'est pas configuré.'
                );
            }

            $idUser = marketplace_current_user_id();
            if ($idUser === null) {
                marketplace_chatbot_fail(401, 'unauthorized', 'Connexion requise.');
            }

            $message = $data['message'] ?? '';
            if (!is_string($message)) {
                marketplace_chatbot_fail(422, 'invalid_message', 'Le message est invalide.');
            }

            $message = marketplace_chatbot_clean_text($message);
            if ($message === '') {
                marketplace_chatbot_fail(422, 'invalid_message', 'Écrivez un message avant d\'envoyer.');
            }

            $maxLength = max(1, (int) ($config['max_message_length'] ?? 1000));
            if (mb_strlen($message, 'UTF-8') > $maxLength) {
                marketplace_chatbot_fail(422, 'message_too_long', 'Le message ne doit pas dépasser ' . $maxLength . ' caractères.');
            }

            $history = $this->normaliseHistory($data['history'] ?? [], $config);
            if ($history === null) {
                marketplace_chatbot_fail(422, 'invalid_history', 'L\'historique de conversation est invalide.');
            }

            $rate = $this->checkRateLimit($config);
            if ($rate !== null) {
                header('Retry-After: ' . $rate['retry_after']);
                marketplace_chatbot_fail(
                    429,
                    'rate_limit',
                    'Vous envoyez trop de messages. Réessayez dans ' . $rate['retry_after'] . ' seconde(s).',
                    ['retry_after' => $rate['retry_after']]
                );
            }

            $convId = ChatbotMessage::conversationId();

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            $result = Chatbot::reply($config, $history, $message);

            if (!empty($result['log'])) {
                error_log('[chatbot] ' . (string) $result['log']);
            }

            if (empty($result['ok'])) {
                $this->failFromModel($result);
            }

            $reply = (string) ($result['reply'] ?? '');
            $userRow = ChatbotMessage::insert($convId, 'user', $message, $idUser);
            $botRow = ChatbotMessage::insert($convId, 'bot', $reply, $idUser);

            marketplace_chatbot_json(200, [
                'ok'           => true,
                'reply'        => $reply,
                'user_message' => $userRow,
                'bot_message'  => $botRow,
            ]);
        }

        /**
         * @param array<string, mixed> $config
         * @return array<int, array{role: string, content: string}>|null
         */
        private function normaliseHistory(mixed $input, array $config): ?array
        {
            if ($input === null) {
                return [];
            }

            if (!is_array($input)) {
                return null;
            }

            $maxItems = max(0, (int) ($config['max_history'] ?? 10));
            if ($maxItems === 0) {
                return [];
            }

            $maxChars = max(0, (int) ($config['max_history_chars'] ?? 6000));
            $maxItemChars = max(1, (int) ($config['max_history_message_length'] ?? 2000));
            $input = array_slice($input, -$maxItems);

            $history = [];
            $totalChars = 0;

            foreach ($input as $entry) {
                if (!is_array($entry)) {
                    return null;
                }

                $role = $entry['role'] ?? null;
                $content = $entry['content'] ?? null;

                if (!is_string($role) || !is_string($content)) {
                    return null;
                }

                if (!in_array($role, ['user', 'assistant'], true)) {
                    return null;
                }

                $content = marketplace_chatbot_clean_text($content);
                if ($content === '') {
                    continue;
                }

                $content = mb_substr($content, 0, $maxItemChars, 'UTF-8');
                $length = mb_strlen($content, 'UTF-8');

                while ($history !== [] && $totalChars + $length > $maxChars) {
                    $removed = array_shift($history);
                    $totalChars -= mb_strlen((string) ($removed['content'] ?? ''), 'UTF-8');
                }

                if ($totalChars + $length > $maxChars) {
                    continue;
                }

                $history[] = ['role' => $role, 'content' => $content];
                $totalChars += $length;
            }

            return $history;
        }

        /**
         * @param array<string, mixed> $config
         * @return array{retry_after: int}|null
         */
        private function checkRateLimit(array $config): ?array
        {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                return ['retry_after' => 60];
            }

            $limit = max(1, (int) ($config['rate_limit'] ?? 10));
            $window = max(10, (int) ($config['rate_window'] ?? 60));
            $now = time();

            $bucket = $_SESSION['chatbot_rate'] ?? [];
            if (!is_array($bucket)) {
                $bucket = [];
            }

            $timestamps = [];
            foreach ($bucket as $timestamp) {
                if (is_int($timestamp) || (is_string($timestamp) && ctype_digit($timestamp))) {
                    $timestamp = (int) $timestamp;
                    if ($timestamp > $now - $window && $timestamp <= $now + 5) {
                        $timestamps[] = $timestamp;
                    }
                }
            }

            sort($timestamps);

            if (count($timestamps) >= $limit) {
                $_SESSION['chatbot_rate'] = $timestamps;
                $oldest = $timestamps[0];

                return ['retry_after' => max(1, $window - ($now - $oldest))];
            }

            $timestamps[] = $now;
            $_SESSION['chatbot_rate'] = $timestamps;

            return null;
        }

        /**
         * @param array{ok?: bool, error?: string, http_status?: int, log?: string} $result
         */
        private function failFromModel(array $result): never
        {
            $error = (string) ($result['error'] ?? 'upstream');
            $status = (int) ($result['http_status'] ?? 502);

            $messages = [
                'configuration'       => 'Le chatbot n\'est pas correctement configuré.',
                'auth'                => 'Le service du chatbot a refusé la clé API.',
                'billing'             => 'Le chatbot est momentanément indisponible. Réessayez plus tard.',
                'upstream_rate_limit' => 'Le service du chatbot est très sollicité. Réessayez dans un instant.',
                'timeout'             => 'Le chatbot met trop de temps à répondre. Réessayez.',
                'network'             => 'Impossible de joindre le service du chatbot. Réessayez plus tard.',
                'blocked'             => 'Je ne peux pas répondre à cette demande. Posez une autre question sur la boutique.',
                'empty'               => 'Le chatbot n\'a pas pu générer de réponse. Réessayez.',
                'invalid_input'       => 'Le message est invalide.',
                'upstream'            => 'Le service du chatbot est momentanément indisponible. Réessayez plus tard.',
            ];

            $message = $messages[$error] ?? $messages['upstream'];
            if ($status < 400 || $status > 599) {
                $status = 502;
            }

            marketplace_chatbot_fail($status, $error, $message);
        }
    }
}
