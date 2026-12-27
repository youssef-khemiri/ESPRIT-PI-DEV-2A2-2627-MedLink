<?php /* En-tête du Front Office : même en-tête que l’accueil MEDLINK et sous-navigation en pilules ($sbSub, $frontPage viennent de header.php). */ ?>
<header class="ml-header">
  <div class="ml-header-bar">
    <div class="ml-header-inner">
      <?php $me = current_user(); $usersViews = USERS_APP_URL !== null ? USERS_APP_URL . '/views' : null; ?>
      <div class="ml-top">
        <a class="ml-brand" href="<?= BASE_URL ?>/" aria-label="MEDLINK — Accueil">
          <img src="<?= $usersViews !== null ? $usersViews . '/assets/medlink-logo.png' : BASE_URL . '/Views/assets/img/medlink-mark-light.png' ?>" alt="MEDLINK">
        </a>
        <div class="ml-info">
          <?php foreach ([['far fa-clock', 'Assistance 24/7', 'SAMU 190 - Urgences'], ['far fa-envelope', 'contact@medlink.tn', 'Plateforme médicale'], ['fas fa-map-marker-alt', 'Tunis, Tunisie', 'Soins & Bien-être']] as [$icon, $title, $text]): ?>
          <div class="ml-contact"><i class="<?= $icon ?>" aria-hidden="true"></i><div><strong><?= e($title) ?></strong><span><?= e($text) ?></span></div></div>
          <?php endforeach; ?>
          <div class="ml-lang" role="group" aria-label="Choix de la langue">
            <?php foreach (['FR', 'AR', 'EN'] as $lang): ?>
            <button type="button"<?= $lang === 'FR' ? ' class="is-active"' : '' ?> onclick="this.parentNode.querySelectorAll('button').forEach(b => b.classList.toggle('is-active', b === this))"><?= $lang ?></button>
            <?php endforeach; ?>
          </div>
          <button type="button" class="ml-bell" aria-label="Notifications" title="Notifications"><i class="fas fa-bell"></i></button>
        </div>
      </div>
      <div class="ml-row">
      <?php // Même barre que la gestion des utilisateurs : Accueil, Pages, Mon profil. ?>
      <nav class="ml-links" aria-label="Navigation principale">
        <a href="<?= USERS_APP_URL !== null ? USERS_APP_URL . '/views/FrontOffice/index.php' : BASE_URL . '/' ?>">Accueil</a>
        <div class="ml-drop">
          <button type="button" class="is-active" aria-haspopup="true">Pages <i class="fas fa-chevron-down" aria-hidden="true"></i></button>
          <div class="ml-drop-menu" role="menu">
            <a href="<?= BASE_URL ?>/" role="menuitem"><span><i class="fas fa-chevron-right"></i> Nutrition</span></a>
            <?php foreach (['Marketplace' => true, 'Dons' => true, 'Santé mentale' => true, "Demande d'assistance" => false, 'Rendez-vous' => true] as $page => $soon): ?>
            <span class="ml-drop-off" role="menuitem" aria-disabled="true"><span><i class="fas fa-chevron-right"></i> <?= e($page) ?></span><?php if ($soon): ?><em>À venir</em><?php endif; ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <?php if (USERS_APP_URL !== null): ?>
        <a href="<?= USERS_APP_URL ?>/views/FrontOffice/profile.php">Mon profil</a>
        <?php endif; ?>
      </nav>
        <?php if ($me): if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); // même jeton que le projet Utilisateurs ?>
        <div class="ml-user">
          <a class="ml-pill" href="<?= $usersViews ?>/FrontOffice/profile.php">
            <?php if (!empty($me['photo'])): ?>
            <img class="ml-avatar" src="<?= $usersViews ?>/assets/uploads/<?= rawurlencode($me['photo']) ?>" alt="">
            <?php else: ?>
            <span class="ml-avatar"><?= e(mb_strtoupper(mb_substr($me['prenom'], 0, 1))) ?></span>
            <?php endif; ?>
            <span><?= e($me['prenom'] . ' ' . $me['nom']) ?></span>
          </a>
          <form method="post" action="<?= USERS_APP_URL ?>/controllers/UserController.php?action=logout">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <button type="submit" class="ml-logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</button>
          </form>
        </div>
        <?php elseif ($usersViews !== null): ?>
        <div class="ml-user"><a class="ml-logout" href="<?= $usersViews ?>/FrontOffice/login.php"><i class="fas fa-sign-in-alt"></i> Connexion</a></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <nav class="ml-subnav fo-nav" aria-label="Pages du module Nutrition">
    <?php foreach ($sbSub as $it): ?>
    <a href="<?= e($it['url']) ?>"<?= !empty($it['spy']) ? ' data-spy="' . e($it['spy']) . '"' : '' ?> class="<?= !empty($it['active']) ? 'is-active' : '' ?>"><i class="fas <?= e($it['icon']) ?>"></i> <?= e($it['label']) ?><?php if (!empty($it['count'])): ?><span class="sidebar-count"><?= (int) $it['count'] ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
</header>
