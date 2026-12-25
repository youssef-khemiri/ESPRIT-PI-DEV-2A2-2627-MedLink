<?php
$isAdmin = (($_GET['url'] ?? '') === 'admin' || ($_GET['area'] ?? '') === 'back');
$entity = $_GET['entity'] ?? ($isAdmin ? 'demande' : 'home');
$action = $_GET['action'] ?? 'index';
$base = BASE_URL;

$cssFile = $isAdmin ? 'backoffice.css' : 'style.css';
$themeCssVer = @filemtime(__DIR__ . '/../assets/css/theme.css') ?: 1;
$cssVer = @filemtime(__DIR__ . '/../assets/css/' . $cssFile) ?: 1;
$foCssVer = @filemtime(__DIR__ . '/../assets/css/medlink-fo.css') ?: 1;
$logoVer = @filemtime(__DIR__ . '/../assets/img/medlink-logo.png') ?: 1;
$logoLightVer = @filemtime(__DIR__ . '/../assets/img/medlink-logo-light.png') ?: 1;

$navDemandeCount = isset($demandes) && is_array($demandes) ? count($demandes) : 0;
$navPendingCount = 0;
if (isset($demandes) && is_array($demandes)) {
    foreach ($demandes as $dItem) {
        if (($dItem['statut'] ?? '') === 'En attente') $navPendingCount++;
    }
}
$navPatientCount = isset($patients) && is_array($patients) ? count($patients) : 0;
$foNotifUnread = 0;
$foSidebarPatients = 0;
$foSidebarDemandes = 0;
if (!$isAdmin) {
    if (class_exists('Notification')) {
        try { $foNotifUnread = (new Notification())->unreadCount(); } catch (Throwable $e) { $foNotifUnread = 0; }
    }
    if (class_exists('Patient')) {
        try { $foSidebarPatients = count((new Patient())->all()); } catch (Throwable $e) { $foSidebarPatients = 0; }
    }
    if (class_exists('DemandeAssistance')) {
        try { $foSidebarDemandes = count((new DemandeAssistance())->all()); } catch (Throwable $e) { $foSidebarDemandes = 0; }
    }
}
?>
<!doctype html>
<html lang="<?= Lang::current() ?>" dir="<?= Lang::isRtl() ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars(__('page_title')) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,500&display=swap" rel="stylesheet">
  <?php if (!$isAdmin): ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= $base ?>/Views/assets/css/theme.css?v=<?= $themeCssVer ?>">
  <link rel="stylesheet" href="<?= $base ?>/Views/assets/css/<?= $cssFile ?>?v=<?= $cssVer ?>">
  <?php if (!$isAdmin): ?>
    <link rel="stylesheet" href="<?= $base ?>/Views/assets/css/medlink-fo.css?v=<?= $foCssVer ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body class="<?= $isAdmin ? 'vx-body' : 'fo-body' ?>">
<?php if (!$isAdmin): ?>
  <div class="fo-shell">
    <div class="fo-main">
      <header class="fo-header">
        <div class="fo-header-top">
          <div class="fo-header-inner">
            <a href="<?= $base ?>/index.php" class="fo-brand-pill">
              <img src="<?= $base ?>/Views/assets/img/medlink-logo-light.png?v=<?= $logoLightVer ?>" alt="MEDLINK">
            </a>

            <div class="fo-header-utils">
              <div class="fo-header-info">
                <span class="fo-header-info-icon"><i class="far fa-clock" aria-hidden="true"></i></span>
                <div class="fo-header-info-text">
                  <strong><?= htmlspecialchars(__('hdr_247')) ?></strong>
                  <span><?= htmlspecialchars(__('hdr_samu')) ?></span>
                </div>
              </div>

              <div class="fo-header-info">
                <span class="fo-header-info-icon"><i class="far fa-envelope" aria-hidden="true"></i></span>
                <div class="fo-header-info-text">
                  <strong>contact@medlink.tn</strong>
                  <span><?= htmlspecialchars(__('hdr_platform')) ?></span>
                </div>
              </div>

              <div class="lang-switch" aria-label="Langue">
                <?php foreach (['fr' => 'FR', 'ar' => 'AR', 'en' => 'EN'] as $lc => $ll): ?>
                  <a href="<?= htmlspecialchars(Lang::switchUrl($lc)) ?>" class="<?= Lang::current() === $lc ? 'active' : '' ?>"><?= $ll ?></a>
                <?php endforeach; ?>
              </div>

              <a href="<?= $base ?>/index.php?entity=notification" id="fo-notif-bell" class="fo-notif-bell" title="<?= htmlspecialchars(__('nav_notifications')) ?>">
                <i class="fas fa-bell" aria-hidden="true"></i>
                <span id="fo-notif-badge" class="fo-notif-badge" <?= $foNotifUnread > 0 ? '' : 'hidden' ?>><?= $foNotifUnread ?></span>
              </a>
            </div>
          </div>
        </div>

        <nav class="fo-subnav" aria-label="<?= htmlspecialchars(__('nav_assistance_group')) ?>">
          <div class="fo-header-inner fo-subnav-inner">
            <a href="<?= $base ?>/index.php" class="<?= ($entity === 'home' && $action === 'index') ? 'active' : '' ?>">
              <i class="fas fa-home" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_home')) ?></span>
            </a>
            <a href="<?= $base ?>/index.php?entity=demande&action=create" class="<?= ($entity === 'demande' && $action === 'create') ? 'active' : '' ?>">
              <i class="fas fa-plus-circle" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_create_demande')) ?></span>
            </a>
            <a href="<?= $base ?>/index.php?entity=patient&action=create" class="<?= ($entity === 'patient' && $action === 'create') ? 'active' : '' ?>">
              <i class="fas fa-user-plus" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_add_patient')) ?></span>
            </a>
            <a href="<?= $base ?>/index.php?entity=demande" class="<?= ($entity === 'demande' && $action !== 'create') ? 'active' : '' ?>">
              <i class="fas fa-clipboard-list" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_my_demandes')) ?></span>
              <?php if ($foSidebarDemandes > 0): ?>
                <span class="fo-subnav-badge"><?= $foSidebarDemandes ?></span>
              <?php endif; ?>
            </a>
            <a href="<?= $base ?>/index.php?entity=patient" class="<?= ($entity === 'patient' && $action !== 'create') ? 'active' : '' ?>">
              <i class="fas fa-users" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_my_patients')) ?></span>
            </a>
            <a href="<?= $base ?>/index.php?entity=notification" class="<?= ($entity === 'notification') ? 'active' : '' ?>">
              <i class="fas fa-bell" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_notifications')) ?></span>
              <?php if ($foNotifUnread > 0): ?>
                <span class="fo-subnav-badge"><?= $foNotifUnread ?></span>
              <?php endif; ?>
            </a>
            <a href="<?= $base ?>/index.php?url=admin" class="fo-subnav-backoffice">
              <i class="fas fa-user-shield" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('hdr_backoffice')) ?></span>
            </a>
          </div>
        </nav>
      </header>
      <main id="contenu">
<?php else: ?>
  <div class="vx-layout-nosidebar">
    <main class="vx-main">
      <header class="vx-navbar">
        <div class="vx-navbar-left">
          <a href="<?= $base ?>/index.php?url=admin" class="vx-brand-inline">
            <img src="<?= $base ?>/Views/assets/img/medlink-logo.png?v=<?= $logoVer ?>" alt="MEDLINK" style="height:44px;width:auto;display:block;object-fit:contain;">
          </a>
          <nav class="vx-top-links">
            <a href="<?= $base ?>/index.php?url=admin" class="vx-top-link <?= (!in_array($entity, ['patient', 'intervenant', 'calendrier'], true)) ? 'active' : '' ?>">
              <span><?= htmlspecialchars(__('admin_demandes')) ?> (<?= $navDemandeCount ?>)</span>
              <?php if ($navPendingCount > 0): ?>
                <span class="vx-top-badge"><?= $navPendingCount ?></span>
              <?php endif; ?>
            </a>
            <a href="<?= $base ?>/index.php?url=admin&entity=patient" class="vx-top-link <?= ($entity === 'patient') ? 'active' : '' ?>">
              <span><?= htmlspecialchars(__('admin_patients')) ?> (<?= $navPatientCount ?>)</span>
            </a>
            <a href="<?= $base ?>/index.php?url=admin&entity=intervenant" class="vx-top-link <?= ($entity === 'intervenant') ? 'active' : '' ?>">
              <span>🚑 Équipes & Chauffeurs</span>
            </a>
            <a href="<?= $base ?>/index.php?url=admin&entity=calendrier" class="vx-top-link <?= ($entity === 'calendrier') ? 'active' : '' ?>">
              <span>📅 Calendrier RDV</span>
            </a>
            <a href="<?= $base ?>/index.php" class="vx-top-link"><?= htmlspecialchars(__('admin_portal')) ?></a>
          </nav>
        </div>

        <div class="vx-navbar-right">
          <div class="lang-switch" aria-label="Langue">
            <?php foreach (['fr' => 'FR', 'ar' => 'AR', 'en' => 'EN'] as $lc => $ll): ?>
              <a href="<?= htmlspecialchars(Lang::switchUrl($lc)) ?>" class="<?= Lang::current() === $lc ? 'active' : '' ?>"><?= $ll ?></a>
            <?php endforeach; ?>
          </div>
          <input type="search" id="vx-table-search" class="vx-search-input" placeholder="<?= htmlspecialchars(__('admin_search')) ?>" aria-label="<?= htmlspecialchars(__('admin_search')) ?>">
          <a href="<?= $base ?>/index.php?url=admin#vx-demandes-table" id="vx-pending-bell" class="vx-bell" title="Demandes en attente">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
            <?php if ($navPendingCount > 0): ?>
              <span class="vx-bell-badge"><?= $navPendingCount ?></span>
            <?php endif; ?>
          </a>
          <div class="vx-user">
            <div class="vx-user-info">
              <span class="vx-user-name"><?= htmlspecialchars(__('admin_role')) ?></span>
              <span class="vx-user-role">MediCare</span>
            </div>
            <div class="vx-avatar">
              <span>MC</span>
              <span class="vx-online-dot"></span>
            </div>
          </div>
        </div>
      </header>
      <section class="vx-content">
<?php endif; ?>
