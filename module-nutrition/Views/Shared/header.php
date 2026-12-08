<?php
/* Shared header. Set by Controller::view(): $isBackOffice, $pageTitle, $activeNav, $flash. */
$adminNav = [
    'dashboard' => ['/admin', 'fa-chart-pie', 'Tableau de bord'],
    'advice'    => ['/admin/advice', 'fa-lightbulb', 'Conseils nutritionnels'],
    'health'    => ['/admin/health', 'fa-heart-pulse', 'États de santé'],
    'bilans'    => ['/admin/bilans', 'fa-bullseye', 'Bilans objectif poids'],
];
$selectedConditions = $selectedConditions ?? [];
// Sur les pages autres que l'accueil, les liens d'ancre doivent d'abord revenir à l'accueil.
$frontPage = $frontPage ?? 'home';
$anchor = $frontPage === 'home' ? '' : BASE_URL . '/';
$extraCss = $extraCss ?? [];
$extraJs = $extraJs ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $isBackOffice && $pageTitle !== '' ? e($pageTitle) . ' — ' : '' ?>MEDLINK — Module Nutrition &amp; Diététique</title>
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&family=Playfair+Display:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<?php if ($isBackOffice):
    $cnt = $GLOBALS['adminCounts'] ?? [];
    $new = $cnt['new'] ?? ['count' => 0, 'items' => []];
    $goalLbl = ['perdre' => 'Perdre du poids', 'maintenir' => 'Maintenir son poids', 'prendre' => 'Prendre du poids'];
?>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/admin.css?v=<?= asset_version('css/admin.css') ?>">
<?php if (BO_SIDEBAR_FILE !== ''): ?>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(BO_SIDEBAR_ASSETS) ?>/bo-sidebar.css?v=<?= (int) @filemtime(dirname(BO_SIDEBAR_FILE, 2) . '/assets/bo-sidebar.css') ?>">
<?php endif; ?>
<script>try { if (localStorage.getItem('nutrition_adm_senior') === '1') document.documentElement.classList.add('adm-senior'); } catch (e) {}</script>
</head>
<body class="adm-body">
<div class="adm-shell">
<?php
if (BO_SIDEBAR_FILE !== '') {
    $usersOnBo = USERS_APP_URL !== '';
    $bo = [
        'active' => 'n-' . $activeNav, 'nutrition' => BASE_URL,
        'dashboard' => $usersOnBo ? USERS_APP_URL . '/views/BackOffice/index.php' : null,
        'form' => $usersOnBo ? USERS_APP_URL . '/views/BackOffice/user-form.php' : null,
        'profile' => $usersOnBo ? USERS_APP_URL . '/views/FrontOffice/profile.php' : null,
        'site' => $usersOnBo ? USERS_APP_URL . '/views/FrontOffice/index.php' : BASE_URL . '/',
    ];
    include BO_SIDEBAR_FILE;
}
?>
<div class="adm-page">
  <header class="adm-top">
    <div class="adm-top-row">
      <a class="adm-logo" href="<?= BASE_URL ?>/admin" aria-label="MEDLINK — Tableau de bord"><img src="<?= BASE_URL ?>/Views/assets/img/medlink-logo.png" alt="MEDLINK"></a>
      <span class="adm-vsep" aria-hidden="true"></span>
      <nav class="adm-tabs" aria-label="Navigation du Back Office">
        <a href="<?= BASE_URL ?>/admin" class="<?= $activeNav === 'dashboard' ? 'is-active' : '' ?>"<?= $activeNav === 'dashboard' ? ' aria-current="page"' : '' ?>><i class="fas fa-chart-pie"></i> Tableau de bord</a>
        <a href="<?= BASE_URL ?>/admin/advice" class="<?= $activeNav === 'advice' ? 'is-active' : '' ?>"<?= $activeNav === 'advice' ? ' aria-current="page"' : '' ?>><i class="fas fa-lightbulb"></i> Conseils (<?= (int)($cnt['advice'] ?? 0) ?>)</a>
        <a href="<?= BASE_URL ?>/admin/health" class="<?= $activeNav === 'health' ? 'is-active' : '' ?>"<?= $activeNav === 'health' ? ' aria-current="page"' : '' ?>><i class="fas fa-heart-pulse"></i> États de santé (<?= (int)($cnt['health'] ?? 0) ?>)</a>
        <a href="<?= BASE_URL ?>/admin/bilans" class="<?= $activeNav === 'bilans' ? 'is-active' : '' ?>"<?= $activeNav === 'bilans' ? ' aria-current="page"' : '' ?>><i class="fas fa-bullseye"></i> Bilans (<?= (int)($cnt['bilans'] ?? 0) ?>)<?php if ($new['count']): ?><b class="adm-tab-badge"><?= (int)$new['count'] ?></b><?php endif; ?></a>
        <a href="<?= BASE_URL ?>/" target="_blank" rel="noopener"><i class="fas fa-arrow-up-right-from-square"></i> Espace visiteur</a>
        <?php if (USERS_APP_URL !== ''): ?><a href="<?= e(USERS_APP_URL) ?>/views/BackOffice/index.php"><i class="fas fa-users-gear"></i> Utilisateurs</a><?php endif; ?>
      </nav>
    </div>
    <div class="adm-top-row adm-top-row2">
      <button type="button" class="adm-senior-btn" data-adm-senior aria-pressed="false"><i class="fas fa-glasses"></i> Mode senior</button>
      <form class="adm-search" method="get" action="<?= BASE_URL ?>/admin/advice" role="search">
        <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Rechercher un conseil…" aria-label="Rechercher un conseil">
      </form>
      <div class="adm-bell-wrap">
        <button type="button" class="adm-bell" data-adm-bell aria-expanded="false" aria-label="Nouveaux bilans (<?= (int)$new['count'] ?>)"><i class="fas fa-bell"></i><?php if ($new['count']): ?><b><?= (int)$new['count'] ?></b><?php endif; ?></button>
        <div class="adm-bell-panel" hidden>
          <strong>Nouveaux bilans</strong>
          <?php if (!$new['count']): ?><p class="adm-bell-ok"><i class="fas fa-circle-check"></i> Aucun nouveau bilan.</p><?php endif; ?>
          <?php foreach ($new['items'] as $nb):
            $who = trim(($nb['prenom'] ?? '') . ' ' . ($nb['nom'] ?? '')); ?>
            <a href="<?= BASE_URL ?>/admin/bilans"><i class="fas fa-bullseye"></i><span><b>Bilan n° <?= (int)$nb['id_bilan'] ?> · <?= e($goalLbl[$nb['objectif']] ?? $nb['objectif']) ?></b><small><?= e($who !== '' ? $who . ' · ' : '') ?><?= (int)$nb['age'] ?> ans · <?= e(rtrim(rtrim((string)$nb['poids_kg'], '0'), '.')) ?> kg · <?= e(date('d/m H:i', strtotime($nb['date_bilan']))) ?></small></span></a>
          <?php endforeach; ?>
          <?php if ($new['count'] > count($new['items'])): ?><p class="adm-bell-more">+ <?= (int)($new['count'] - count($new['items'])) ?> autre(s)</p><?php endif; ?>
          <?php if ($new['count']): ?><a class="adm-bell-all" href="<?= BASE_URL ?>/admin/bilans">Voir tous les bilans</a><?php endif; ?>
        </div>
      </div>
      <?php $admUser = USERS_APP_URL !== '' ? current_user() : null; ?>
      <div class="adm-user"><div><span><?= $admUser ? e(trim($admUser['prenom'] . ' ' . $admUser['nom'])) : 'Administration' ?></span><small>Module Nutrition</small></div><span class="adm-avatar"><?= $admUser ? e(mb_strtoupper(mb_substr((string)$admUser['prenom'], 0, 1) . mb_substr((string)$admUser['nom'], 0, 1))) : 'NU' ?><i class="adm-online"></i></span></div>
    </div>
  </header>

  <div class="adm-main">
    <main class="adm-content">
<?php if ($flash): ?>
      <div class="adm-alert <?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
        <i class="fas <?= $flash['type'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i>
        <span><?= e($flash['message']) ?></span>
        <button type="button" aria-label="Fermer" onclick="this.parentNode.remove()"><i class="fas fa-xmark"></i></button>
      </div>
<?php endif; ?>
<?php else: ?>
<script>document.documentElement.classList.add('js');</script>
<?php if (SIDEBAR_FILE !== ''): ?>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(SIDEBAR_ASSETS) ?>/sidebar.css?v=<?= (int) @filemtime(dirname(SIDEBAR_FILE, 2) . '/assets/sidebar.css') ?>">
<script src="<?= e(SIDEBAR_ASSETS) ?>/sidebar.js?v=<?= (int) @filemtime(dirname(SIDEBAR_FILE, 2) . '/assets/sidebar.js') ?>" defer></script>
<?php endif; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/style.css?v=<?= asset_version('css/style.css') ?>">
<?php foreach ($extraCss as $css): ?><link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/<?= e($css) ?>?v=<?= asset_version('css/' . $css) ?>">
<?php endforeach; ?>
</head>
<body class="fo-body">
<a class="fo-skip" href="#contenu">Aller au contenu</a>
<div class="fo-shell">
<?php
// Barre latérale : exactement celle du Front Office utilisateurs (gabarit partagé), avec les pages du module dans « Nutrition ».
$usersOn = USERS_APP_URL !== '';
$navUser = $usersOn ? current_user() : null;
$sbHome = $usersOn ? USERS_APP_URL . '/views/FrontOffice/index.php' : BASE_URL . '/';
$sbSub = [
    ['icon' => 'fa-heartbeat', 'label' => 'Mon état de santé', 'url' => $anchor . '#etat-sante', 'spy' => 'etat-sante'],
    ['icon' => 'fa-utensils', 'label' => 'Dans mon assiette', 'url' => $anchor . '#conseils', 'spy' => 'conseils', 'count' => count($selectedConditions ?? [])],
    ['icon' => 'fa-book-open', 'label' => 'Mon journal', 'url' => $anchor . '#journal', 'spy' => 'journal', 'count' => count($journal ?? [])],
    ['icon' => 'fa-bullseye', 'label' => 'Mon objectif poids', 'url' => BASE_URL . '/objectif', 'active' => $frontPage === 'goal'],
    ['icon' => 'fa-lightbulb', 'label' => 'Astuces', 'url' => $anchor . '#astuces', 'spy' => 'astuces'],
    ['icon' => 'fa-wand-magic-sparkles', 'label' => 'Assistant IA', 'url' => $anchor . '#assistant', 'spy' => 'assistant'],
    ['icon' => 'fa-circle-info', 'label' => 'Information importante', 'url' => $anchor . '#information', 'spy' => 'information'],
];
if (SIDEBAR_FILE !== '') {
    $sb = [
        'home' => $sbHome, 'logo' => SIDEBAR_ASSETS . '/medlink-logo.png', 'nutrition' => BASE_URL . '/', 'open' => true, 'active' => '',
        'sub' => $sbSub, 'id' => 'foSidebar', 'class' => 'fo-sidebar',
        'profile' => $usersOn ? USERS_APP_URL . '/views/FrontOffice/profile.php' : null,
        'login' => $usersOn ? USERS_APP_URL . '/views/FrontOffice/login.php' : null,
        'back' => ($navUser && ($navUser['type'] ?? '') === 'admin') ? USERS_APP_URL . '/views/BackOffice/index.php' : null,
    ];
    if ($navUser) {
        $sb += [
            'logout' => USERS_APP_URL . '/controllers/UserController.php?action=logout',
            'csrf' => (string)($_SESSION['csrf'] ??= bin2hex(random_bytes(32))),
            'name' => trim($navUser['prenom'] . ' ' . $navUser['nom']),
            'initial' => mb_strtoupper(mb_substr((string)$navUser['prenom'], 0, 1)),
            'photo' => !empty($navUser['photo']) ? USERS_APP_URL . '/views/assets/uploads/' . rawurlencode($navUser['photo']) : null,
        ];
    }
    include SIDEBAR_FILE;
} else { ?>
  <aside class="fo-sidebar" id="foSidebar" aria-label="Menu du module Nutrition">
    <nav class="fo-nav">
      <?php foreach ($sbSub as $it): ?><a href="<?= e($it['url']) ?>"><?= e($it['label']) ?></a><?php endforeach; ?>
    </nav>
  </aside>
<?php } ?>
  <div class="fo-backdrop" data-sidebar-close></div>

  <div class="fo-main">
    <header class="fo-topbar">
      <button type="button" class="fo-burger" data-sidebar-toggle aria-controls="foSidebar" aria-expanded="false" aria-label="Ouvrir le menu"><i class="fas fa-bars"></i></button>
      <a href="<?= BASE_URL ?>/" aria-label="MEDLINK — Accueil"><img src="<?= BASE_URL ?>/Views/assets/img/medlink-logo.png" alt="MEDLINK"></a>
      <span class="fo-topbar-title">Nutrition &amp; Diététique</span>
    </header>
    <main id="contenu">
<?php endif; ?>
