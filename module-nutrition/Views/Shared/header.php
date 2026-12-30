<?php
/* Shared header. Set by Controller::view(): $isBackOffice, $pageTitle, $activeNav, $flash. */
$adminNav = [
    'dashboard' => ['/admin', 'fa-chart-pie', 'Tableau de bord'],
    'advice'    => ['/admin/advice', 'fa-lightbulb', 'Conseils nutritionnels'],
    'health'    => ['/admin/health', 'fa-heart-pulse', 'États de santé'],
    'recipes'   => ['/admin/recipes', 'fa-utensils', 'Recettes'],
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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,500&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>/Views/assets/img/medlink-mark.png">
<?php if (!$isBackOffice): ?>
<?php endif; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<?php if ($isBackOffice):
    $cnt = $GLOBALS['adminCounts'] ?? [];
    $new = $cnt['new'] ?? ['count' => 0, 'items' => []];
    $goalLbl = ['perdre' => 'Perdre du poids', 'maintenir' => 'Maintenir son poids', 'prendre' => 'Prendre du poids'];
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/bo-topnav.css?v=<?= asset_version('css/bo-topnav.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/admin.css?v=<?= asset_version('css/admin.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/theme.css?v=<?= asset_version('css/theme.css') ?>">
<?php if (defined('USERS_APP_URL') && USERS_APP_URL !== null): ?><script src="<?= USERS_APP_URL ?>/views/assets/i18n.js" defer></script><?php endif; ?>
<?php require_once __DIR__ . '/../../../views/shared/theme.php'; medlink_theme(true); ?>
</head>
<body class="adm-body">
<?php
// Outils du Back Office Nutrition : recherche de conseils et cloche des nouveaux bilans.
$admTools = function () use ($new, $goalLbl) { ?>
      <form class="adm-search" method="get" action="<?= BASE_URL ?>/admin/advice" role="search">
        <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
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
<?php };
// Barre du haut du Back Office Nutrition.
$bo = [
    'active' => 'n-' . $activeNav,
    'home' => BASE_URL . '/admin', 'assets' => BASE_URL . '/Views/assets/img', 'nutrition' => BASE_URL,
    'counts' => ['advice' => (int)($cnt['advice'] ?? 0), 'health' => (int)($cnt['health'] ?? 0), 'recipes' => (int)($cnt['recipes'] ?? 0), 'bilans' => (int)($cnt['bilans'] ?? 0), 'new' => (int)$new['count']],
    'tools' => $admTools,
];
include __DIR__ . '/_topnav.php';
?>
<div class="adm-page">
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
<link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/style.css?v=<?= asset_version('css/style.css') ?>">
<?php foreach ($extraCss as $css): ?><link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/<?= e($css) ?>?v=<?= asset_version('css/' . $css) ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/theme.css?v=<?= asset_version('css/theme.css') ?>">
<?php if (defined('USERS_APP_URL') && USERS_APP_URL !== null): ?><script src="<?= USERS_APP_URL ?>/views/assets/i18n.js" defer></script><?php endif; ?>
<?php require_once __DIR__ . '/../../../views/shared/theme.php'; medlink_theme(); ?>
</head>
<body class="fo-body">
<div class="fo-shell">
<?php
// En-tête du module.
$sbSub = [
    ['icon' => 'fa-home', 'label' => 'Accueil Nutrition', 'url' => $anchor . '#accueil', 'spy' => 'accueil'],
    ['icon' => 'fa-heartbeat', 'label' => 'Mon état de santé', 'url' => $anchor . '#etat-sante', 'spy' => 'etat-sante'],
    ['icon' => 'fa-utensils', 'label' => 'Dans mon assiette', 'url' => $anchor . '#conseils', 'spy' => 'conseils', 'count' => count($selectedConditions ?? [])],
    ['icon' => 'fa-book-open', 'label' => 'Mon journal', 'url' => $anchor . '#journal', 'spy' => 'journal', 'count' => count($journal ?? [])],
    ['icon' => 'fa-gamepad', 'label' => 'Jeu de cuisine', 'url' => $anchor . '#cuisine', 'spy' => 'cuisine'],
    ['icon' => 'fa-bullseye', 'label' => 'Mon objectif poids', 'url' => BASE_URL . '/objectif', 'active' => $frontPage === 'goal'],
    ['icon' => 'fa-clipboard-list', 'label' => 'Mes demandes', 'url' => BASE_URL . '/demandes', 'active' => $frontPage === 'demandes'],
    ['icon' => 'fa-lightbulb', 'label' => 'Astuces', 'url' => $anchor . '#astuces', 'spy' => 'astuces'],
    ['icon' => 'fa-wand-magic-sparkles', 'label' => 'Assistant IA', 'url' => $anchor . '#assistant', 'spy' => 'assistant'],
    ['icon' => 'fa-circle-info', 'label' => 'Information importante', 'url' => $anchor . '#information', 'spy' => 'information'],
];
include __DIR__ . '/_front_header.php';
?>
  <div class="fo-main">
    <main id="contenu">
<?php endif; ?>
