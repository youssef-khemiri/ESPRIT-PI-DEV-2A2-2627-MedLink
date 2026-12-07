<?php
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$pageTitle = $pageTitle ?? 'APPLE – Santé mentale';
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
  <?php if ($isAdmin): ?>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700&family=Montserrat:wght@500;600;700&display=swap" rel="stylesheet">
  <?php else: ?>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <?php endif; ?>
  <?php
    $cssFile = $isAdmin ? 'backoffice.css' : 'style.css';
    $cssPath = __DIR__ . '/../assets/css/' . $cssFile;
    $cssVer = is_file($cssPath) ? (string)filemtime($cssPath) : '1';
  ?>
  <link rel="stylesheet" href="<?= e($assetRoot) ?>css/<?= e($cssFile) ?>?v=<?= e($cssVer) ?>">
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
  <div class="app-shell">
    <aside class="left-sidebar">
      <a class="sidebar-brand" href="<?= e($homeUrl) ?>">
        <img src="<?= e($assetRoot) ?>img/logo.png" alt="MEDLINK">
      </a>
      <?php
        $navAvatar = $_SESSION['apple_avatar'] ?? ['name' => 'Mon avatar', 'color' => '#263653', 'emotion' => 'calme'];
        $navEmoMap = ['heureux' => '😊', 'calme' => '😌', 'fatigue' => '😴', 'stresse' => '😰', 'triste' => '😔'];
        $navEmo = $navEmoMap[$navAvatar['emotion'] ?? 'calme'] ?? '😌';
      ?>
      <a href="index.php?space=front&page=front.avatar" class="sidebar-avatar-widget" title="Personnaliser mon avatar émotionnel">
        <span class="sidebar-avatar-face" style="background: <?= e($navAvatar['color'] ?? '#263653') ?>;"><?= $navEmo ?></span>
        <span class="sidebar-avatar-meta">
          <strong><?= e($navAvatar['name'] ?? 'Mon avatar') ?></strong>
          <small>Avatar émotionnel</small>
        </span>
      </a>
      <p class="sidebar-caption"><?= e(__('nav.platform')) ?></p>
      <nav class="sidebar-nav" aria-label="Navigation principale">
        <a class="<?= $isActive('front.home') ?>" href="<?= e($homeUrl) ?>">
          <span class="sidebar-icon">⌂</span>
          <span><?= e(__('nav.home')) ?></span>
        </a>
        <a class="<?= $isActive('front.module.nutrition') ?>" href="index.php?space=front&page=front.module.nutrition">
          <span class="sidebar-icon">🥗</span>
          <span><?= e(__('nav.nutrition')) ?></span>
          <span class="nav-soon"><?= e(__('nav.soon')) ?></span>
        </a>

        <div class="sidebar-group" role="group" aria-labelledby="nav-apple-title">
          <div class="sidebar-group-title" id="nav-apple-title">
            <span class="sidebar-icon">✦</span>
            <span><?= e(__('nav.mental_apple')) ?></span>
          </div>
          <div class="sidebar-subnav">
            <a class="<?= $isActive('front.tests', 'front.test.result', 'front.test.edit') ?>" href="index.php?space=front&page=front.tests"><?= e(__('nav.my_tests')) ?></a>
            <a class="<?= $isActive('front.test.create') ?>" href="index.php?space=front&page=front.test.create"><?= e(__('nav.take_test')) ?></a>
            <a class="<?= $isActive('front.bilans', 'front.bilan.show') ?>" href="index.php?space=front&page=front.bilans"><?= e(__('nav.my_bilans')) ?></a>
            <a class="<?= $isActive('front.emotions') ?>" href="index.php?space=front&page=front.emotions">Calendrier des émotions</a>
            <a class="<?= $isActive('front.relax') ?>" href="index.php?space=front&page=front.relax">Espace anti-stress</a>
            <a class="<?= $isActive('front.journal') ?>" href="index.php?space=front&page=front.journal">Journal privé</a>
            <a class="<?= $isActive('front.questions') ?>" href="index.php?space=front&page=front.questions">Boîte à questions</a>
            <a class="<?= $isActive('front.avatar') ?>" href="index.php?space=front&page=front.avatar">Mon avatar</a>
          </div>
        </div>

        <a class="<?= $isActive('front.module.assistance') ?>" href="index.php?space=front&page=front.module.assistance">
          <span class="sidebar-icon">✚</span>
          <span><?= e(__('nav.assistance')) ?></span>
          <span class="nav-soon"><?= e(__('nav.soon')) ?></span>
        </a>
        <a class="<?= $isActive('front.module.rdv') ?>" href="index.php?space=front&page=front.module.rdv">
          <span class="sidebar-icon">◷</span>
          <span><?= e(__('nav.appointments')) ?></span>
          <span class="nav-soon"><?= e(__('nav.soon')) ?></span>
        </a>
        <a class="<?= $isActive('front.module.marketplace') ?>" href="index.php?space=front&page=front.module.marketplace">
          <span class="sidebar-icon">❖</span>
          <span><?= e(__('nav.marketplace')) ?></span>
          <span class="nav-soon"><?= e(__('nav.soon')) ?></span>
        </a>
      </nav>
      <div class="sidebar-bottom">
        <form method="post" action="index.php?space=front&page=front.lang" class="sidebar-lang-form">
          <?= Security::csrfField() ?>
          <label for="apple-lang-select" class="sidebar-lang-label"><?= e(__('nav.language')) ?></label>
          <select id="apple-lang-select" name="lang" class="sidebar-lang-select" onchange="this.form.submit()">
            <option value="fr" <?= I18n::locale() === 'fr' ? 'selected' : '' ?>>🇫🇷 Français</option>
            <option value="ar" <?= I18n::locale() === 'ar' ? 'selected' : '' ?>>🇹🇳 العربية</option>
            <option value="en" <?= I18n::locale() === 'en' ? 'selected' : '' ?>>🇬🇧 English</option>
          </select>
        </form>
        <div class="sidebar-conf">
          <span class="sidebar-dot"></span> <?= e(__('nav.confidential')) ?>
        </div>
      </div>
    </aside>
    <div class="app-content">
      <header class="front-topbar" aria-label="Barre supérieure">
        <div class="front-topbar-title">
          <span>MEDLINK ·</span> <strong><?= e(__('nav.mental_apple')) ?></strong>
        </div>
        <div class="front-topbar-actions">
          <form method="post" action="index.php?space=front&page=front.lang" class="topbar-lang-pills">
            <?= Security::csrfField() ?>
            <button type="submit" name="lang" value="fr" class="topbar-lang-btn <?= I18n::locale() === 'fr' ? 'active' : '' ?>">FR</button>
            <button type="submit" name="lang" value="ar" class="topbar-lang-btn <?= I18n::locale() === 'ar' ? 'active' : '' ?>">AR</button>
            <button type="submit" name="lang" value="en" class="topbar-lang-btn <?= I18n::locale() === 'en' ? 'active' : '' ?>">EN</button>
          </form>
          <button type="button" id="seniorModeBtn" class="topbar-pill-btn" onclick="document.body.classList.toggle('senior-mode'); localStorage.setItem('apple_senior_mode', document.body.classList.contains('senior-mode') ? '1' : '0');">
            👓 Mode senior
          </button>
          <a href="index.php?space=front&page=front.home" class="topbar-icon-btn" title="Notifications" aria-label="Notifications">
            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          </a>
          <button type="button" class="topbar-ai-btn" onclick="document.getElementById('chatToggle')?.click()">
            💬 Assistant IA
          </button>
        </div>
      </header>
      <script>if (localStorage.getItem('apple_senior_mode') === '1') document.body.classList.add('senior-mode');</script>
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
        <?php
          $dailyPositive = $GLOBALS['appleDailyPositive'] ?? null;
          $dismissedToday = ($_SESSION['apple_positive_dismissed_date'] ?? '') === date('Y-m-d');
          if (is_array($dailyPositive) && !$dismissedToday):
        ?>
          <div class="apple-positive-banner" role="status" aria-live="polite">
            <div class="apple-positive-icon" aria-hidden="true">☀</div>
            <div class="apple-positive-body">
              <span class="apple-positive-label"><?= e(__('notif.positive_title')) ?></span>
              <p class="apple-positive-text">« <?= e($dailyPositive['message'] ?? 'Prendre soin de soi commence par un petit pas.') ?> »</p>
            </div>
            <form method="post" action="index.php?space=front&page=front.positive.dismiss" class="apple-positive-dismiss">
              <?= Security::csrfField() ?>
              <button type="submit" title="Masquer pour aujourd'hui" aria-label="Masquer la notification positive du jour">×</button>
            </form>
          </div>
        <?php endif; ?>
        <?php
          $wellnessBreak = $GLOBALS['appleWellnessBreak'] ?? null;
          $wellnessDismissed = ($_SESSION['apple_wellness_dismissed_date'] ?? '') === date('Y-m-d');
          if (is_array($wellnessBreak) && !$wellnessDismissed):
        ?>
          <div class="apple-wellness-banner" role="status" aria-live="polite">
            <div class="apple-wellness-icon" aria-hidden="true">🌿</div>
            <div class="apple-positive-body">
              <span class="apple-wellness-label"><?= e(__('notif.wellness_title')) ?></span>
              <p class="apple-positive-text"><?= e($wellnessBreak['message'] ?? '') ?></p>
            </div>
            <div class="apple-wellness-actions">
              <form method="post" action="index.php?space=front&page=front.wellness.complete">
                <?= Security::csrfField() ?>
                <button type="submit" class="apple-wellness-complete-btn"><?= e(__('notif.wellness_done')) ?></button>
              </form>
              <form method="post" action="index.php?space=front&page=front.wellness.dismiss" class="apple-positive-dismiss">
                <?= Security::csrfField() ?>
                <button type="submit" title="Masquer pour aujourd'hui" aria-label="Masquer la notification pause bien-être">×</button>
              </form>
            </div>
          </div>
        <?php endif; ?>
        <?php
          $suggestion = $GLOBALS['applePersonalizedSuggestion'] ?? null;
          $suggestionDismissed = ($_SESSION['apple_suggestion_dismissed_date'] ?? '') === date('Y-m-d');
          if (is_array($suggestion) && !$suggestionDismissed):
        ?>
          <div class="apple-suggestion-banner" role="status" aria-live="polite">
            <div class="apple-suggestion-icon" aria-hidden="true">✦</div>
            <div class="apple-positive-body">
              <span class="apple-suggestion-label"><?= e(__('notif.suggestion_title')) ?></span>
              <p class="apple-positive-text"><?= e($suggestion['message'] ?? '') ?></p>
            </div>
            <div class="apple-wellness-actions">
              <a href="<?= e($suggestion['cta_url'] ?? 'index.php?space=front&page=front.home') ?>" class="apple-suggestion-cta">
                <?= e($suggestion['cta_label'] ?? 'Découvrir') ?>
              </a>
              <form method="post" action="index.php?space=front&page=front.suggestion.dismiss" class="apple-positive-dismiss">
                <?= Security::csrfField() ?>
                <button type="submit" title="Masquer pour aujourd'hui" aria-label="Masquer la suggestion personnalisée">×</button>
              </form>
            </div>
          </div>
        <?php endif; ?>
<?php endif; ?>
