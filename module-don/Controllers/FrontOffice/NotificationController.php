<?php
/**
 * Contrôleur front office des notifications internes.
 */
class FrontNotificationController
{
    public function index(): void
    {
        $filtre = (string)($_GET['filtre'] ?? '');
        $toutes = Notification::recent(200, AuthContext::userId(), AuthContext::actorToken());
        $garde = [
            'non_lues'     => static fn(array $n): bool => empty($n['lu']),
            'decisions'    => static fn(array $n): bool => $n['type_notif'] === 'statut',
            'publications' => static fn(array $n): bool => $n['type_notif'] === 'publication',
        ];

        render('FrontOffice/notification/index', [
            'filtre'        => isset($garde[$filtre]) ? $filtre : '',
            'notifications' => isset($garde[$filtre]) ? array_values(array_filter($toutes, $garde[$filtre])) : $toutes,
            'nonLues'       => count(array_filter($toutes, $garde['non_lues'])),
        ], 'front');
    }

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
