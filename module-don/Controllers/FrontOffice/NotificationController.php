<?php
/**
 * Contrôleur front office des notifications internes.
 */
class FrontNotificationController
{
    public function markRead(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf(!empty($_SERVER['HTTP_X_REQUESTED_WITH']));
            Notification::markAllRead(AuthContext::userId(), AuthContext::actorToken());
        }

        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true]);
            return;
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '' && str_contains($referer, BASE_URL)) {
            redirect($referer);
        }
        redirect(url('front', 'don'));
    }
}
