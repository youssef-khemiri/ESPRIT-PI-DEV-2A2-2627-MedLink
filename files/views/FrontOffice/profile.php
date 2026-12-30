<?php
require_once __DIR__ . '/../../controllers/UserController.php';

$controller = new UserController();
$user  = $controller->requireLogin();      // non connecté -> redirigé vers login.php
$flash = $controller->pullFlash();
$csrf  = $controller->csrfToken();
$h     = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$old   = $flash['old'] ?? [];              // valeurs saisies si le formulaire a été refusé
$val   = fn($k) => $old[$k] ?? ($user[$k] ?? '');
$photo = UserController::photoUrl($user['photo'] ?? null);
$initial = mb_strtoupper(mb_substr((string) $user['first_name'], 0, 1));
$isAdmin = ($user['type'] ?? '') === 'admin';

$modules = [
    ['title' => 'Nutrition', 'icon' => 'fas fa-apple-alt', 'href' => 'nutrition.php', 'soon' => false],
    ['title' => 'Marketplace', 'icon' => 'fas fa-shopping-bag', 'href' => 'marketplace.php', 'soon' => false],
    ['title' => 'Dons', 'icon' => 'fas fa-hand-holding-heart', 'href' => 'dons.php', 'soon' => false],
    ['title' => 'Santé mentale', 'icon' => 'fas fa-brain', 'href' => 'sante-mentale.php', 'soon' => false],
    ['title' => "Demande d'assistance", 'icon' => 'fas fa-life-ring', 'href' => 'assistance.php', 'soon' => false],
    ['title' => 'Rendez-vous', 'icon' => 'fas fa-calendar-check', 'href' => 'rendez-vous.php', 'soon' => false],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MEDLINK — Mon profil</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/frontoffice.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/frontoffice.css') ?>">
<script src="<?= BASE_URL ?>/views/assets/i18n.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/i18n.js') ?>" defer></script>
<?php require_once __DIR__ . '/../shared/theme.php'; medlink_theme(); ?>
</head>
<body>
<div class="fo-page">
  <!-- Compact Hero + Integrated Transparent Navbar -->
<?php require_once dirname(__DIR__) . '/shared/chrome.php'; mlc_header(['active' => 'profil', 'back_office' => true]); ?>

  <main class="module-main" style="max-width: 1200px; padding: 40px 24px 64px;">
    <?php include __DIR__ . '/../_profile_content.php'; ?>
  </main>

  <?php mlc_footer(); ?>
</div>

<script src="<?= BASE_URL ?>/views/assets/app.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
<script>
(function () {
  const mobileToggle = document.getElementById('foMobileToggle');
  const navCollapse = document.getElementById('foNavCollapse');
  if (mobileToggle && navCollapse) {
    mobileToggle.addEventListener('click', function () {
      const open = navCollapse.classList.toggle('open');
      mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  const dropdownWrap = document.getElementById('foModulesDropdown');
  const dropdownToggle = document.getElementById('foModulesToggle');
  if (dropdownWrap && dropdownToggle) {
    dropdownToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = dropdownWrap.classList.toggle('open');
      dropdownToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!dropdownWrap.contains(e.target)) {
        dropdownWrap.classList.remove('open');
        dropdownToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  document.querySelectorAll('.mlc-unused').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.mlc-unused').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
    });
  });
})();
</script>
<?php include __DIR__ . '/_chatbot.php'; ?>
</body>
</html>
