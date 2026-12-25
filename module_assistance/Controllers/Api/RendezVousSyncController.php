<?php
/**
 * Endpoint API REST sécurisé pour recevoir les retours du module `rendezvous`.
 * URL : /module_assistance/index.php?entity=rdv_sync&action=callback
 */
class RendezVousSyncController {

    public function callback(): void {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Méthode POST requise']);
            return;
        }

        $rawBody = file_get_contents('php://input') ?: '';
        $providedKey = $_SERVER['HTTP_X_MEDLINK_KEY'] ?? '';
        $providedSig = $_SERVER['HTTP_X_MEDLINK_SIGNATURE'] ?? '';

        if (!RendezVousApiClient::verifySignature($rawBody, (string)$providedKey, (string)$providedSig)) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Signature ou clé API invalide']);
            return;
        }

        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $sync = new AssistanceRdvSync();
        $result = $sync->handleRdvCallback($data);
        http_response_code($result['ok'] ? 200 : 422);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }
}
