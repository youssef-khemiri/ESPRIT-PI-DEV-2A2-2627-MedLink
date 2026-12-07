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
    $order = array_keys($adminNav);
    $pos = array_search($activeNav, $order, true);
    $prev = $pos !== false ? $adminNav[$order[($pos + count($order) - 1) % count($order)]] : null;
    $next = $pos !== false ? $adminNav[$order[($pos + 1) % count($order)]] : null;
?>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/Views/assets/css/admin.css?v=<?= asset_version('css/admin.css') ?>">
<script>try { if (localStorage.getItem('nutrition_adm_senior') === '1') document.documentElement.classList.add('adm-senior'); } catch (e) {}</script>
</head>
<body class="adm-body">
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
      <div class="adm-user"><div><span>Administration</span><small>Module Nutrition</small></div><span class="adm-avatar">NU<i class="adm-online"></i></span></div>
    </div>
  </header>

  <?php if ($prev && $next): ?>
  <a class="adm-arrow adm-arrow-prev" href="<?= BASE_URL . $prev[0] ?>" aria-label="Page précédente : <?= e($prev[2]) ?>"><i class="fas fa-chevron-left"></i></a>
  <a class="adm-arrow adm-arrow-next" href="<?= BASE_URL . $next[0] ?>" aria-label="Page suivante : <?= e($next[2]) ?>"><i class="fas fa-chevron-right"></i></a>
  <?php endif; ?>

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
</head>
<body class="fo-body">
<a class="fo-skip" href="#contenu">Aller au contenu</a>
<div class="fo-shell">
  <aside class="fo-sidebar" id="foSidebar" aria-label="Menu du module Nutrition">
    <a class="fo-brand" href="<?= BASE_URL ?>/" aria-label="MEDLINK — Accueil">
      <img src="<?= BASE_URL ?>/Views/assets/img/medlink-logo.png" alt="MEDLINK">
      <span>Nutrition &amp; Diététique</span>
    </a>

    <div class="fo-side-label">Modules MEDLINK</div>
    <a class="fo-mod is-open" href="<?= BASE_URL ?>/" aria-current="true"><i class="fas fa-apple-whole"></i><span>Nutrition</span><i class="fas fa-chevron-down fo-mod-chev"></i></a>
    <nav class="fo-nav" aria-label="Pages du module Nutrition">
      <a href="<?= $anchor ?>#accueil" data-spy="accueil" class="<?= $frontPage === 'home' ? 'is-active' : '' ?>"><i class="fas fa-house"></i> Accueil</a>
      <a href="<?= $anchor ?>#etat-sante" data-spy="etat-sante"><i class="fas fa-heartbeat"></i> Mon état de santé</a>
      <a href="<?= $anchor ?>#conseils" data-spy="conseils"><i class="fas fa-utensils"></i> Dans mon assiette<?php if ($selectedConditions): ?><span class="fo-count"><?= count($selectedConditions) ?></span><?php endif; ?></a>
      <a href="<?= $anchor ?>#journal" data-spy="journal"><i class="fas fa-book-open"></i> Mon journal<?php if (!empty($journal)): ?><span class="fo-count"><?= count($journal) ?></span><?php endif; ?></a>
      <a href="<?= BASE_URL ?>/objectif" class="<?= $frontPage === 'goal' ? 'is-active' : '' ?>"<?= $frontPage === 'goal' ? ' aria-current="page"' : '' ?>><i class="fas fa-bullseye"></i> Mon objectif poids</a>
      <a href="<?= $anchor ?>#astuces" data-spy="astuces"><i class="fas fa-lightbulb"></i> Astuces</a>
      <a href="<?= $anchor ?>#assistant" data-spy="assistant"><i class="fas fa-wand-magic-sparkles"></i> Assistant IA</a>
      <a href="<?= $anchor ?>#information" data-spy="information"><i class="fas fa-circle-info"></i> Information importante</a>
    </nav>
    <?php foreach ([['fa-heart', 'Santé mentale'], ['fa-hand-holding-heart', 'Dons'], ['fa-calendar-check', 'Rendez-vous'], ['fa-store', 'Marketplace'], ['fa-handshake-angle', 'Assistance']] as [$mi, $ml]): ?>
      <span class="fo-mod is-soon"><i class="fas <?= $mi ?>"></i><span><?= e($ml) ?></span><em>À venir</em></span>
    <?php endforeach; ?>

    <div id="foSideSel">
    <div class="fo-side-label">Ma sélection</div>
    <?php if ($selectedConditions): ?>
      <ul class="fo-side-list">
        <?php foreach ($selectedConditions as $sel): ?>
          <li><a href="<?= $anchor ?>#conseils-<?= (int)$sel['id_etat_sante'] ?>"><span><?= e($sel['type_maladie']) ?></span><small><?= count($mealsByState[(int)$sel['id_etat_sante']] ?? []) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="fo-side-empty">Aucun état sélectionné pour le moment.</p>
    <?php endif; ?>
    </div>

    <div class="fo-side-note"><strong><i class="fas fa-triangle-exclamation"></i> Avis médical</strong>Ces conseils sont généraux et ne remplacent pas l'avis d'un professionnel de santé.</div>
  </aside>
  <div class="fo-backdrop" data-sidebar-close></div>

  <div class="fo-main">
    <header class="fo-topbar">
      <button type="button" class="fo-burger" data-sidebar-toggle aria-controls="foSidebar" aria-expanded="false" aria-label="Ouvrir le menu"><i class="fas fa-bars"></i></button>
      <a href="<?= BASE_URL ?>/" aria-label="MEDLINK — Accueil"><img src="<?= BASE_URL ?>/Views/assets/img/medlink-logo.png" alt="MEDLINK"></a>
      <span class="fo-topbar-title">Nutrition &amp; Diététique</span>
    </header>
    <main id="contenu">
<?php endif; ?>
