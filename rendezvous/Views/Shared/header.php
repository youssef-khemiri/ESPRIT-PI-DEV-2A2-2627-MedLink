<?php
$pageTitle  = $pageTitle ?? 'MEDLINK — Module Rendez-vous';
$activeNav  = $activeNav ?? 'front';
$activeSide = $activeSide ?? 'dashboard';
$isBack     = ($space ?? 'front') === 'back';
$hasLogoImg = file_exists(__DIR__ . '/../assets/img/logo.png');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <?php if ($isBack): ?>
        <link rel="stylesheet" href="Views/assets/css/backoffice.css?v=6">
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <?php else: ?>
        <link rel="stylesheet" href="Views/assets/css/style.css?v=7">
    <?php endif; ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
</head>
<body class="<?= $isBack ? 'bo-body' : 'medlink-body' ?>">

<?php if ($isBack): ?>
    <!-- TOPBAR BACK OFFICE -->
    <header class="bo-topbar">
        <div class="bo-topbar-left">
            <a href="index.php?space=back&controller=medecin&action=dashboard" class="bo-logo-pill">
                <?php if ($hasLogoImg): ?>
                    <img src="Views/assets/img/logo.png" alt="MEDLINK">
                <?php else: ?>
                    <i class="fa-solid fa-heart-pulse" style="color:#FF5A4E;"></i>
                <?php endif; ?>
                <strong>MED<span>LINK</span></strong>
            </a>
            <span class="bo-topbar-title">Back Office</span>
        </div>
        <div class="bo-topbar-right">
            <a href="index.php?space=front&controller=consultation&action=index" class="bo-topbar-icon-link" title="Voir le Front Office">
                <i class="fa-solid fa-globe"></i>
            </a>
            <?php $boUser = current_user(); ?>
            <span class="bo-admin-badge">
                <i class="fa-regular fa-circle-user"></i>
                <?= $boUser ? htmlspecialchars($boUser['first_name'] . ' ' . $boUser['last_name']) : 'Admin MEDLINK' ?>
            </span>
            <a href="index.php?space=front&controller=consultation&action=index" class="bo-exit-btn">
                <i class="fa-solid fa-globe"></i> Front Office
            </a>
            <?php if (USERS_APP && $boUser): ?>
            <form method="POST" action="<?= htmlspecialchars(logout_url()) ?>" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="bo-exit-btn" style="cursor:pointer;">
                    <i class="fa-solid fa-right-from-bracket"></i> Déconnexion
                </button>
            </form>
            <?php endif; ?>
        </div>
    </header>
    <div class="bo-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="bo-main">
<?php else: ?>
    <!-- SHELL FRONT OFFICE -->
    <div class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="fo-main">
<?php endif; ?>
