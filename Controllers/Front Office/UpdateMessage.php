<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office chatbot edit-message endpoint (POST ?page=update-message).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Chatbot.php';
require_once __DIR__ . '/../../Models/ChatbotMessage.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('UpdateMessage')) {
    final class UpdateMessage
    {
        public function run(): void
        {
            @ini_set('display_errors', '0');

            try {
                $this->handle();
            } catch (Throwable $e) {
                error_log('[chatbot-update] Unhandled error: ' . $e->getMessage());
                marketplace_chatbot_fail(500, 'server_error', 'Erreur lors de la mise à jour du message.');
            }
        }

        private function handle(): void
        {
            $data = marketplace_chatbot_read_json(65536);

            $idMessage = (int) ($data['id_message'] ?? 0);
            if ($idMessage <= 0) {
                marketplace_chatbot_fail(422, 'invalid_id', 'Identifiant de message invalide.');
            }

            $rawContent = $data['contenu'] ?? '';
            if (!is_string($rawContent)) {
                marketplace_chatbot_fail(422, 'invalid_message', 'Le texte du message est invalide.');
            }

            $contenu = marketplace_chatbot_clean_text($rawContent);
            if ($contenu === '') {
                marketplace_chatbot_fail(422, 'empty_message', 'Le message ne peut pas être vide.');
            }

            $config = marketplace_chatbot_config();
            if (!marketplace_chatbot_is_configured($config)) {
                marketplace_chatbot_fail(503, 'configuration', 'Le chatbot n\'est pas configuré.');
            }

            $idUser = marketplace_current_user_id();
            if ($idUser === null) {
                marketplace_chatbot_fail(401, 'unauthorized', 'Connexion requise.');
            }

            $maxLength = max(1, (int) ($config['max_message_length'] ?? 1000));
            if (mb_strlen($contenu, 'UTF-8') > $maxLength) {
                marketplace_chatbot_fail(422, 'message_too_long', 'Le message ne doit pas dépasser ' . $maxLength . ' caractères.');
            }

            $convId = ChatbotMessage::conversationId();
            $existing = ChatbotMessage::findInConversation($idMessage, $convId, $idUser);
            if ($existing === null) {
                marketplace_chatbot_fail(404, 'not_found', 'Message introuvable.');
            }
            if (($existing['role'] ?? '') !== 'user') {
                marketplace_chatbot_fail(403, 'forbidden', 'Seuls vos messages peuvent être modifiés.');
            }

            $updated = ChatbotMessage::updateAndTruncateAfter($idMessage, $convId, $contenu, $idUser);
            if ($updated === null) {
                marketplace_chatbot_fail(500, 'update_failed', 'Impossible de modifier le message.');
            }

            $history = ChatbotMessage::historyBefore(
                $idMessage,
                $convId,
                max(1, (int) ($config['max_history'] ?? 10)),
                $idUser
            );

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            $botMessage = null;
            $botError = null;

            $result = Chatbot::reply($config, $history, $contenu);
            if (!empty($result['ok']) && isset($result['reply'])) {
                $botMessage = ChatbotMessage::insert($convId, 'bot', (string) $result['reply'], $idUser);
            } else {
                $botError = 'Le chatbot est momentanément indisponible pour régénérer la réponse.';
            }

            marketplace_chatbot_json(200, [
                'ok'               => true,
                'user_message'     => $updated,
                'bot_message'      => $botMessage,
                'bot_error'        => $botError,
                'deleted_after_id' => $idMessage,
            ]);
        }
    }
}
