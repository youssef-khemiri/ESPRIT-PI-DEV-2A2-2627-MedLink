<?php
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
?>
<!DOCTYPE html>
<?php $mlLang = $_SESSION['lang'] ?? 'fr'; ?><html lang="<?= htmlspecialchars($mlLang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= $mlLang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MEDLINK — Back Office</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/backoffice.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/backoffice.css') ?>">
</head>
<body>
<header class="bo-topbar">
  <div class="bo-topbar-brand">
    <a href="<?= UserController::backUrl() ?>" class="bo-topbar-logo" aria-label="MEDLINK Back Office">
      <img src="<?= BASE_URL ?>/views/assets/medlink-logo-dark.png?v=<?= (int) @filemtime(__DIR__ . '/../assets/medlink-logo-dark.png') ?>" alt="MEDLINK">
    </a>
    <span class="bo-topbar-title">Back Office</span>
  </div>

  <div class="bo-topbar-actions">
    <div class="bo-lang-switch" role="group" aria-label="Langue" style="display:inline-flex;gap:3px;padding:3px;border-radius:999px;background:rgba(23,59,63,0.08);margin-right:8px;">
      <button type="button" class="bo-lang-btn <?= $mlLang === 'fr' ? 'active' : '' ?>" data-lang="fr" style="border:0;border-radius:999px;padding:4px 10px;font-size:11px;font-weight:700;cursor:pointer;background:<?= $mlLang === 'fr' ? '#C58B65' : 'transparent' ?>;color:<?= $mlLang === 'fr' ? '#fff' : '#173B3F' ?>;">FR</button>
      <button type="button" class="bo-lang-btn <?= $mlLang === 'ar' ? 'active' : '' ?>" data-lang="ar" style="border:0;border-radius:999px;padding:4px 10px;font-size:11px;font-weight:700;cursor:pointer;background:<?= $mlLang === 'ar' ? '#C58B65' : 'transparent' ?>;color:<?= $mlLang === 'ar' ? '#fff' : '#173B3F' ?>;">AR</button>
      <button type="button" class="bo-lang-btn <?= $mlLang === 'en' ? 'active' : '' ?>" data-lang="en" style="border:0;border-radius:999px;padding:4px 10px;font-size:11px;font-weight:700;cursor:pointer;background:<?= $mlLang === 'en' ? '#C58B65' : 'transparent' ?>;color:<?= $mlLang === 'en' ? '#fff' : '#173B3F' ?>;">EN</button>
    </div>
    <a href="<?= UserController::frontUrl() ?>" class="bo-topbar-icon" title="Voir le site"><i class="fas fa-globe"></i></a>
    <a href="<?= UserController::profileUrl() ?>" class="bo-topbar-icon" title="Mon profil"><i class="fas fa-user-circle"></i></a>
    <span class="bo-topbar-user"><?= $h($admin['first_name'] . ' ' . $admin['last_name']) ?></span>
    <form method="post" action="<?= UserController::actionUrl('logout') ?>" style="margin:0;">
      <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
      <button class="bo-btn bo-btn-coral bo-btn-sm" type="submit">
        <i class="fas fa-sign-out-alt"></i> Déconnexion
      </button>
    </form>
  </div>
</header>

<div class="bo-shell">
  <aside class="bo-sidebar">
    <a class="bo-nav-link <?= $currentScript === 'index.php' ? 'active' : '' ?>" href="<?= UserController::backUrl() ?>">
      <span class="bo-nav-link-main"><i class="fas fa-tachometer-alt nav-ico"></i><span>Dashboard</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
    <a class="bo-nav-link <?= $currentScript === 'user-form.php' ? 'active' : '' ?>" href="<?= UserController::backFormUrl() ?>">
      <span class="bo-nav-link-main"><i class="fas fa-user-plus nav-ico"></i><span>Ajouter un compte</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
    <a class="bo-nav-link" href="<?= BASE_URL ?>/module-don/admin/">
      <span class="bo-nav-link-main"><i class="fas fa-hand-holding-heart nav-ico"></i><span>Back Office Dons</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
    <a class="bo-nav-link" href="<?= UserController::profileUrl() ?>">
      <span class="bo-nav-link-main"><i class="fas fa-id-badge nav-ico"></i><span>Mon profil</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
    <a class="bo-nav-link" href="<?= UserController::frontUrl() ?>">
      <span class="bo-nav-link-main"><i class="fas fa-globe nav-ico"></i><span>Voir le site</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
  </aside>

  <main class="bo-main">
