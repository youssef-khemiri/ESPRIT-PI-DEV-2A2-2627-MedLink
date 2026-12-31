<?php
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MEDLINK — Back Office</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<?php if (!empty($withProfileCss)): // avant backoffice.css, qui reste prioritaire ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/frontoffice.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/frontoffice.css') ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/backoffice.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/backoffice.css') ?>">
<script src="<?= BASE_URL ?>/views/assets/i18n.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/i18n.js') ?>" defer></script>
<?php require_once __DIR__ . '/../shared/theme.php'; medlink_theme(true); ?>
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
    <?php require __DIR__ . '/../_lang_switch.php'; ?>
    <a href="<?= UserController::frontUrl() ?>" class="bo-topbar-icon" title="Voir le site"><i class="fas fa-globe"></i></a>
    <a class="bo-topbar-user" href="<?= UserController::backProfileUrl() ?>" style="color:inherit;text-decoration:none;"><?= $h($admin['first_name'] . ' ' . $admin['last_name']) ?></a>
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
    <a class="bo-nav-link" href="<?= BASE_URL ?>/module-nutrition/admin">
      <span class="bo-nav-link-main"><i class="fas fa-apple-alt nav-ico"></i><span>Back Office Nutrition</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
    <a class="bo-nav-link" href="<?= BASE_URL ?>/santementale/index.php?space=back&amp;page=admin.dashboard">
      <span class="bo-nav-link-main"><i class="fas fa-brain nav-ico"></i><span>Back Office Santé mentale</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
    <a class="bo-nav-link" href="<?= BASE_URL ?>/marketplace/index.php?page=dashboard">
      <span class="bo-nav-link-main"><i class="fas fa-shopping-bag nav-ico"></i><span>Back Office Marketplace</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
    <a class="bo-nav-link" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande">
      <span class="bo-nav-link-main"><i class="fas fa-hand-holding-medical nav-ico"></i><span>Back Office Assistance</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
    <a class="bo-nav-link" href="<?= BASE_URL ?>/module-don/admin/">
      <span class="bo-nav-link-main"><i class="fas fa-hand-holding-heart nav-ico"></i><span>Back Office Dons</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
    <a class="bo-nav-link" href="<?= BASE_URL ?>/module_rendezvous/index.php?space=back&amp;controller=medecin&amp;action=dashboard">
      <span class="bo-nav-link-main"><i class="fas fa-calendar-check nav-ico"></i><span>Back Office Rendez-vous</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>
    <a class="bo-nav-link" href="<?= UserController::frontUrl() ?>">
      <span class="bo-nav-link-main"><i class="fas fa-globe nav-ico"></i><span>Voir le site</span></span>
      <i class="fas fa-chevron-right" style="font-size:10px;"></i>
    </a>

  </aside>

  <main class="bo-main">
