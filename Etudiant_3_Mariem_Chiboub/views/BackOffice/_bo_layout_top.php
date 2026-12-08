<?php
/**
 * Gabarit commun du Back Office MEDLINK : barre du haut + ouverture du shell + barre latérale.
 * Partagé par le back office Utilisateurs et le back office Dons (module-don/admin).
 *
 * La page appelante définit $bo avant l'include :
 *   'root'     => URL racine du site (BASE_URL du projet Utilisateurs)
 *   'admin'    => compte connecté (first_name, last_name)
 *   'csrf'     => jeton CSRF de la session
 *   'active'   => 'dashboard' | 'user-form' | 'dons'
 *   'dons_sub' => 'don' | 'categorie' | null   (sous-page Dons active)
 *
 * Ensuite la page ouvre son <main> ; le pied de page referme </main></div>.
 */
$boEsc    = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$boRoot   = rtrim((string) ($bo['root'] ?? ''), '/');
$boAdmin  = $bo['admin'] ?? [];
$boActive = $bo['active'] ?? '';
$boSub    = $bo['dons_sub'] ?? null;

$boUrls = [
    'dashboard' => $boRoot . '/views/BackOffice/index.php',
    'user-form' => $boRoot . '/views/BackOffice/user-form.php',
    'dons'      => $boRoot . '/module-don/admin/',
    'dons_cat'  => $boRoot . '/module-don/admin/?page=categorie&action=index',
    'profile'   => $boRoot . '/views/FrontOffice/profile.php',
    'front'     => $boRoot . '/views/FrontOffice/index.php',
    'logout'    => $boRoot . '/controllers/UserController.php?action=logout',
];
?>
<header class="bo-topbar">
  <div class="bo-topbar-brand">
    <a href="<?= $boEsc($boUrls['dashboard']) ?>" class="bo-topbar-logo" aria-label="MEDLINK Back Office">
      <img src="<?= $boEsc($boRoot) ?>/views/assets/medlink-logo.png" alt="MEDLINK">
    </a>
    <span class="bo-topbar-title">Back Office</span>
  </div>

  <div class="bo-topbar-actions">
    <a href="<?= $boEsc($boUrls['front']) ?>" class="bo-topbar-icon" title="Voir le site"><i class="fas fa-globe"></i></a>
    <a href="<?= $boEsc($boUrls['profile']) ?>" class="bo-topbar-icon" title="Mon profil"><i class="fas fa-user-circle"></i></a>
    <span class="bo-topbar-user"><?= $boEsc(trim(($boAdmin['first_name'] ?? '') . ' ' . ($boAdmin['last_name'] ?? ''))) ?></span>
    <form method="post" action="<?= $boEsc($boUrls['logout']) ?>">
      <input type="hidden" name="csrf" value="<?= $boEsc($bo['csrf'] ?? '') ?>">
      <button class="bo-btn bo-btn-coral bo-btn-sm" type="submit">
        <i class="fas fa-sign-out-alt"></i> Déconnexion
      </button>
    </form>
  </div>
</header>

<div class="bo-shell">
  <aside class="bo-sidebar">
    <a class="bo-nav-link <?= $boActive === 'dashboard' ? 'active' : '' ?>" href="<?= $boEsc($boUrls['dashboard']) ?>">
      <span class="bo-nav-link-main"><i class="fas fa-tachometer-alt nav-ico"></i><span>Dashboard</span></span>
      <i class="fas fa-chevron-right bo-nav-chev"></i>
    </a>
    <a class="bo-nav-link <?= $boActive === 'user-form' ? 'active' : '' ?>" href="<?= $boEsc($boUrls['user-form']) ?>">
      <span class="bo-nav-link-main"><i class="fas fa-user-plus nav-ico"></i><span>Ajouter un compte</span></span>
      <i class="fas fa-chevron-right bo-nav-chev"></i>
    </a>
    <a class="bo-nav-link <?= $boActive === 'dons' ? 'active is-open' : '' ?>" href="<?= $boEsc($boUrls['dons']) ?>">
      <span class="bo-nav-link-main"><i class="fas fa-hand-holding-heart nav-ico"></i><span>Dons</span></span>
      <i class="fas fa-chevron-right bo-nav-chev"></i>
    </a>
    <?php if ($boActive === 'dons'): ?>
    <div class="bo-nav-sub">
      <a class="bo-nav-sublink <?= $boSub === 'don' ? 'active' : '' ?>" href="<?= $boEsc($boUrls['dons']) ?>">Liste des dons</a>
      <a class="bo-nav-sublink <?= $boSub === 'categorie' ? 'active' : '' ?>" href="<?= $boEsc($boUrls['dons_cat']) ?>">Catégories</a>
    </div>
    <?php endif; ?>
    <a class="bo-nav-link" href="<?= $boEsc($boUrls['profile']) ?>">
      <span class="bo-nav-link-main"><i class="fas fa-id-badge nav-ico"></i><span>Mon profil</span></span>
      <i class="fas fa-chevron-right bo-nav-chev"></i>
    </a>
    <a class="bo-nav-link" href="<?= $boEsc($boUrls['front']) ?>">
      <span class="bo-nav-link-main"><i class="fas fa-globe nav-ico"></i><span>Voir le site</span></span>
      <i class="fas fa-chevron-right bo-nav-chev"></i>
    </a>
  </aside>
