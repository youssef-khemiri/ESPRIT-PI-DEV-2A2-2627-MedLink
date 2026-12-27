<?php
require_once __DIR__ . '/../../controllers/UserController.php';

$controller = new UserController();
$user  = $controller->requireLogin();      // non connecté -> redirigé vers login.php
$flash = $controller->pullFlash();
$csrf  = $controller->csrfToken();
$h     = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$old   = $flash['old'] ?? [];              // valeurs saisies si le formulaire a été refusé
$val   = fn($k) => $old[$k] ?? ($user[$k] ?? '');
$photo = UserController::photoUrl($user['photo'] ?? null);
$initial = mb_strtoupper(mb_substr((string) $user['first_name'], 0, 1));
$isAdmin = ($user['type'] ?? '') === 'admin';

$modules = [
    ['title' => 'Nutrition', 'icon' => 'fas fa-apple-alt', 'href' => 'nutrition.php', 'soon' => true],
    ['title' => 'Marketplace', 'icon' => 'fas fa-shopping-bag', 'href' => '../../module_marketplace/index.php', 'soon' => false],
    ['title' => 'Dons', 'icon' => 'fas fa-hand-holding-heart', 'href' => 'dons.php', 'soon' => true],
    ['title' => 'Santé mentale', 'icon' => 'fas fa-brain', 'href' => 'sante-mentale.php', 'soon' => true],
    ['title' => "Demande d'assistance", 'icon' => 'fas fa-life-ring', 'href' => 'assistance.php', 'soon' => false],
    ['title' => 'Rendez-vous', 'icon' => 'fas fa-calendar-check', 'href' => 'rendez-vous.php', 'soon' => true],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MEDLINK — Mon profil</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/frontoffice.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/frontoffice.css') ?>">
</head>
<body>
<div class="fo-page">
  <!-- Compact Hero + Integrated Transparent Navbar -->
  <header class="fo-hero fo-hero-compact">
    <div class="fo-container">
      <div class="fo-topbar">
        <a href="<?= UserController::frontUrl() ?>" class="fo-logo-box" aria-label="MEDLINK">
          <img src="<?= BASE_URL ?>/views/assets/medlink-logo.png?v=<?= (int) @filemtime(__DIR__ . '/../assets/medlink-logo.png') ?>" alt="MEDLINK">
        </a>

        <div class="fo-topbar-right">
          <div class="fo-contact-item">
            <span class="fo-contact-icon"><i class="far fa-clock"></i></span>
            <div>
              <strong>24/7 Assistance</strong>
              <span>SAMU 190 - Urgences</span>
            </div>
          </div>

          <div class="fo-contact-item">
            <span class="fo-contact-icon"><i class="far fa-envelope"></i></span>
            <div>
              <strong>contact@medlink.tn</strong>
              <span>Plateforme médicale</span>
            </div>
          </div>

          <div class="fo-contact-item">
            <span class="fo-contact-icon"><i class="fas fa-map-marker-alt"></i></span>
            <div>
              <strong>Tunis, Tunisie</strong>
              <span>Soins &amp; Bien-être</span>
            </div>
          </div>

          <div class="fo-topbar-controls">
            <div class="fo-lang-switch" role="group" aria-label="Choix de la langue">
              <button type="button" class="fo-lang-btn active" data-lang="fr">FR</button>
              <button type="button" class="fo-lang-btn" data-lang="ar">AR</button>
              <button type="button" class="fo-lang-btn" data-lang="en">EN</button>
            </div>

            <button type="button" class="fo-notif-btn" aria-label="Notifications" title="Notifications">
              <i class="fas fa-bell"></i>
              <span class="fo-notif-badge">0</span>
            </button>
          </div>
        </div>
      </div>

      <nav class="fo-navbar" aria-label="Navigation principale">
        <button type="button" id="foMobileToggle" class="fo-mobile-toggle" aria-label="Menu" aria-expanded="false">
          <i class="fas fa-bars"></i>
        </button>

        <div class="fo-nav-collapse" id="foNavCollapse">
          <div class="fo-nav-links">
            <a href="<?= UserController::frontUrl() ?>" class="fo-nav-link">Accueil</a>

            <div class="fo-dropdown-wrap" id="foModulesDropdown">
              <button type="button" class="fo-nav-link" id="foModulesToggle" aria-expanded="false" aria-haspopup="true">
                <span>Pages</span>
                <i class="fas fa-chevron-down" style="font-size:11px;"></i>
              </button>
              <div class="fo-dropdown" role="menu">
                <?php foreach ($modules as $mod): ?>
                <a href="<?= $h($mod['href']) ?>" class="fo-dropdown-item" role="menuitem">
                  <span class="fo-dropdown-item-left">
                    <i class="fas fa-chevron-right"></i>
                    <span><?= $h($mod['title']) ?></span>
                  </span>
                  <?php if (!empty($mod['soon'])): ?>
                    <span class="fo-badge-soon">À venir</span>
                  <?php endif; ?>
                </a>
                <?php endforeach; ?>
              </div>
            </div>

            <a href="<?= UserController::profileUrl() ?>" class="fo-nav-link active">Mon profil</a>

            <?php if ($isAdmin): ?>
            <a href="<?= UserController::backUrl() ?>" class="fo-nav-link">Back Office</a>
            <?php endif; ?>
          </div>

          <div class="fo-nav-user">
            <a href="<?= UserController::profileUrl() ?>" class="fo-user-pill">
              <?php if ($photo): ?>
                <img class="fo-user-avatar" src="<?= $h($photo) ?>" alt="">
              <?php else: ?>
                <span class="fo-user-avatar"><?= $h($initial) ?></span>
              <?php endif; ?>
              <span><?= $h($user['first_name'] . ' ' . $user['last_name']) ?></span>
            </a>

            <form method="post" action="<?= UserController::actionUrl('logout') ?>" style="margin:0;">
              <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
              <button type="submit" class="fo-logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
              </button>
            </form>
          </div>
        </div>
      </nav>
    </div>
  </header>

  <main class="module-main" style="max-width: 1200px; padding: 40px 24px 64px;">
    <div class="module-title">
      <span class="eyebrow">Mon espace</span>
      <h1>Mon profil</h1>
      <p>Gérez vos informations personnelles, votre photo de profil et la sécurité de votre compte.</p>
    </div>

    <div class="profile-layout">
      <aside class="profile-side">
        <?php if ($photo): ?>
          <img class="avatar-xl" width="112" height="112" src="<?= $h($photo) ?>" alt="Photo de profil">
        <?php else: ?>
          <span class="avatar-xl"><?= $h($initial) ?></span>
        <?php endif; ?>

        <div class="photo-actions">
          <form method="post" action="<?= UserController::actionUrl('profile-photo') ?>" enctype="multipart/form-data" class="photo-form" data-validate novalidate>
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <div class="form-group" style="margin-bottom:0;">
              <label for="photo" class="module-btn module-btn-coral"><i class="fas fa-camera"></i> Changer la photo</label>
              <input id="photo" class="visually-hidden" name="photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-max-mb="2" data-autosubmit>
              <small class="field-error"></small>
            </div>
            <noscript><button class="module-btn" type="submit">Envoyer la photo</button></noscript>
          </form>
          <?php if ($photo): ?>
            <form method="post" action="<?= UserController::actionUrl('profile-photo') ?>" class="photo-form" data-validate data-confirm="Supprimer votre photo de profil ?" novalidate>
              <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
              <input type="hidden" name="remove_photo" value="1">
              <button class="link-danger" type="submit">Supprimer la photo</button>
            </form>
          <?php endif; ?>
        </div>

        <h2><?= $h($user['first_name'] . ' ' . $user['last_name']) ?></h2>
        <ul class="profile-coords">
          <li><i class="fas fa-envelope"></i><span><strong>E-mail</strong><?= $h($user['email']) ?></span></li>
          <li><i class="fas fa-birthday-cake"></i><span><strong>Âge</strong><?= (int) $user['age'] ?> ans</span></li>
          <li><i class="fas fa-phone-alt"></i><span><strong>Téléphone</strong><?= $h(($user['phone'] ?? '') !== '' ? $user['phone'] : 'Non renseigné') ?></span></li>
          <li><i class="fas fa-calendar-alt"></i><span><strong>Membre depuis</strong><?= $h(date('d/m/Y', strtotime((string) $user['created_at']))) ?></span></li>
        </ul>
      </aside>

      <div class="profile-main">
        <div class="module-panel">
          <div class="module-title" style="margin-bottom: 18px;">
            <span class="eyebrow">Informations</span>
            <h2 style="font-size: 22px; font-weight: 800;">Modifier mes informations</h2>
          </div>

          <?php if ($flash && !empty($flash['messages'])): ?>
            <div class="module-notice" style="margin-bottom: 18px; border-left-color: <?= ($flash['type'] ?? '') === 'success' ? '#173B3F' : '#C58B65' ?>;">
              <ul style="margin:0; padding-left:18px;"><?php foreach ($flash['messages'] as $m): ?><li><?= $h($m) ?></li><?php endforeach; ?></ul>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= UserController::actionUrl('profile-update') ?>" data-validate novalidate>
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">

            <div class="form-row">
              <div class="form-group" style="margin-bottom:0">
                <label for="first_name">Prénom</label>
                <input id="first_name" name="first_name" type="text" maxlength="100" data-rule="required" value="<?= $h($val('first_name')) ?>">
                <small class="field-error"></small>
              </div>
              <div class="form-group" style="margin-bottom:0">
                <label for="last_name">Nom</label>
                <input id="last_name" name="last_name" type="text" maxlength="100" data-rule="required" value="<?= $h($val('last_name')) ?>">
                <small class="field-error"></small>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group" style="margin-bottom:0">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" maxlength="150" data-rule="required email" value="<?= $h($val('email')) ?>">
                <small class="field-error"></small>
              </div>
              <div class="form-group" style="margin-bottom:0">
                <label for="phone">Numéro de téléphone (facultatif)</label>
                <input id="phone" name="phone" type="tel" maxlength="20" autocomplete="tel" placeholder="ex. 22 123 456" data-rule="optional phone" value="<?= $h($val('phone')) ?>">
                <small class="field-error"></small>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group" style="margin-bottom:0">
                <label for="age">Âge</label>
                <input id="age" name="age" type="number" min="1" max="120" data-rule="required age" value="<?= $h($val('age')) ?>">
                <small class="field-error"></small>
              </div>
              <div class="form-group" style="margin-bottom:0">
                <label for="password">Nouveau mot de passe (laisser vide pour ne pas le changer)</label>
                <input id="password" name="password" type="password" autocomplete="new-password" data-rule="optional password">
                <small class="field-error"></small>
              </div>
            </div>

            <div class="form-group">
              <label for="current_password">Mot de passe actuel (requis pour changer l'e-mail ou le mot de passe)</label>
              <input id="current_password" name="current_password" type="password" autocomplete="current-password" data-rule="optional password">
              <small class="field-error"></small>
            </div>

            <div style="display:flex; gap:12px; flex-wrap:wrap;">
              <button class="module-btn" type="submit">Enregistrer les modifications</button>
              <a class="module-btn module-btn-light" href="<?= UserController::frontUrl() ?>">Retour à l'accueil</a>
            </div>
          </form>
        </div>

        <div class="module-panel danger-panel">
          <div class="module-title" style="margin-bottom: 12px;">
            <span class="eyebrow">Zone sensible</span>
            <h2 style="font-size: 20px; font-weight: 800;">Supprimer mon compte</h2>
          </div>
          <?php if ($isAdmin): ?>
            <p style="color: var(--ml-muted); margin:0;">Un compte administrateur ne peut pas être supprimé depuis cette page : il doit toujours rester au moins un administrateur.</p>
          <?php else: ?>
            <p style="color: var(--ml-muted); margin:0 0 16px;">La suppression est définitive : votre compte, vos informations et votre photo seront effacés. Confirmez avec votre mot de passe.</p>
            <form method="post" action="<?= UserController::actionUrl('profile-delete') ?>" data-validate data-confirm="Supprimer définitivement votre compte ? Cette action est irréversible." novalidate>
              <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
              <div class="form-group">
                <label for="delete_password">Votre mot de passe</label>
                <input id="delete_password" name="current_password" type="password" autocomplete="current-password" data-rule="required password">
                <small class="field-error"></small>
              </div>
              <button class="module-btn module-btn-coral" type="submit"><i class="fas fa-trash"></i> Supprimer mon compte</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>

  <footer class="fo-footer">
    <div class="fo-container">
      <div class="fo-footer-bottom" style="padding-top: 0;">
        <span>&copy; <?= date('Y') ?> MEDLINK — Vos informations personnelles ne sont visibles que par vous et par l'administration de la clinique.</span>
        <span>Plateforme médicale intégrée</span>
      </div>
    </div>
  </footer>
</div>

<script src="<?= BASE_URL ?>/views/assets/app.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
<script>
(function () {
  const mobileToggle = document.getElementById('foMobileToggle');
  const navCollapse = document.getElementById('foNavCollapse');
  if (mobileToggle && navCollapse) {
    mobileToggle.addEventListener('click', function () {
      const open = navCollapse.classList.toggle('open');
      mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  const dropdownWrap = document.getElementById('foModulesDropdown');
  const dropdownToggle = document.getElementById('foModulesToggle');
  if (dropdownWrap && dropdownToggle) {
    dropdownToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = dropdownWrap.classList.toggle('open');
      dropdownToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!dropdownWrap.contains(e.target)) {
        dropdownWrap.classList.remove('open');
        dropdownToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  document.querySelectorAll('.fo-lang-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.fo-lang-btn').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
    });
  });
})();
</script>
<?php include __DIR__ . '/_chatbot.php'; ?>
</body>
</html>
