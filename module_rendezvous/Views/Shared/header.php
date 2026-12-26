<?php
$pageTitle  = $pageTitle ?? 'MEDLINK — Module Rendez-vous';
$activeNav  = $activeNav ?? 'front';
$activeSide = $activeSide ?? 'dashboard';
$isBack     = ($space ?? 'front') === 'back';
$hasLogoImg = file_exists(__DIR__ . '/../assets/img/logo.png');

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
        <link rel="stylesheet" href="Views/assets/css/style.css?v=8">
    <?php endif; ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
</head>
<body class="<?= $isBack ? 'vx-body' : 'fo-body' ?>">

<?php if ($isBack): ?>
    <div class="vx-layout-nosidebar">
        <main class="vx-main">
            <!-- NAVBAR FLOTTANTE BACK OFFICE -->
            <nav class="vx-navbar">
                <div class="vx-nav-left">
                    <a href="index.php?space=back&controller=medecin&action=dashboard" class="ml-logo-nobg">
                        <img src="Views/assets/img/logo.png?v=2" alt="MEDLINK" style="height:48px;width:auto;">
                    </a>
                    <div class="vx-nav-links">
                        <a href="index.php?space=back&controller=medecin&action=dashboard" class="vx-top-link <?= $activeSide === 'dashboard' ? 'active' : '' ?>">
                            <i class="fa-solid fa-chart-line"></i> <span data-i18n="nav_dashboard">Dashboard</span>
                        </a>
                        <a href="index.php?space=back&controller=medecin&action=index" class="vx-top-link <?= $activeSide === 'medecins' ? 'active' : '' ?>">
                            <i class="fa-solid fa-user-doctor"></i> <span data-i18n="nav_doctors">Médecins</span>
                        </a>
                        <a href="index.php?space=back&controller=role_medical&action=index" class="vx-top-link <?= $activeSide === 'roles' ? 'active' : '' ?>">
                            <i class="fa-solid fa-user-nurse"></i> <span data-i18n="nav_roles">Rôles Médicaux</span>
                        </a>
                        <a href="index.php?space=back&controller=consultation&action=index" class="vx-top-link <?= $activeSide === 'consultations' ? 'active' : '' ?>">
                            <i class="fa-solid fa-calendar-check"></i> <span data-i18n="nav_consultations">Consultations</span>
                        </a>
                        <a href="index.php?space=back&controller=medecin&action=dashboard#demandes-clara" class="vx-top-link">
                            <i class="fa-solid fa-bell"></i> <span>Demandes</span>
                            <?php if ($pendingDemandesCount > 0): ?>
                                <span style="background:var(--ml-terracotta);color:#FFFFFF;font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;"><?= (int) $pendingDemandesCount ?></span>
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
                        <i class="fa-solid fa-globe"></i> <span data-i18n="nav_front">Front Office</span>
                    </a>
                </div>
            </nav>
<?php else: ?>
    <!-- HEADER FRONT OFFICE STYLE CAPTURE (FOREST + BARRE BLANCHE) -->
    <header class="ml-fo-header">
        <div class="ml-fo-top">
            <a href="index.php?space=front&controller=consultation&action=index" class="ml-logo-nobg">
                <img src="Views/assets/img/logo-white.png?v=1" alt="MEDLINK" style="height:64px;width:auto;">
            </a>

            <div class="ml-fo-top-right">
                <div class="ml-fo-info-item">
                    <span class="ml-fo-ico-circle"><i class="fa-regular fa-clock"></i></span>
                    <div>
                        <strong>Assistance 24/7</strong>
                        <small>SAMU 190 - Urgences</small>
                    </div>
                </div>
                <div class="ml-fo-info-item">
                    <span class="ml-fo-ico-circle"><i class="fa-regular fa-envelope"></i></span>
                    <div>
                        <strong>contact@medlink.tn</strong>
                        <small>Plateforme médicale</small>
                    </div>
                </div>
                <div class="ml-lang-pill ml-lang-pill-dark" role="group" aria-label="Langue">
                    <button type="button" class="ml-lang-btn active" data-ml-lang="fr">FR</button>
                    <button type="button" class="ml-lang-btn" data-ml-lang="ar">AR</button>
                    <button type="button" class="ml-lang-btn" data-ml-lang="en">EN</button>
                </div>
                <a href="index.php?space=front&controller=consultation&action=index#demandes-clara" class="ml-notif-btn ml-notif-btn-dark" title="Demandes inter-modules">
                    <i class="fa-solid fa-bell"></i>
                    <?php if ($pendingDemandesCount > 0): ?>
                        <span class="ml-notif-badge"><?= (int) $pendingDemandesCount ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>

        <nav class="ml-fo-subnav" aria-label="Navigation Rendez-vous">
            <div class="ml-fo-subnav-inner">
                <a href="index.php?space=front&controller=consultation&action=index" class="ml-fo-link <?= $activeNav === 'front' ? 'active' : '' ?>">
                    <i class="fa-solid fa-house"></i> <span>Accueil</span>
                </a>
                <a href="index.php?space=front&controller=consultation&action=form" class="ml-fo-link <?= $activeNav === 'booking' ? 'active' : '' ?>">
                    <i class="fa-solid fa-circle-plus"></i> <span>Réserver</span>
                </a>
                <a href="index.php?space=front&controller=consultation&action=index#carte-cabinets" class="ml-fo-link">
                    <i class="fa-solid fa-map-location-dot"></i> <span>Carte des Cabinets</span>
                </a>
                <a href="index.php?space=front&controller=consultation&action=index#calendrier-rdv" class="ml-fo-link">
                    <i class="fa-solid fa-calendar-days"></i> <span>Calendrier</span>
                </a>
                <a href="index.php?space=front&controller=consultation&action=index#mes-rendez-vous" class="ml-fo-link">
                    <i class="fa-solid fa-list-check"></i> <span>Mes Consultations</span>
                </a>
                <a href="index.php?space=back&controller=medecin&action=dashboard" class="ml-fo-link ml-fo-link-bo">
                    <i class="fa-solid fa-user-shield"></i> <span>Back Office</span>
                </a>
            </div>
        </nav>
    </header>

    <div id="contenu">
<?php endif; ?>
