<?php
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
require_once __DIR__ . '/souvenirs.php';
$pageTitle = $pageTitle ?? 'Santé mentale';
$isAdmin = defined('APP_SCOPE') && APP_SCOPE === 'admin';
$currentPage = (string)($_GET['page'] ?? ($isAdmin ? 'admin.tests' : 'front.home'));
$assetRoot = 'Views/assets/';
$homeUrl = 'index.php?space=front&page=front.home';
$isActive = static fn(string ...$pages): string => in_array($currentPage, $pages, true) ? 'active' : '';
?>
<!doctype html>
<html lang="<?= $isAdmin ? 'fr' : e(I18n::locale()) ?>"<?= (!$isAdmin && I18n::isRtl()) ? ' dir="rtl"' : '' ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="apple-csrf" content="<?= e(Security::csrfToken()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= e($assetRoot) ?>css/theme.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/theme.css') ?>">
  <?php
    $cssFile = $isAdmin ? 'backoffice.css' : 'style.css';
    $cssPath = __DIR__ . '/../assets/css/' . $cssFile;
    $cssVer = is_file($cssPath) ? (string)filemtime($cssPath) : '1';
  ?>
  <link rel="stylesheet" href="<?= e($assetRoot) ?>css/<?= e($cssFile) ?>?v=<?= e($cssVer) ?>">
<?php require_once __DIR__ . '/../../../views/shared/theme.php'; medlink_theme(!empty($isAdmin)); ?>
</head>
<body class="<?= $isAdmin ? 'vx-body' : 'front-body' ?>">
<?php if ($isAdmin): ?>
  <?php if (!Security::isAdmin() || $currentPage === 'admin.login'): ?>
    <main class="vx-auth-wrap">
  <?php else:
    $navCounts = $GLOBALS['vxNavCounts'] ?? ['pendingTests' => 0, 'draftBilans' => 0, 'notifications' => 0];
    $vxAdminNotifications = $GLOBALS['vxAdminNotifications'] ?? [];
    $vxUnreadNotifs = $GLOBALS['vxUnreadNotifs'] ?? [];
  ?>
    <div class="vx-layout-nosidebar">
      <header class="vx-navbar">
        <div class="vx-navbar-left">
          <button type="button" class="vx-mobile-toggle" id="vxMobileNavBtn" aria-expanded="false" aria-label="Menu">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>

          <nav class="vx-nav-links" id="vxNavLinks" aria-label="Navigation administration">
            <a class="vx-nav-link <?= $isActive('admin.dashboard') ?>" href="index.php?space=back&page=admin.dashboard" title="Tableau de bord">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              <span>Tableau de bord</span>
            </a>
            <a class="vx-nav-link <?= $isActive('admin.tests', 'admin.test.show') ?>" href="index.php?space=back&page=admin.tests" title="Gestion des tests">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
              <span>Tests</span>
              <?php if ($navCounts['pendingTests'] > 0): ?>
                <span class="vx-nav-count"><?= (int)$navCounts['pendingTests'] ?></span>
              <?php endif; ?>
            </a>
            <a class="vx-nav-link <?= $isActive('admin.bilans', 'admin.bilan.show', 'admin.bilan.create', 'admin.bilan.edit') ?>" href="index.php?space=back&page=admin.bilans" title="Gestion des bilans">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
              <span>Bilans</span>
              <?php if ($navCounts['draftBilans'] > 0): ?>
                <span class="vx-nav-count"><?= (int)$navCounts['draftBilans'] ?></span>
              <?php endif; ?>
            </a>
            <a class="vx-nav-link is-star <?= $isActive('admin.ai') ?>" href="index.php?space=back&page=admin.ai" title="Génération IA">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
              <span>Génération IA</span>
            </a>
          </nav>
        </div>

        <div class="vx-navbar-right">
          <form class="vx-search-wrap" action="index.php" method="get" id="vxNavbarSearchForm">
            <input type="hidden" name="space" value="back">
            <input type="hidden" name="page" value="admin.tests">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input class="vx-search-input" type="search" name="q" id="vxNavbarSearch" placeholder="Rechercher..." value="<?= e($_GET['q'] ?? '') ?>">
          </form>

          <div class="vx-notif-wrap" id="vxNotifWrap">
            <button type="button" class="vx-notif-btn" id="vxNotifToggle" aria-expanded="false" aria-controls="vxNotifMenu" title="Notifications">
              <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
              <?php if ($navCounts['notifications'] > 0): ?>
                <span class="vx-notif-badge"><?= (int)$navCounts['notifications'] ?></span>
              <?php endif; ?>
            </button>
            <div class="vx-notif-menu" id="vxNotifMenu" hidden>
              <div class="vx-notif-head">
                <strong>Notifications</strong>
                <?php if ($navCounts['notifications'] > 0): ?>
                  <form method="post" action="index.php?space=back&page=admin.notifications.read" class="vx-inline-form">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="redirect" value="<?= e(in_array($currentPage, ['admin.dashboard', 'admin.tests', 'admin.bilans', 'admin.ai'], true) ? $currentPage : 'admin.dashboard') ?>">
                    <button type="submit" class="vx-notif-mark-all">Tout marquer comme lu</button>
                  </form>
                <?php endif; ?>
              </div>
              <div class="vx-notif-list">
                <?php $notifsList = $vxAdminNotifications ?? []; ?>
                <?php if ($notifsList): ?>
                  <?php foreach ($notifsList as $n): ?>
                    <a class="vx-notif-item <?= empty($n['read']) ? 'is-unread' : '' ?>" href="index.php?space=back&page=admin.test.show&id=<?= e((int)($n['idtest'] ?? 0)) ?>">
                      <strong><?= e($n['message'] ?? 'Un nouveau test de santé mentale a été reçu.') ?></strong>
                      <span><?= e($n['detail'] ?? '') ?></span>
                      <small><?= e($n['date'] ?? '') ?></small>
                    </a>
                  <?php endforeach; ?>
                <?php else: ?>
                  <p class="vx-notif-empty">Aucune notification récente.</p>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <a href="index.php?space=front" class="vx-btn-light vx-btn-sm" style="text-decoration:none;white-space:nowrap;">Voir le site</a>
          <a href="../views/BackOffice/index.php" class="vx-btn-primary vx-btn-sm" style="text-decoration:none;white-space:nowrap;">Back Office principal</a>

          <div class="vx-profile">
            <div class="vx-profile-info">
              <strong><?= e(ucfirst((string)($_SESSION['apple_admin_user'] ?? 'Admin'))) ?></strong>
              <span>Admin</span>
            </div>
            <div class="vx-avatar"><?= e(strtoupper(substr((string)($_SESSION['apple_admin_user'] ?? 'A'), 0, 1))) ?></div>
          </div>

          <form method="post" action="index.php?space=back&page=admin.logout" class="vx-logout-form">
            <?= Security::csrfField() ?>
            <button type="submit" class="vx-logout-btn" title="Déconnexion" aria-label="Déconnexion">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </button>
          </form>
        </div>
      </header>
      <main class="vx-main">
        <?php if (!empty($vxUnreadNotifs)):
          $latestNotif = $vxUnreadNotifs[0];
        ?>
          <div class="vx-notif-banner" role="status">
            <div class="vx-notif-banner-copy">
              <span class="vx-notif-banner-dot"></span>
              <div>
                <strong><?= e($latestNotif['message'] ?? 'Un nouveau test de santé mentale a été reçu.') ?></strong>
                <span><?= count($vxUnreadNotifs) > 1 ? (count($vxUnreadNotifs) . ' nouveaux tests non lus · ') : '' ?><?= e($latestNotif['detail'] ?? '') ?></span>
              </div>
            </div>
            <div class="vx-actions-group">
              <a class="vx-btn-primary vx-btn-sm" href="index.php?space=back&page=admin.test.show&id=<?= e((int)($latestNotif['idtest'] ?? 0)) ?>">Consulter le test</a>
              <form method="post" action="index.php?space=back&page=admin.notifications.read" class="vx-inline-form">
                <?= Security::csrfField() ?>
                <input type="hidden" name="redirect" value="<?= e(in_array($currentPage, ['admin.dashboard', 'admin.tests', 'admin.bilans', 'admin.ai'], true) ? $currentPage : 'admin.dashboard') ?>">
                <button type="submit" class="vx-btn-light vx-btn-sm">Marquer comme lu</button>
              </form>
            </div>
          </div>
        <?php endif; ?>
  <?php endif; ?>
<?php else: ?>
  <div class="fo-shell">
    <?php
    require_once dirname(__DIR__, 3) . '/views/shared/chrome.php';
    $notifCount = (($_SESSION['apple_positive_dismissed_date'] ?? '') !== date('Y-m-d') ? 1 : 0)
        + (($_SESSION['apple_wellness_dismissed_date'] ?? '') !== date('Y-m-d') ? 1 : 0)
        + (($_SESSION['apple_suggestion_dismissed_date'] ?? '') !== date('Y-m-d') ? 1 : 0)
        + (empty($GLOBALS['psyRelance']) ? 0 : 1);
    $notifCount += count(apple_anniversaries_today());
    mlc_header(['bell_href' => 'index.php?space=front&page=front.notifications', 'bell_count' => $notifCount]);
    $smItems = [['label' => ['fr' => "Accueil Santé mentale", 'en' => "Mental Health Home", 'ar' => "رئيسية الصحة النفسية"][$_SESSION['lang'] ?? 'fr'] ?? "Accueil Santé mentale", 'icon' => 'fas fa-home', 'url' => $homeUrl, 'active' => (bool) $isActive('front.home')]];
    foreach ([['front.test.create', 'nav.take_test', 'fa-plus-circle'], ['front.tests', 'nav.my_tests', 'fa-folder-open'], ['front.bilans', 'nav.my_bilans', 'fa-file-medical'],
        ['front.emotions', 'nav.emotions', 'fa-smile'], ['front.relax', 'nav.relax', 'fa-spa'], ['front.journal', 'nav.journal', 'fa-book'],
        ['front.questions', 'nav.questions', 'fa-question-circle'], ['front.avatar', 'nav.avatar', 'fa-theater-masks']] as [$page, $key, $icon]) {
        $smItems[] = ['label' => __($key), 'icon' => 'fas ' . $icon, 'url' => 'index.php?space=front&page=' . $page, 'active' => (bool) $isActive($page)];
        if ($page === 'front.bilans') {
            $smItems[] = ['label' => ['fr' => 'Mes demandes', 'en' => 'My requests', 'ar' => 'طلباتي'][$_SESSION['lang'] ?? 'fr'] ?? 'Mes demandes', 'icon' => 'fas fa-calendar-check', 'url' => 'index.php?space=front&page=front.demandes', 'active' => (bool) $isActive('front.demandes')];
        }
    }
    mlc_subnav($smItems, 'Navigation Santé mentale');
    ?>

    <div class="app-content">
      <main class="module-main">
        <?php
          $goalAchievement = $_SESSION['apple_goal_achievement'] ?? null;
          if (is_string($goalAchievement) && $goalAchievement !== ''):
            unset($_SESSION['apple_goal_achievement']);
        ?>
          <div class="apple-goal-banner" role="status" aria-live="polite">
            <div class="apple-goal-icon" aria-hidden="true">★</div>
            <div class="apple-positive-body">
              <span class="apple-goal-label"><?= e(__('notif.goal_title')) ?></span>
              <p class="apple-positive-text"><?= e($goalAchievement) ?></p>
            </div>
          </div>
        <?php endif; ?>
        <?php apple_memory_recalls(); ?>
<?php endif; ?>
