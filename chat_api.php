<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Models/Security.php';
require_once __DIR__ . '/Models/AiService.php';

Security::startSession();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée.'], JSON_UNESCAPED_UNICODE);
    exit;
}

Security::verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

$payload = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['error' => 'Requête JSON invalide.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$message = trim((string)($payload['message'] ?? ''));
if ($message === '' || mb_strlen($message) > 2000) {
    http_response_code(422);
    echo json_encode(['error' => 'Message vide ou trop long (2000 caractères maximum).'], JSON_UNESCAPED_UNICODE);
    exit;
}

$history = is_array($payload['history'] ?? null) ? $payload['history'] : [];
$mode = (string)($payload['mode'] ?? 'parler');
$ai = new AiService();

if (!$ai->isConfigured()) {
    http_response_code(503);
    echo json_encode([
        'error' => 'Assistant IA non configuré : définissez APPLE_AI_API_KEY dans les variables serveur ou dans ApplePsy/.env.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $reply = $ai->chat($message, $history, $mode);
    echo json_encode(['reply' => $reply], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(502);
    echo json_encode([
        'error' => 'Service IA indisponible : ' . $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
