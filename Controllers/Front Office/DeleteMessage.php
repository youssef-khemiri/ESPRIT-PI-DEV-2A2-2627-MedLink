<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office chatbot delete-message endpoint (POST ?page=delete-message).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/ChatbotMessage.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('DeleteMessage')) {
    final class DeleteMessage
    {
        public function run(): void
        {
            @ini_set('display_errors', '0');

            try {
                $this->handle();
            } catch (Throwable $e) {
                error_log('[chatbot-delete] Unhandled error: ' . $e->getMessage());
                marketplace_chatbot_fail(500, 'server_error', 'Erreur lors de la suppression du message.');
            }
        }

        private function handle(): void
        {
            $data = marketplace_chatbot_read_json(16384);

            $idMessage = (int) ($data['id_message'] ?? 0);
            if ($idMessage <= 0) {
                marketplace_chatbot_fail(422, 'invalid_id', 'Identifiant de message invalide.');
            }

            $idUser = marketplace_current_user_id();
            if ($idUser === null) {
                marketplace_chatbot_fail(401, 'unauthorized', 'Connexion requise.');
            }

            $convId = ChatbotMessage::conversationId();
            $existing = ChatbotMessage::findInConversation($idMessage, $convId, $idUser);
            if ($existing === null) {
                marketplace_chatbot_fail(404, 'not_found', 'Message introuvable.');
            }
            if (($existing['role'] ?? '') !== 'user') {
                marketplace_chatbot_fail(403, 'forbidden', 'Seuls vos messages peuvent être supprimés.');
            }

            $deletedIds = ChatbotMessage::deleteUserWithFollowingBot($idMessage, $convId, $idUser);
            if ($deletedIds === null) {
                marketplace_chatbot_fail(500, 'delete_failed', 'Impossible de supprimer ce message.');
            }

            marketplace_chatbot_json(200, [
                'ok'          => true,
                'deleted_ids' => $deletedIds,
            ]);
        }
    }
}
