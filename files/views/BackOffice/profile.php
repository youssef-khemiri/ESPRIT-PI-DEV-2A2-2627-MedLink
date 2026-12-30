<?php
require_once __DIR__ . '/../../controllers/UserController.php';

$controller = new UserController();
$admin = $controller->requireAdmin();
$user  = $admin;
$flash = $controller->pullFlash();
$csrf  = $controller->csrfToken();
$h     = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$old     = $flash['old'] ?? [];
$val     = fn($k) => $old[$k] ?? ($user[$k] ?? '');
$photo   = UserController::photoUrl($user['photo'] ?? null);
$initial = mb_strtoupper(mb_substr((string) $user['first_name'], 0, 1));
$isAdmin  = true;
$fromBack = true;
$withProfileCss = true;

include __DIR__ . '/_header.php';
?>
<div class="module-main" style="max-width: 1200px; margin: 0 auto; padding: 8px 0 32px;">
  <?php include __DIR__ . '/../_profile_content.php'; ?>
</div>
<?php
include __DIR__ . '/../FrontOffice/_chatbot.php';
include __DIR__ . '/_footer.php';
