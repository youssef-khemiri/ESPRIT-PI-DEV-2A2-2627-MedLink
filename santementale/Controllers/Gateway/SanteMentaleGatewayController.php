<?php
declare(strict_types=1);

/**
 * Contrôleur Gateway pour l'intégration API du module Santé Mentale (APPLE).
 */
final class SanteMentaleGatewayController
{
    public static function dispatch(string $action): void
    {
        header('Content-Type: application/json; charset=utf-8');

        switch ($action) {
            case 'health':
                echo json_encode([
                    'status' => 'ok',
                    'module' => 'sante-mentale',
                    'timestamp' => date('c'),
                ], JSON_UNESCAPED_UNICODE);
                return;

            case 'referrals':
                require_once __DIR__ . '/../../Models/NotificationService.php';
                echo json_encode([
                    'status' => 'ok',
                    'referrals' => NotificationService::getSpecialistReferrals(),
                ], JSON_UNESCAPED_UNICODE);
                return;

            default:
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Action Gateway inconnue.',
                ], JSON_UNESCAPED_UNICODE);
                return;
        }
    }
}
