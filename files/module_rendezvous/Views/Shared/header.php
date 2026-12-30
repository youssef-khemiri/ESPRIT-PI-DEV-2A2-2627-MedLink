<?php
$pageTitle  = $pageTitle ?? 'MEDLINK — Module Rendez-vous';
$activeNav  = $activeNav ?? 'front';
$activeSide = $activeSide ?? 'dashboard';
$isBack     = ($space ?? 'front') === 'back';
$hasLogoImg = file_exists(__DIR__ . '/../assets/img/logo.png');

// Vérification du rôle de l'utilisateur connecté
$isAdmin = false;
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);

if ($currentUserId > 0) {
    try {
        $authDb = new PDO(
            'mysql:host=localhost;dbname=gestion_utilisateurs;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $authQuery = $authDb->prepare(
            'SELECT type FROM users WHERE id = :id LIMIT 1'
        );
        $authQuery->execute([':id' => $currentUserId]);
        $authUser = $authQuery->fetch(PDO::FETCH_ASSOC);

        $isAdmin = ($authUser['type'] ?? '') === 'admin';
    } catch (Throwable $e) {
        $isAdmin = false;
    }
}

$pendingDemandesCount = 0;
$demandesFilePath = __DIR__ . '/../../storage/demandes_modules.json';

if (file_exists($demandesFilePath)) {
    $__dm = json_decode((string) file_get_contents($demandesFilePath), true);

    if (is_array($__dm)) {
        foreach ($__dm as $__it) {
            if (($__it['statut'] ?? 'repondue_clara') === 'en_attente') {
                $pendingDemandesCount++;
            }
        }
    }
}

if (!$isBack) {
    require_once __DIR__ . '/../../../controllers/UserController.php';
    $foController = new UserController();
    $foUser = $foController->requireLogin();
    $foCsrf = $foController->csrfToken();
    $foH = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $foPhoto = UserController::photoUrl($foUser['photo'] ?? null);
    $foInitial = mb_strtoupper(mb_substr((string) ($foUser['first_name'] ?? 'M'), 0, 1));
    $foModules = [
        ['title' => 'Nutrition', 'href' => '../views/FrontOffice/nutrition.php', 'soon' => false],
        ['title' => 'Marketplace', 'href' => '../views/FrontOffice/marketplace.php', 'soon' => false],
        ['title' => 'Dons', 'href' => '../views/FrontOffice/dons.php', 'soon' => false],
        ['title' => 'Santé mentale', 'href' => '../views/FrontOffice/sante-mentale.php', 'soon' => false],
        ['title' => "Demande d'assistance", 'href' => '../views/FrontOffice/assistance.php', 'soon' => false],
        ['title' => 'Rendez-vous', 'href' => 'index.php?space=front&controller=consultation&action=index', 'soon' => false],
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,500&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="Views/assets/css/theme.css?v=1">

    <?php if ($isBack): ?>
        <link rel="stylesheet" href="Views/assets/css/backoffice.css?v=8">
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <?php else: ?>
        <link rel="stylesheet" href="Views/assets/css/style.css?v=9">
        <style>
            .rdv-hero-nav {
                position: relative;
                z-index: 1001;
                width: 100%;
                background:
                    linear-gradient(100deg, rgba(35, 51, 39, 0.92) 0%, rgba(35, 51, 39, 0.78) 48%, rgba(45, 52, 47, 0.42) 100%),
                    url('../views/assets/hero-doctor.jpg') center 22% / cover no-repeat;
                background-color: #233327;
                color: #FFFFFF;
                font-family: 'Geist', sans-serif;
            }
            .rdv-hero-inner {
                max-width: 1200px;
                width: 100%;
                margin: 0 auto;
                padding: 0 24px;
                box-sizing: border-box;
            }
            .rdv-topbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 14px 0;
                border-bottom: 1px solid rgba(217, 225, 219, 0.18);
                gap: 20px;
            }
            .rdv-logo {
                display: inline-flex;
                align-items: center;
                flex-shrink: 0;
            }
            .rdv-logo img {
                height: 44px;
                width: auto;
                display: block;
            }
            .rdv-topbar-right {
                display: flex;
                align-items: center;
                gap: 22px;
                margin-left: auto;
                flex-wrap: nowrap;
            }
            .rdv-contact {
                display: flex;
                align-items: center;
                gap: 10px;
                white-space: nowrap;
            }
            .rdv-contact-ico {
                width: 34px;
                height: 34px;
                border-radius: 50%;
                border: 1.5px solid #52857e;
                color: #52857e;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 13px;
                flex-shrink: 0;
            }
            .rdv-contact strong {
                display: block;
                font-size: 12.5px;
                font-weight: 600;
                color: #FFFFFF;
                line-height: 1.25;
            }
            .rdv-contact span {
                display: block;
                font-size: 11px;
                color: #d9e1db;
                line-height: 1.25;
            }
            .rdv-controls {
                display: flex;
                align-items: center;
                gap: 10px;
                flex-shrink: 0;
            }
            .rdv-lang {
                display: inline-flex;
                align-items: center;
                background: rgba(255, 255, 255, 0.10);
                border: 1px solid rgba(217, 225, 219, 0.22);
                border-radius: 999px;
                padding: 2px;
                gap: 2px;
            }
            .rdv-lang-btn {
                background: transparent;
                border: none;
                color: #d9e1db;
                font-size: 11px;
                font-weight: 600;
                padding: 4px 10px;
                border-radius: 999px;
                cursor: pointer;
            }
            .rdv-lang-btn.active {
                background: #52857e;
                color: #FFFFFF;
            }
            .rdv-notif {
                position: relative;
                width: 34px;
                height: 34px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.10);
                border: 1px solid rgba(217, 225, 219, 0.22);
                color: #FFFFFF;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 13px;
                text-decoration: none;
            }
            .rdv-notif:hover {
                background: #52857e;
                border-color: #52857e;
            }
            .rdv-notif-badge {
                position: absolute;
                top: -4px;
                right: -4px;
                background: #79ada6;
                color: #233327;
                font-size: 9.5px;
                font-weight: 700;
                min-width: 16px;
                height: 16px;
                border-radius: 999px;
                border: 2px solid #233327;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 0 3px;
            }
            .rdv-navbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                min-height: 54px;
                position: relative;
            }
            .rdv-nav-links {
                display: flex;
                align-items: center;
                gap: 28px;
            }
            .rdv-nav-link {
                color: #d9e1db;
                font-size: 14px;
                font-weight: 600;
                padding: 16px 0;
                border: none;
                background: none;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 6px;
                cursor: pointer;
                white-space: nowrap;
            }
            .rdv-nav-link:hover,
            .rdv-nav-link.active {
                color: #FFFFFF;
            }
            .rdv-nav-link.active {
                box-shadow: 0 -2.5px 0 0 #52857e inset;
            }
            .rdv-dd-wrap {
                position: relative;
            }
            .rdv-dd-menu {
                position: absolute;
                top: 100%;
                left: 0;
                width: 260px;
                background: #FFFFFF;
                border: 1px solid #d9e1db;
                border-top: 3px solid #52857e;
                border-radius: 0 0 12px 12px;
                box-shadow: 0 12px 30px rgba(35, 51, 39, 0.16);
                padding: 6px 0;
                display: none;
                z-index: 2000;
            }
            .rdv-dd-wrap.open .rdv-dd-menu {
                display: block;
            }
            .rdv-dd-item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 11px 16px;
                color: #253128;
                font-size: 13.5px;
                font-weight: 500;
                text-decoration: none;
                border-bottom: 1px solid #f4f5f4;
            }
            .rdv-dd-item:last-child { border-bottom: none; }
            .rdv-dd-item:hover { background: #F5F7F6; color: #233327; }
            .rdv-dd-item i { color: #52857e; font-size: 10px; margin-right: 8px; }
            .rdv-soon {
                border-radius: 999px;
                background: rgba(196, 208, 178, 0.25);
                color: #233327;
                font-size: 10px;
                font-weight: 600;
                padding: 2px 8px;
            }
            .rdv-nav-user {
                display: flex;
                align-items: center;
                gap: 10px;
                margin-left: auto;
            }
            .rdv-user-pill {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 4px 12px 4px 4px;
                border-radius: 999px;
                background: rgba(255, 255, 255, 0.12);
                border: 1px solid rgba(217, 225, 219, 0.24);
                color: #FFFFFF;
                font-size: 13px;
                font-weight: 600;
                text-decoration: none;
            }
            .rdv-user-avatar {
                width: 28px;
                height: 28px;
                border-radius: 50%;
                background: #52857e;
                color: #FFFFFF;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 12px;
                font-weight: 700;
                object-fit: cover;
            }
            .rdv-logout-btn {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                padding: 8px 16px;
                border-radius: 10px;
                background: #52857e;
                color: #FFFFFF;
                border: none;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
            }
            .rdv-logout-btn:hover { background: #47736d; }
            .ml-fo-header {
                position: relative;
                z-index: 100;
                background: #FFFFFF;
                box-shadow: 0 2px 10px rgba(35, 51, 39, 0.06);
            }
            .ml-fo-subnav-inner {
                max-width: 1200px;
                margin: 0 auto;
                padding: 10px 24px;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-wrap: nowrap;
                gap: 8px;
            }
            /* Masquer le bandeau Google Translate */
            .goog-te-banner-frame.skiptranslate,
            iframe.skiptranslate,
            #google_translate_element {
                display: none !important;
                visibility: hidden !important;
                height: 0 !important;
            }
            body {
                top: 0 !important;
            }
        </style>
    <?php endif; ?>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<?php require_once __DIR__ . '/../../../views/shared/theme.php'; medlink_theme($isBack); ?>
</head>

<body class="<?= $isBack ? 'vx-body' : 'fo-body' ?>">

<?php if ($isBack): ?>

    <div class="vx-layout-nosidebar">
        <main class="vx-main">

            <!-- NAVBAR BACK OFFICE RENDEZ-VOUS -->
            <nav class="vx-navbar">

                <div class="vx-nav-left">

                    <a href="index.php?space=back&controller=medecin&action=dashboard" class="ml-logo-nobg">
                        <img src="Views/assets/img/logo.png?v=2" alt="MEDLINK" style="height:48px;width:auto;">
                    </a>

                    <div class="vx-nav-links">

                        <a href="index.php?space=back&controller=medecin&action=dashboard" class="vx-top-link <?= $activeSide === 'dashboard' ? 'active' : '' ?>">
                            <i class="fa-solid fa-chart-line"></i>
                            <span data-i18n="nav_dashboard">Dashboard</span>
                        </a>

                        <a href="index.php?space=back&controller=medecin&action=index" class="vx-top-link <?= $activeSide === 'medecins' ? 'active' : '' ?>">
                            <i class="fa-solid fa-user-doctor"></i>
                            <span data-i18n="nav_doctors">Médecins</span>
                        </a>

                        <a href="index.php?space=back&controller=role_medical&action=index" class="vx-top-link <?= $activeSide === 'roles' ? 'active' : '' ?>">
                            <i class="fa-solid fa-user-nurse"></i>
                            <span data-i18n="nav_roles">Rôles Médicaux</span>
                        </a>

                        <a href="index.php?space=back&controller=consultation&action=index" class="vx-top-link <?= $activeSide === 'consultations' ? 'active' : '' ?>">
                            <i class="fa-solid fa-calendar-check"></i>
                            <span data-i18n="nav_consultations">Consultations</span>
                        </a>

                        <a href="index.php?space=back&controller=medecin&action=dashboard#demandes-clara" class="vx-top-link">
                            <i class="fa-solid fa-bell"></i>
                            <span>Demandes</span>

                            <?php if ($pendingDemandesCount > 0): ?>
                                <span style="background:var(--ml-terracotta);color:#FFFFFF;font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;">
                                    <?= (int) $pendingDemandesCount ?>
                                </span>
                            <?php endif; ?>
                        </a>

                    </div>
                </div>

                <div class="ml-topbar-controls">

                    <div class="ml-lang-pill" role="group" aria-label="Langue">
                        <button type="button" class="ml-lang-btn active" data-ml-lang="fr">FR</button>
                        <button type="button" class="ml-lang-btn" data-ml-lang="ar">AR</button>
                        <button type="button" class="ml-lang-btn" data-ml-lang="en">EN</button>
                    </div>

                    <a href="index.php?space=front&controller=consultation&action=index" class="vx-btn-primary vx-btn-sm">
                        <i class="fa-solid fa-globe"></i>
                        <span data-i18n="nav_front">Front Office</span>
                    </a>

                    <a href="../views/BackOffice/index.php" class="vx-btn-primary vx-btn-sm">
                        <i class="fa-solid fa-house"></i>
                        Back Office principal
                    </a>

                </div>
            </nav>

<?php else: ?>

    <!-- NAVBAR VERTE MEDLINK -->
    <?php
    require_once dirname(__DIR__, 3) . '/views/shared/chrome.php';
    mlc_header(['bell_href' => 'index.php?space=front&controller=consultation&action=index#demandes-clara', 'bell_count' => $pendingDemandesCount]);
    ?>
    <div id="google_translate_element" style="display:none;"></div>
    <script>
    function googleTranslateElementInit() {
      if (window.google && google.translate) {
        new google.translate.TranslateElement({
          pageLanguage: 'fr',
          includedLanguages: 'fr,ar,en',
          autoDisplay: false
        }, 'google_translate_element');
      }
    }
    (function () {
      var dd = document.getElementById('rdvPagesDD');
      var btn = document.getElementById('rdvPagesBtn');
      if (dd && btn) {
        btn.addEventListener('click', function (e) {
          e.stopPropagation();
          var open = dd.classList.toggle('open');
          btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
          if (!dd.contains(e.target)) {
            dd.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
          }
        });
      }
      var langBtns = document.querySelectorAll('.rdv-lang-btn');
      function setGoogleCookie(lang) {
        var val = (lang === 'fr') ? '/fr/fr' : '/fr/' + lang;
        document.cookie = 'googtrans=' + val + '; path=/';
        document.cookie = 'googtrans=' + val + '; path=/; domain=' + window.location.hostname;
      }
      function triggerGoogleTranslate(lang) {
        setGoogleCookie(lang);
        var select = document.querySelector('select.goog-te-combo');
        if (select) {
          select.value = lang;
          select.dispatchEvent(new Event('change'));
          return true;
        }
        return false;
      }
      function applyLang(lang, fromClick) {
        langBtns.forEach(function (b) { b.classList.toggle('active', b.dataset.lang === lang); });
        document.documentElement.lang = lang;
        document.documentElement.dir = (lang === 'ar') ? 'rtl' : 'ltr';
        localStorage.setItem('medlink_lang', lang);
        localStorage.setItem('ml_lang', lang);
        if (window.mlApplyLanguage) {
          window.mlApplyLanguage(lang);
        }
        if (fromClick) {
          var ok = triggerGoogleTranslate(lang);
          if (!ok && lang === 'fr') {
            document.cookie = 'googtrans=; path=/; max-age=0';
            window.location.reload();
          }
        }
      }
      applyLang(localStorage.getItem('medlink_lang') || localStorage.getItem('ml_lang') || 'fr', false);
      langBtns.forEach(function (b) {
        b.addEventListener('click', function () { applyLang(b.dataset.lang || 'fr', true); });
      });
    })();
    </script>
    <script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

    <!-- HEADER FRONT OFFICE : uniquement la navbar blanche -->
    <?php
    $rdvUrl = 'index.php?space=front&controller=consultation&action=';
    mlc_subnav([
        ['label' => 'Accueil Rendez-vous', 'icon' => 'fa-solid fa-house', 'url' => $rdvUrl . 'index', 'active' => $activeNav === 'front'],
        ['label' => 'Réserver', 'icon' => 'fa-solid fa-circle-plus', 'url' => $rdvUrl . 'form', 'active' => $activeNav === 'booking'],
        ['label' => 'Carte des Cabinets', 'icon' => 'fa-solid fa-map-location-dot', 'url' => $rdvUrl . 'index#carte-cabinets'],
        ['label' => 'Calendrier', 'icon' => 'fa-solid fa-calendar-days', 'url' => $rdvUrl . 'index#calendrier-rdv'],
        ['label' => 'Mes Consultations', 'icon' => 'fa-solid fa-list-check', 'url' => $rdvUrl . 'index#mes-rendez-vous'],
    ], 'Navigation Rendez-vous');
    ?>

    <div id="contenu">

<?php endif; ?>