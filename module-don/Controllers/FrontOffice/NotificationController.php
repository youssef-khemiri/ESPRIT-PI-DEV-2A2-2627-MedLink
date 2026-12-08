<?php
/**
 * Contrôleur front office des notifications internes.
 */
class FrontNotificationController
{
    public function markRead(): void
    {
        // Chaque utilisateur ne marque comme lues que ses propres notifications
        $user = require_login(t('login_required_mine'));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Notification::markAllRead($user['id']);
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
