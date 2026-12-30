
<?php
class FrontNotificationController {
    private $m;

    public function __construct() {
        $this->m = new Notification();
    }

    private function currentUserId(): int {
        $userId = (int)($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            http_response_code(403);
            exit('Accès non autorisé.');
        }

        return $userId;
    }

    public function index() {
        $userId = $this->currentUserId();

        (new AssistanceRdvSync())->refreshConfirmations($userId);
        $notifications = $this->m->allByUser($userId);
        $unreadCount = $this->m->unreadCountByUser($userId);

        require __DIR__ . '/../../Views/FrontOffice/notification/index.php';
    }

    public function read($id) {
        $userId = $this->currentUserId();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->markAsReadByUser((int)$id, $userId);
        }

        header('Location: ' . BASE_URL . '/views/FrontOffice/assistance.php?entity=notification');
        exit;
    }

    public function readAll() {
        $userId = $this->currentUserId();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->markAllAsReadByUser($userId);
        }

        header('Location: ' . BASE_URL . '/views/FrontOffice/assistance.php?entity=notification');
        exit;
    }

    public function poll() {
        $userId = $this->currentUserId();

        (new AssistanceRdvSync())->refreshConfirmations($userId);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'unread' => $this->m->unreadCountByUser($userId),
            'latest' => $this->m->latestUnreadByUser($userId, 3),
        ], JSON_UNESCAPED_UNICODE);
    }
}
