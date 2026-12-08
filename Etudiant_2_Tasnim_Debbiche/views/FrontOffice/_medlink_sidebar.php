<?php
/**
 * views/FrontOffice/_medlink_sidebar.php — Barre latérale commune MEDLINK
 *
 * Une seule barre pour l'accueil, le profil (projet Utilisateurs) et toutes les pages du
 * module Dons (module-don/). Style : views/assets/medlink-sidebar.css.
 *
 * La page qui l'inclut prépare le tableau $sb :
 *   'root'      => URL du projet (BASE_URL côté Utilisateurs, SITE_URL côté module Dons)
 *   'user'      => utilisateur connecté (first_name, last_name, type, photo) ou null
 *   'csrf'      => jeton CSRF de la session (formulaire de déconnexion)
 *   'active'    => entrée principale active : 'home', 'profile', 'dons' ou 'back'
 *   'dons_sub'  => sous-page Dons active : 'don', 'categorie' ou null
 *   'overview'  => true sur la page Dons complète (toutes les sections à la suite) :
 *                  la sous-page en corail suit alors le défilement
 */

$sb = ($sb ?? []) + ['root' => '', 'user' => null, 'csrf' => '', 'active' => '', 'dons_sub' => null, 'overview' => false];
$sbE = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$sbRoot   = rtrim((string) $sb['root'], '/');
$sbUser   = $sb['user'];
$sbDons   = $sbRoot . '/module-don/public/';
$sbDonsIn = $sb['active'] === 'dons';

$sbPhoto = ($sbUser && !empty($sbUser['photo'])) ? $sbRoot . '/views/assets/uploads/' . rawurlencode($sbUser['photo']) : null;
$sbInitial = $sbUser ? mb_strtoupper(mb_substr((string) $sbUser['first_name'], 0, 1)) : '';

// Modules pas encore intégrés (badge « À venir ») ; Dons est un vrai module avec ses sous-pages
$sbSoonBefore = [
    ['Nutrition', 'fas fa-apple-alt'],
    ['Marketplace', 'fas fa-shopping-bag'],
];
$sbSoonAfter = [
    ['Santé mentale', 'fas fa-brain'],
    ["Demande d'assistance", 'fas fa-life-ring'],
    ['Rendez-vous', 'fas fa-calendar-check'],
];

// Parties de la page Dons (une seule page : chaque lien descend à sa section)
$sbDonsPages = [
    ['key' => 'don',       'label' => 'Dons',       'icon' => 'fas fa-hand-holding-heart', 'href' => $sbDons . '#section-dons'],
    ['key' => 'categorie', 'label' => 'Catégories', 'icon' => 'fas fa-tags',               'href' => $sbDons . '#section-categories'],
];
?>
<aside class="left-sidebar" id="medlink-sidebar">
  <a href="<?= $sbE($sbRoot . '/views/FrontOffice/index.php') ?>" class="sidebar-logo-box" aria-label="MEDLINK">
    <img src="<?= $sbE($sbRoot . '/views/assets/medlink-logo.png') ?>" alt="MEDLINK">
  </a>

  <nav class="sidebar-nav" aria-label="Modules MEDLINK">
    <a class="sidebar-link<?= $sb['active'] === 'home' ? ' active' : '' ?>" href="<?= $sbE($sbRoot . '/views/FrontOffice/index.php') ?>">
      <span class="sidebar-link-main"><i class="fas fa-home"></i><span>Accueil</span></span>
    </a>

    <?php foreach ($sbSoonBefore as $m): ?>
    <span class="sidebar-link" aria-disabled="true">
      <span class="sidebar-link-main"><i class="<?= $sbE($m[1]) ?>"></i><span><?= $sbE($m[0]) ?></span></span>
      <span class="badge-soon">À venir</span>
    </span>
    <?php endforeach; ?>

    <div class="sidebar-group<?= $sbDonsIn ? ' is-open' : '' ?>">
      <div class="sidebar-group-head">
        <a class="sidebar-link<?= $sbDonsIn ? ' active' : '' ?>" href="<?= $sbE($sbDons) ?>">
          <span class="sidebar-link-main"><i class="fas fa-hand-holding-heart"></i><span>Dons</span></span>
        </a>
        <button type="button" class="sidebar-group-toggle" aria-label="Afficher les pages Dons" aria-expanded="<?= $sbDonsIn ? 'true' : 'false' ?>">
          <i class="fas fa-chevron-down"></i>
        </button>
      </div>
      <div class="sidebar-sub">
        <?php foreach ($sbDonsPages as $p): ?>
        <a class="sidebar-sublink<?= ($sbDonsIn && $sb['dons_sub'] === $p['key']) ? ' active' : '' ?>"
           data-sb-target="<?= $sbE($p['key']) ?>"
           href="<?= $sbE($p['href']) ?>"><?= $sbE($p['label']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php foreach ($sbSoonAfter as $m): ?>
    <span class="sidebar-link" aria-disabled="true">
      <span class="sidebar-link-main"><i class="<?= $sbE($m[1]) ?>"></i><span><?= $sbE($m[0]) ?></span></span>
      <span class="badge-soon">À venir</span>
    </span>
    <?php endforeach; ?>

    <?php if ($sbUser): ?>
    <a class="sidebar-link<?= $sb['active'] === 'profile' ? ' active' : '' ?>" href="<?= $sbE($sbRoot . '/views/FrontOffice/profile.php') ?>">
      <span class="sidebar-link-main"><i class="fas fa-user"></i><span>Mon profil</span></span>
    </a>
    <?php if ($sbUser['type'] === 'admin'): ?>
    <a class="sidebar-link<?= $sb['active'] === 'back' ? ' active' : '' ?>" href="<?= $sbE($sbRoot . '/views/BackOffice/index.php') ?>">
      <span class="sidebar-link-main"><i class="fas fa-cog"></i><span>Back Office</span></span>
    </a>
    <?php endif; ?>
    <?php endif; ?>
  </nav>

  <div class="sidebar-user">
    <?php if ($sbUser): ?>
    <div class="sidebar-user-info">
      <?php if ($sbPhoto): ?>
        <img class="sidebar-avatar" src="<?= $sbE($sbPhoto) ?>" alt="">
      <?php else: ?>
        <span class="sidebar-avatar"><?= $sbE($sbInitial) ?></span>
      <?php endif; ?>
      <div>
        <span class="sidebar-user-name"><?= $sbE($sbUser['first_name'] . ' ' . $sbUser['last_name']) ?></span>
        <span class="sidebar-user-role">Connecté</span>
      </div>
    </div>
    <form method="post" action="<?= $sbE($sbRoot . '/controllers/UserController.php?action=logout') ?>">
      <input type="hidden" name="csrf" value="<?= $sbE($sb['csrf']) ?>">
      <button class="sidebar-btn" type="submit">
        <i class="fas fa-sign-out-alt"></i>
        <span>Déconnexion</span>
      </button>
    </form>
    <?php else: ?>
    <a class="sidebar-btn" href="<?= $sbE($sbRoot . '/views/FrontOffice/login.php') ?>">
      <i class="fas fa-sign-in-alt"></i>
      <span>Se connecter</span>
    </a>
    <?php endif; ?>
  </div>
</aside>

<script>
(function () {
  var sidebar = document.getElementById('medlink-sidebar');
  if (!sidebar) return;

  // Flèche à côté de « Dons » : ouvre / ferme la liste des pages Dons sans quitter la page
  sidebar.querySelectorAll('.sidebar-group-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var group = btn.closest('.sidebar-group');
      var open = group.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });

  <?php if (!empty($sb['overview'])): ?>
  // Page Dons complète : la sous-page en corail suit la section affichée pendant le défilement.
  // La barre est affichée avant le contenu : on attend que les sections de la page existent.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scrollSpy);
  } else {
    scrollSpy();
  }
  <?php endif; ?>

  function scrollSpy() {
  var links = {};
  sidebar.querySelectorAll('.sidebar-sublink[data-sb-target]').forEach(function (a) {
    links[a.getAttribute('data-sb-target')] = a;
  });
  var sections = Array.prototype.slice.call(document.querySelectorAll('[data-sb-section]'))
    .filter(function (s) { return links[s.getAttribute('data-sb-section')]; });
  if (!sections.length) return;

  // Clic sur « Dons » / « Catégories » : on reste sur la même page et on descend en douceur
  Object.keys(links).forEach(function (k) {
    var a = links[k];
    var id = (a.getAttribute('href') || '').split('#')[1];
    var target = id && document.getElementById(id);
    if (!target) return;
    a.addEventListener('click', function (e) {
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      if (history.replaceState) history.replaceState(null, '', '#' + id);
    });
  });

  var current = null;
  function update() {
    var line = window.innerHeight * 0.35;
    var active = sections[0];
    sections.forEach(function (s) {
      if (s.getBoundingClientRect().top <= line) active = s;
    });
    // Tout en bas de la page : la dernière section est forcément celle qui est lue
    if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
      active = sections[sections.length - 1];
    }
    var key = active.getAttribute('data-sb-section');
    if (key === current) return;
    current = key;
    Object.keys(links).forEach(function (k) { links[k].classList.toggle('active', k === key); });
  }
  window.addEventListener('scroll', update, { passive: true });
  window.addEventListener('resize', update);
  update();
  }
})();
</script>
