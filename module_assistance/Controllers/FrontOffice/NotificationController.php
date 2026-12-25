<?php
class FrontNotificationController {
    private $m;

    public function __construct() {
        $this->m = new Notification();
    }

    public function index() {
        $notifications = $this->m->all();
        $unreadCount = $this->m->unreadCount();
        require __DIR__ . '/../../Views/FrontOffice/notification/index.php';
    }

    public function read($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->markAsRead((int)$id);
        }
        header('Location: ' . BASE_URL . '/index.php?entity=notification');
        exit;
    }

    public function readAll() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->markAllAsRead();
        }
        header('Location: ' . BASE_URL . '/index.php?entity=notification');
        exit;
    }

    public function poll() {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'unread' => $this->m->unreadCount(),
            'latest' => $this->m->latestUnread(3),
        ], JSON_UNESCAPED_UNICODE);
    }
}
