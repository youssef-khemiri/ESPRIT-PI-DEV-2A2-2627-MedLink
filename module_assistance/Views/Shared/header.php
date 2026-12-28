
<?php
$isAdmin = (($_GET['area'] ?? '') === 'back');
$entity = $_GET['entity'] ?? ($isAdmin ? 'demande' : 'home');
$action = $_GET['action'] ?? 'index';
$base = BASE_URL;

$assistanceUrl = $base . '/views/FrontOffice/assistance.php';
$adminAssistanceUrl = $base . '/views/BackOffice/assistance.php';
$assetsUrl = $base . '/module_assistance/Views/assets';

$userId = (int)($_SESSION['user_id'] ?? 0);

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
        if (($dItem['statut'] ?? '') === 'En attente') {
            $navPendingCount++;
        }
    }
}

$navPatientCount = isset($patients) && is_array($patients) ? count($patients) : 0;

$foNotifUnread = 0;
$foSidebarPatients = 0;
$foSidebarDemandes = 0;

if (!$isAdmin && $userId > 0) {
    try {
        if (class_exists('Notification')) {
            $foNotifUnread = (new Notification())->unreadCountByUser($userId);
        }

        if (class_exists('Patient')) {
            $foSidebarPatients = count((new Patient())->allByUser($userId));
        }

        if (class_exists('DemandeAssistance')) {
            $foSidebarDemandes = count((new DemandeAssistance())->allByUser($userId));
        }
    } catch (Throwable $e) {
        error_log('MEDLink Assistance header: ' . $e->getMessage());
    }
}

$siteUser = null;
$siteCsrf = '';
$sitePhoto = null;
$siteInitial = 'M';
$isSiteAdmin = $isAdmin;
$siteModules = [
    ['title' => __('mod_nutrition'), 'href' => $base . '/views/FrontOffice/nutrition.php', 'soon' => true],
    ['title' => __('mod_marketplace'), 'href' => $base . '/views/FrontOffice/marketplace.php', 'soon' => true],
    ['title' => __('mod_dons'), 'href' => $base . '/views/FrontOffice/dons.php', 'soon' => true],
    ['title' => __('mod_mental'), 'href' => $base . '/views/FrontOffice/sante-mentale.php', 'soon' => true],
    ['title' => __('nav_assistance_group'), 'href' => $assistanceUrl, 'soon' => false, 'active' => true],
    ['title' => __('mod_rdv'), 'href' => $base . '/views/FrontOffice/rendez-vous.php', 'soon' => true],
];

if (class_exists('UserController')) {
    try {
        $siteUc = new UserController();
        $siteUser = $siteUc->currentUser();
        $siteCsrf = $siteUc->csrfToken();
        if ($siteUser) {
            $sitePhoto = UserController::photoUrl($siteUser['photo'] ?? null);
            $siteInitial = mb_strtoupper(mb_substr((string)($siteUser['first_name'] ?? 'M'), 0, 1, 'UTF-8'), 'UTF-8');
            $isSiteAdmin = (($siteUser['type'] ?? '') === 'admin');
        }
    } catch (Throwable $e) {
        error_log('MEDLink UserController header: ' . $e->getMessage());
    }
}

$siteUserName = $siteUser
    ? trim((string)($siteUser['first_name'] ?? '') . ' ' . (string)($siteUser['last_name'] ?? ''))
    : 'Admin MEDLINK';
$siteLogoutAction = class_exists('UserController') ? UserController::actionUrl('logout') : ($base . '/controllers/UserController.php?action=logout');
$siteFrontUrl = class_exists('UserController') ? UserController::frontUrl() : ($base . '/views/FrontOffice/index.php');
$siteBackUrl = class_exists('UserController') ? UserController::backUrl() : ($base . '/views/BackOffice/index.php');
$siteBackFormUrl = class_exists('UserController') ? UserController::backFormUrl() : ($base . '/views/BackOffice/user-form.php');
$siteProfileUrl = class_exists('UserController') ? UserController::profileUrl() : ($base . '/views/FrontOffice/profile.php');
$siteLogoUrl = $base . '/views/assets/medlink-logo.png?v=' . (@filemtime(__DIR__ . '/../../../views/assets/medlink-logo.png') ?: 1);
$siteLogoDarkUrl = $base . '/views/assets/medlink-logo-dark.png?v=' . (@filemtime(__DIR__ . '/../../../views/assets/medlink-logo-dark.png') ?: 1);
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
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <link rel="stylesheet" href="<?= $assetsUrl ?>/css/theme.css?v=<?= $themeCssVer ?>">
  <link rel="stylesheet" href="<?= $assetsUrl ?>/css/<?= $cssFile ?>?v=<?= $cssVer ?>">

  <?php if (!$isAdmin): ?>
    <link rel="stylesheet" href="<?= $assetsUrl ?>/css/medlink-fo.css?v=<?= $foCssVer ?>">
  <?php endif; ?>

  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>

<body class="<?= $isAdmin ? 'vx-body' : 'fo-body' ?>">

<?php if (!$isAdmin): ?>

  <div class="fo-shell">
    <div class="fo-main">

      <header class="fo-header">

        <!-- Navbar principale MEDLINK (Photo 5) -->
        <div class="ml-site-header">
          <div class="ml-site-container">
            <div class="ml-site-topbar">
              <a href="<?= htmlspecialchars($siteFrontUrl) ?>" class="ml-logo-box" aria-label="MEDLINK">
                <img src="<?= htmlspecialchars($siteLogoUrl) ?>" alt="MEDLINK">
              </a>

              <div class="ml-topbar-right">
                <div class="ml-contact-item">
                  <span class="ml-contact-icon"><i class="far fa-clock" aria-hidden="true"></i></span>
                  <div>
                    <strong><?= htmlspecialchars(__('hdr_247')) ?></strong>
                    <span><?= htmlspecialchars(__('hdr_samu')) ?></span>
                  </div>
                </div>

                <div class="ml-contact-item">
                  <span class="ml-contact-icon"><i class="far fa-envelope" aria-hidden="true"></i></span>
                  <div>
                    <strong>contact@medlink.tn</strong>
                    <span><?= htmlspecialchars(__('hdr_platform')) ?></span>
                  </div>
                </div>

                <div class="ml-contact-item">
                  <span class="ml-contact-icon"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></span>
                  <div>
                    <strong><?= htmlspecialchars(__('hdr_location')) ?></strong>
                    <span><?= htmlspecialchars(__('hdr_care')) ?></span>
                  </div>
                </div>

                <div class="ml-topbar-controls">
                  <div class="ml-lang-switch" role="group" aria-label="Choix de la langue">
                    <?php foreach (['fr' => 'FR', 'ar' => 'AR', 'en' => 'EN'] as $lc => $ll): ?>
                      <a href="<?= htmlspecialchars(Lang::switchUrl($lc)) ?>"
                         class="ml-lang-btn <?= Lang::current() === $lc ? 'active' : '' ?>">
                        <?= $ll ?>
                      </a>
                    <?php endforeach; ?>
                  </div>

                  <a href="<?= $assistanceUrl ?>?entity=notification"
                     id="fo-notif-bell"
                     class="ml-notif-btn"
                     aria-label="<?= htmlspecialchars(__('nav_notifications')) ?>"
                     title="<?= htmlspecialchars(__('nav_notifications')) ?>">
                    <i class="fas fa-bell" aria-hidden="true"></i>
                    <span id="fo-notif-badge"
                          class="ml-notif-badge"
                          <?= $foNotifUnread > 0 ? '' : 'hidden' ?>>
                      <?= $foNotifUnread ?>
                    </span>
                  </a>
                </div>
              </div>
            </div>

            <nav class="ml-site-navbar" aria-label="Navigation principale MEDLINK">
              <button type="button" id="mlMobileToggle" class="ml-mobile-toggle" aria-label="Menu" aria-expanded="false">
                <i class="fas fa-bars" aria-hidden="true"></i>
              </button>

              <div class="ml-nav-collapse" id="mlNavCollapse">
                <div class="ml-nav-links">
                  <a href="<?= htmlspecialchars($siteFrontUrl) ?>" class="ml-nav-link"><?= htmlspecialchars(__('nav_home')) ?></a>

                  <div class="ml-dropdown-wrap" id="mlModulesDropdown">
                    <button type="button" class="ml-nav-link active" id="mlModulesToggle" aria-expanded="false" aria-haspopup="true">
                      <span><?= htmlspecialchars(__('nav_pages')) ?></span>
                      <i class="fas fa-chevron-down" style="font-size:11px;" aria-hidden="true"></i>
                    </button>
                    <div class="ml-dropdown" role="menu">
                      <?php foreach ($siteModules as $mod): ?>
                        <a href="<?= htmlspecialchars($mod['href']) ?>"
                           class="ml-dropdown-item <?= !empty($mod['active']) ? 'is-active' : '' ?>"
                           role="menuitem">
                          <span class="ml-dropdown-item-left">
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                            <span><?= htmlspecialchars($mod['title']) ?></span>
                          </span>
                          <?php if (!empty($mod['soon'])): ?>
                            <span class="ml-badge-soon"><?= htmlspecialchars(__('soon')) ?></span>
                          <?php endif; ?>
                        </a>
                      <?php endforeach; ?>
                    </div>
                  </div>

                  <a href="<?= htmlspecialchars($siteProfileUrl) ?>" class="ml-nav-link"><?= htmlspecialchars(__('nav_profile')) ?></a>
                </div>

                <div class="ml-nav-user">
                  <a href="<?= htmlspecialchars($siteProfileUrl) ?>" class="ml-user-pill">
                    <?php if ($sitePhoto): ?>
                      <img class="ml-user-avatar" src="<?= htmlspecialchars($sitePhoto) ?>" alt="">
                    <?php else: ?>
                      <span class="ml-user-avatar"><?= htmlspecialchars($siteInitial) ?></span>
                    <?php endif; ?>
                    <span><?= htmlspecialchars($siteUserName) ?></span>
                  </a>

                  <form method="post" action="<?= htmlspecialchars($siteLogoutAction) ?>" style="margin:0;">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($siteCsrf) ?>">
                    <button type="submit" class="ml-logout-btn">
                      <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                      <span><?= htmlspecialchars(__('nav_logout')) ?></span>
                    </button>
                  </form>
                </div>
              </div>
            </nav>
          </div>
        </div>

        <!-- Sous-navbar du module Assistance (Photo 4) -->
        <nav class="fo-subnav" aria-label="<?= htmlspecialchars(__('nav_assistance_group')) ?>">

          <div class="fo-header-inner fo-subnav-inner">

            <a href="<?= $assistanceUrl ?>"
               class="<?= ($entity === 'home' && $action === 'index') ? 'active' : '' ?>">

              <i class="fas fa-home" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_home')) ?></span>
            </a>

            <a href="<?= $assistanceUrl ?>?entity=demande&action=create"
               class="<?= ($entity === 'demande' && $action === 'create') ? 'active' : '' ?>">

              <i class="fas fa-plus-circle" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_create_demande')) ?></span>
            </a>

            <a href="<?= $assistanceUrl ?>?entity=patient&action=create"
               class="<?= ($entity === 'patient' && $action === 'create') ? 'active' : '' ?>">

              <i class="fas fa-user-plus" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_add_patient')) ?></span>
            </a>

            <a href="<?= $assistanceUrl ?>?entity=demande"
               class="<?= ($entity === 'demande' && $action !== 'create') ? 'active' : '' ?>">

              <i class="fas fa-clipboard-list" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_my_demandes')) ?></span>

              <?php if ($foSidebarDemandes > 0): ?>
                <span class="fo-subnav-badge"><?= $foSidebarDemandes ?></span>
              <?php endif; ?>

            </a>

            <a href="<?= $assistanceUrl ?>?entity=patient"
               class="<?= ($entity === 'patient' && $action !== 'create') ? 'active' : '' ?>">

              <i class="fas fa-users" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_my_patients')) ?></span>

            </a>

            <a href="<?= $assistanceUrl ?>?entity=notification"
               class="<?= ($entity === 'notification') ? 'active' : '' ?>">

              <i class="fas fa-bell" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('nav_notifications')) ?></span>

              <?php if ($foNotifUnread > 0): ?>
                <span class="fo-subnav-badge"><?= $foNotifUnread ?></span>
              <?php endif; ?>

            </a>

          </div>
        </nav>

      </header>

      <main id="contenu">

<?php else: ?>

  <div class="vx-layout-nosidebar">
    <main class="vx-main">

      <!-- Barre flottante du module Assistance (sans sidebar, avec bouton retour Back Office principal) -->
      <header class="vx-navbar">

        <div class="vx-navbar-left">

          <a href="<?= $adminAssistanceUrl ?>" class="vx-brand-inline">
            <img src="<?= $assetsUrl ?>/img/medlink-logo.png?v=<?= $logoVer ?>"
                 alt="MEDLINK"
                 style="height:38px;width:auto;display:block;object-fit:contain;">
          </a>

          <nav class="vx-top-links">

            <a href="<?= $adminAssistanceUrl ?>"
               class="vx-top-link <?= (!in_array($entity, ['patient', 'intervenant', 'calendrier'], true)) ? 'active' : '' ?>">
              <i class="fas fa-clipboard-list" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('admin_demandes')) ?> (<?= $navDemandeCount ?>)</span>
              <?php if ($navPendingCount > 0): ?>
                <span class="vx-top-badge"><?= $navPendingCount ?></span>
              <?php endif; ?>
            </a>

            <a href="<?= $adminAssistanceUrl ?>?entity=patient"
               class="vx-top-link <?= ($entity === 'patient') ? 'active' : '' ?>">
              <i class="fas fa-users" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('admin_patients')) ?> (<?= $navPatientCount ?>)</span>
            </a>

            <a href="<?= $adminAssistanceUrl ?>?entity=intervenant"
               class="vx-top-link <?= ($entity === 'intervenant') ? 'active' : '' ?>">
              <i class="fas fa-ambulance" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('bo_teams_drivers')) ?></span>
            </a>

            <a href="<?= $adminAssistanceUrl ?>?entity=calendrier"
               class="vx-top-link <?= ($entity === 'calendrier') ? 'active' : '' ?>">
              <i class="fas fa-calendar-alt" aria-hidden="true"></i>
              <span><?= htmlspecialchars(__('bo_calendar_rdv')) ?></span>
            </a>

          </nav>
        </div>

        <div class="vx-navbar-right">

          <div class="lang-switch" aria-label="Langue">
            <?php foreach (['fr' => 'FR', 'ar' => 'AR', 'en' => 'EN'] as $lc => $ll): ?>
              <a href="<?= htmlspecialchars(Lang::switchUrl($lc)) ?>"
                 class="<?= Lang::current() === $lc ? 'active' : '' ?>">
                <?= $ll ?>
              </a>
            <?php endforeach; ?>
          </div>

          <input type="search"
                 id="vx-table-search"
                 class="vx-search-input"
                 placeholder="<?= htmlspecialchars(__('admin_search')) ?>"
                 aria-label="<?= htmlspecialchars(__('admin_search')) ?>">

          <a href="<?= $adminAssistanceUrl ?>#vx-demandes-table"
             id="vx-pending-bell"
             class="vx-bell"
             title="Demandes en attente">

            <svg width="18" height="18" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="1.9"
                 stroke-linecap="round" stroke-linejoin="round">
              <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
              <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>

            <?php if ($navPendingCount > 0): ?>
              <span class="vx-bell-badge"><?= $navPendingCount ?></span>
            <?php endif; ?>

          </a>

          <a href="<?= $assistanceUrl ?>" class="vx-pill-cta">
            <i class="fas fa-globe" aria-hidden="true"></i>
            <span><?= htmlspecialchars(__('bo_front_office')) ?></span>
          </a>

          <a href="<?= htmlspecialchars($siteBackUrl) ?>" class="vx-pill-cta">
            <i class="fas fa-home" aria-hidden="true"></i>
            <span><?= htmlspecialchars(__('bo_main_backoffice')) ?></span>
          </a>

        </div>
      </header>

      <section class="vx-content">

<?php endif; ?>
