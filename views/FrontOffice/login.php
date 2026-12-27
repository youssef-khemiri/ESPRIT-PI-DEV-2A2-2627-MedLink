<?php
require_once __DIR__ . '/../../controllers/UserController.php';

$controller = new UserController();
$controller->noCache();

// Déjà connecté : redirection selon le type (admin -> Back Office, normal -> Front Office)
$user = $controller->currentUser();
if ($user) {
    header('Location: ' . ($user['type'] === 'admin' ? UserController::backUrl() : UserController::frontUrl()));
    exit;
}

$flash = $controller->pullFlash();
$csrf  = $controller->csrfToken();
$e     = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$activeTab = ($flash['tab'] ?? 'login') === 'register' ? 'register' : 'login';
$old   = $flash['old'] ?? [];
$o     = fn(string $k, string $tab) => $e($activeTab === $tab ? ($old[$k] ?? '') : '');
$isSuccess = ($flash['type'] ?? '') === 'success';
$messages  = $flash['messages'] ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>MEDLINK — Connexion</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/views/assets/auth.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/auth.css') ?>">
</head>
<body>
<header class="top">
  <a class="brand" href="<?= UserController::loginUrl() ?>" aria-label="MEDLINK">
    <img src="<?= BASE_URL ?>/views/assets/medlink-logo.png?v=<?= (int) @filemtime(__DIR__ . '/../assets/medlink-logo.png') ?>" alt="MEDLINK">
  </a>
  <div class="top-meta">
    <span class="top-meta-item"><i class="far fa-clock"></i> 24/7 Assistance</span>
    <span class="top-meta-item"><i class="far fa-envelope"></i> contact@medlink.tn</span>
  </div>
</header>
<main class="container">
<?php if ($isSuccess && $messages): ?><div class="flash flash-success"><?= $e($messages[0]) ?></div><?php endif; ?>

<section class="auth-shell">
  <div class="auth-copy">
    <p class="eyebrow">PLATEFORME MÉDICALE INTÉGRÉE</p>
    <h1>Gérez votre santé en toute sérénité.</h1>
    <div class="ml-divider"></div>
    <p>Créez votre compte ou connectez-vous pour accéder à votre espace patient MEDLINK et à l'ensemble de vos services de soins.</p>
    <div class="auth-points">
      <span><i class="fas fa-shield-alt"></i> Données chiffrées</span>
      <span><i class="fas fa-user-md"></i> Espace personnalisé</span>
      <span><i class="fas fa-lock"></i> Session sécurisée</span>
    </div>
  </div>
  <div class="auth-card">
    <div class="auth-tabs">
      <button type="button" class="auth-tab <?= $activeTab === 'login' ? 'selected' : '' ?>" data-tab="login">Connexion</button>
      <button type="button" class="auth-tab <?= $activeTab === 'register' ? 'selected' : '' ?>" data-tab="register">Créer un compte</button>
    </div>
    <?php if (!$isSuccess && $messages): ?>
      <div class="alert-error"><?php if (count($messages) === 1): ?><?= $e($messages[0]) ?><?php else: ?><ul><?php foreach ($messages as $m): ?><li><?= $e($m) ?></li><?php endforeach; ?></ul><?php endif; ?></div>
    <?php endif; ?>

    <form class="auth-form <?= $activeTab === 'login' ? 'visible' : '' ?>" id="login-form" method="post" action="<?= UserController::actionUrl('login') ?>" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <h2>Bon retour !</h2><p class="form-hint">Connectez-vous avec votre adresse e-mail et votre mot de passe.</p>
      <label>E-mail <span class="ml-req">*</span>
        <span class="auth-input-wrap"><i class="fas fa-envelope"></i><input type="email" name="email" maxlength="150" autocomplete="email" placeholder="exemple@medlink.tn" data-rule="required email" value="<?= $o('email', 'login') ?>"></span>
        <small class="field-error"></small>
      </label>
      <label>Mot de passe <span class="ml-req">*</span>
        <span class="auth-input-wrap"><i class="fas fa-lock"></i><input type="password" name="password" autocomplete="current-password" placeholder="Votre mot de passe" data-rule="required password"></span>
        <small class="field-error"></small>
      </label>
      <button class="primary-button" type="submit">Se connecter <i class="fas fa-arrow-right"></i></button>
    </form>

    <form class="auth-form <?= $activeTab === 'register' ? 'visible' : '' ?>" id="register-form" method="post" action="<?= UserController::actionUrl('register') ?>" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <h2>Créer votre compte</h2><p class="form-hint">Renseignez vos informations pour rejoindre MEDLINK.</p>
      <div class="grid-2">
        <label>Prénom <span class="ml-req">*</span>
          <span class="auth-input-wrap"><i class="fas fa-user"></i><input name="first_name" maxlength="100" autocomplete="given-name" placeholder="Amine" data-rule="required" value="<?= $o('first_name', 'register') ?>"></span>
          <small class="field-error"></small>
        </label>
        <label>Nom <span class="ml-req">*</span>
          <span class="auth-input-wrap"><i class="fas fa-user"></i><input name="last_name" maxlength="100" autocomplete="family-name" placeholder="Ben Salah" data-rule="required" value="<?= $o('last_name', 'register') ?>"></span>
          <small class="field-error"></small>
        </label>
      </div>
      <label>E-mail <span class="ml-req">*</span>
        <span class="auth-input-wrap"><i class="fas fa-envelope"></i><input type="email" name="email" maxlength="150" autocomplete="email" placeholder="exemple@medlink.tn" data-rule="required email" value="<?= $o('email', 'register') ?>"></span>
        <small class="field-error"></small>
      </label>
      <label>Âge <span class="ml-req">*</span>
        <span class="auth-input-wrap"><i class="fas fa-birthday-cake"></i><input type="number" name="age" min="1" max="120" placeholder="28" data-rule="required age" value="<?= $o('age', 'register') ?>"></span>
        <small class="field-error"></small>
      </label>
      <label>Mot de passe <span class="ml-req">*</span>
        <span class="auth-input-wrap"><i class="fas fa-lock"></i><input type="password" name="password" autocomplete="new-password" placeholder="8 caractères minimum" data-rule="required password"></span>
        <small class="field-error"></small>
      </label>
      <button class="primary-button" type="submit">Créer mon compte <i class="fas fa-arrow-right"></i></button>
    </form>
  </div>
</section>
</main>
<footer class="footer">MEDLINK — Espace utilisateurs</footer>
<script src="<?= BASE_URL ?>/views/assets/app.js"></script>
<script>
// Onglets Connexion / Créer un compte
document.querySelectorAll('.auth-tab').forEach(function (button) {
  button.addEventListener('click', function () {
    document.querySelectorAll('.auth-tab').forEach(function (b) { b.classList.toggle('selected', b === button); });
    document.querySelectorAll('.auth-form').forEach(function (form) {
      form.classList.toggle('visible', form.id === button.getAttribute('data-tab') + '-form');
    });
  });
});
</script>
</body>
</html>
