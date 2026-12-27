<?php

class FrontChatController {
    private $assistant;

    public function __construct() {
        $this->assistant = new ChatAssistant();
    }

    public function index() {
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'status' => 'ok',
            'endpoint' => BASE_URL . '/views/FrontOffice/assistance.php?entity=chat&action=ask'
        ], JSON_UNESCAPED_UNICODE);
    }

    public function ask() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode([
                'error' => 'Méthode non autorisée. Utilisez POST.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $raw = file_get_contents('php://input');
        $payload = json_decode((string)$raw, true);

        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $message = trim((string)($payload['message'] ?? ''));
        $history = is_array($payload['history'] ?? null)
            ? $payload['history']
            : [];

        $len = function_exists('mb_strlen')
            ? mb_strlen($message, 'UTF-8')
            : strlen($message);

        if ($len > 1000) {
            $message = function_exists('mb_substr')
                ? mb_substr($message, 0, 1000, 'UTF-8')
                : substr($message, 0, 1000);
        }

        $result = $this->assistant->reply($message, $history);

        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }
}