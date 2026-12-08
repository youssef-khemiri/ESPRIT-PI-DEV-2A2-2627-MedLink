<?php
/**
 * Barre latérale MEDLINK — UNE seule version, incluse par le Front Office utilisateurs (accueil, profil)
 * et par le module Nutrition. Le code appelant prépare le tableau $sb :
 *   home, logo, nutrition (URL du module), sub (pages du module : [icône, libellé, URL, ancre, compteur, actif]),
 *   open (menu Nutrition déroulé), active ('home' | 'profile' | ''), profile, login, back (admin), logout, csrf,
 *   name, initial, photo (ou null si non connecté), id / class (facultatifs : menu mobile du module).
 */
// Variables locales : le gabarit ne doit pas écraser celles de la page qui l'inclut.
(static function (array $sb) {
$e   = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$dir = rtrim(dirname((string) $sb['home']), '/');
$others = [
    ['fa-shopping-bag', 'Marketplace', $dir . '/marketplace.php'],
    ['fa-hand-holding-heart', 'Dons', $dir . '/dons.php'],
    ['fa-brain', 'Santé mentale', $dir . '/sante-mentale.php'],
    ['fa-life-ring', "Demande d'assistance", $dir . '/assistance.php'],
    ['fa-calendar-check', 'Rendez-vous', $dir . '/rendez-vous.php'],
];
$open = !empty($sb['open']);
?>
<aside class="left-sidebar <?= $e($sb['class'] ?? '') ?>"<?= !empty($sb['id']) ? ' id="' . $e($sb['id']) . '"' : '' ?> aria-label="Menu MEDLINK">
  <a href="<?= $e($sb['home']) ?>" class="sidebar-logo-box" aria-label="MEDLINK">
    <img src="<?= $e($sb['logo']) ?>" alt="MEDLINK">
  </a>

  <nav class="sidebar-nav" aria-label="Modules MEDLINK">
    <a class="sidebar-link <?= ($sb['active'] ?? '') === 'home' ? 'active' : '' ?>" href="<?= $e($sb['home']) ?>">
      <span class="sidebar-link-main"><i class="fas fa-home"></i><span>Accueil</span></span>
    </a>

    <div class="sidebar-group <?= $open ? 'is-open' : '' ?>" data-group>
      <a class="sidebar-link sidebar-toggle" href="<?= $e($sb['nutrition']) ?>" data-group-toggle aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="sidebarNutrition">
        <span class="sidebar-link-main"><i class="fas fa-apple-alt"></i><span>Nutrition</span></span>
        <i class="fas fa-chevron-down sidebar-chev"></i>
      </a>
      <nav class="sidebar-sub fo-nav" id="sidebarNutrition" aria-label="Pages du module Nutrition"<?= $open ? '' : ' hidden' ?>>
        <?php foreach ($sb['sub'] as $it): ?>
        <a href="<?= $e($it['url']) ?>"<?= !empty($it['spy']) ? ' data-spy="' . $e($it['spy']) . '"' : '' ?> class="<?= !empty($it['active']) ? 'is-active' : '' ?>"<?= !empty($it['active']) ? ' aria-current="page"' : '' ?>><i class="fas <?= $e($it['icon']) ?>"></i> <?= $e($it['label']) ?><?php if (!empty($it['count'])): ?><span class="sidebar-count"><?= (int) $it['count'] ?></span><?php endif; ?></a>
        <?php endforeach; ?>
      </nav>
    </div>

    <?php foreach ($others as [$ico, $label, $url]): ?>
    <a class="sidebar-link" href="<?= $e($url) ?>">
      <span class="sidebar-link-main"><i class="fas <?= $ico ?>"></i><span><?= $e($label) ?></span></span>
      <span class="badge-soon">À venir</span>
    </a>
    <?php endforeach; ?>

    <?php if (!empty($sb['profile'])): ?>
    <a class="sidebar-link <?= ($sb['active'] ?? '') === 'profile' ? 'active' : '' ?>" href="<?= $e($sb['profile']) ?>">
      <span class="sidebar-link-main"><i class="fas fa-user"></i><span>Mon profil</span></span>
    </a>
    <?php endif; ?>
    <?php if (!empty($sb['back'])): ?>
    <a class="sidebar-link" href="<?= $e($sb['back']) ?>">
      <span class="sidebar-link-main"><i class="fas fa-cog"></i><span>Back Office</span></span>
    </a>
    <?php endif; ?>
  </nav>

  <?php if (!empty($sb['name'])): ?>
  <div class="sidebar-user">
    <div class="sidebar-user-info">
      <?php if (!empty($sb['photo'])): ?>
        <img class="sidebar-avatar" src="<?= $e($sb['photo']) ?>" alt="">
      <?php else: ?>
        <span class="sidebar-avatar"><?= $e($sb['initial']) ?></span>
      <?php endif; ?>
      <div>
        <span class="sidebar-user-name"><?= $e($sb['name']) ?></span>
        <span class="sidebar-user-role">Connecté</span>
      </div>
    </div>
    <?php if (!empty($sb['logout'])): ?>
    <form method="post" action="<?= $e($sb['logout']) ?>">
      <input type="hidden" name="csrf" value="<?= $e($sb['csrf']) ?>">
      <button class="sidebar-btn" type="submit"><i class="fas fa-sign-out-alt"></i><span>Déconnexion</span></button>
    </form>
    <?php endif; ?>
  </div>
  <?php elseif (!empty($sb['login'])): ?>
  <div class="sidebar-user">
    <p class="sidebar-hint">Connectez-vous pour retrouver vos bilans sur tous vos appareils.</p>
    <a class="sidebar-btn" href="<?= $e($sb['login']) ?>"><i class="fas fa-right-to-bracket"></i><span>Se connecter</span></a>
  </div>
  <?php endif; ?>
</aside>
<?php })($sb); ?>
