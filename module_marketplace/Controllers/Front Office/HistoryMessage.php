<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office chatbot history endpoint (GET ?page=chatbot&action=history).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/ChatbotMessage.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('HistoryMessage')) {
    final class HistoryMessage
    {
        public function run(): void
        {
            @ini_set('display_errors', '0');

            try {
                $idUser = marketplace_current_user_id();
                if ($idUser === null) {
                    marketplace_chatbot_fail(401, 'unauthorized', 'Connexion requise.');
                }

                $convId = ChatbotMessage::conversationId();
                $messages = ChatbotMessage::listByConversation($convId, $idUser);

                marketplace_chatbot_json(200, [
                    'ok'       => true,
                    'messages' => $messages,
                ]);
            } catch (Throwable $e) {
                error_log('[chatbot] History error: ' . $e->getMessage());
                marketplace_chatbot_fail(500, 'server_error', 'Impossible de charger l\'historique.');
            }
        }
    }
}
