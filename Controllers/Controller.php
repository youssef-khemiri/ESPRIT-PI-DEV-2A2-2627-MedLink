<?php
namespace Controllers;

class Controller {
    // $path is relative to Views/, e.g. 'FrontOffice/health_condition/index'.
    // The header/footer are shared; $isBackOffice selects the matching layout.
    // Optional view variables: $pageTitle and $activeNav (Back Office navigation).
    protected function view(string $path, array $data = []): void {
        extract($data);
        $isBackOffice = str_starts_with($path, 'BackOffice/');
        $pageTitle = $pageTitle ?? '';
        $activeNav = $activeNav ?? '';
        $flash = $this->takeFlash();
        require __DIR__ . '/../Views/Shared/header.php';
        require __DIR__ . '/../Views/' . $path . '.php';
        require __DIR__ . '/../Views/Shared/footer.php';
    }
    protected function redirect(string $path): void {
        header('Location: ' . BASE_URL . $path);
        exit;
    }
    // JSON response for the chat widget (ends the request).
    protected function json(array $payload, int $status = 200): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    // One-shot message shown on the next page ('success' or 'error').
    protected function flash(string $type, string $message): void {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
    private function takeFlash(): ?array {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return is_array($flash) ? $flash : null;
    }
}
