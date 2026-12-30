<?php
$pageTitle = 'Connexion & Inscription · MEDLINK';
require __DIR__ . '/../../Shared/header.php';
$activeTab = $activeTab ?? 'login';
?>

<div class="module-title">
  <p class="eyebrow">COMPTE PERSONNEL · MEDLINK</p>
  <h1><?= $activeTab === 'register' ? 'Créer un compte' : 'Connexion' ?></h1>
</div>

<?php if (!empty($error)): ?>
  <div class="module-notice" style="border-left-color:#c7372f;margin-bottom:18px;">
    <strong>Erreur :</strong> <?= e($error) ?>
  </div>
<?php endif; ?>

<section class="module-panel" style="max-width:540px;margin:0 auto;">
  <div style="display:flex;gap:8px;margin-bottom:18px;">
    <a href="index.php?space=front&page=front.login" class="module-btn <?= $activeTab === 'login' ? '' : 'module-btn-light' ?>" style="text-decoration:none;flex:1;text-align:center;">Connexion</a>
    <a href="index.php?space=front&page=front.register" class="module-btn <?= $activeTab === 'register' ? '' : 'module-btn-light' ?>" style="text-decoration:none;flex:1;text-align:center;">Inscription</a>
  </div>

  <?php if ($activeTab === 'register'): ?>
    <form method="post" action="index.php?space=front&page=front.register">
      <?= Security::csrfField() ?>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
        <div>
          <label for="reg_first" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Prénom</label>
          <input id="reg_first" name="first_name" type="text" required style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
        </div>
        <div>
          <label for="reg_last" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Nom</label>
          <input id="reg_last" name="last_name" type="text" required style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
        </div>
      </div>
      <div style="margin-bottom:12px;">
        <label for="reg_email" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Adresse e-mail</label>
        <input id="reg_email" name="email" type="email" required style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
        <div>
          <label for="reg_age" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Âge</label>
          <input id="reg_age" name="age" type="number" min="1" max="120" value="25" required style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
        </div>
        <div>
          <label for="reg_phone" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Téléphone</label>
          <input id="reg_phone" name="phone" type="text" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
        </div>
      </div>
      <div style="margin-bottom:16px;">
        <label for="reg_pass" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Mot de passe (min. 6 caractères)</label>
        <input id="reg_pass" name="password" type="password" minlength="6" required style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
      </div>
      <button type="submit" class="module-btn module-btn-coral" style="width:100%;">Créer mon compte</button>
    </form>
  <?php else: ?>
    <form method="post" action="index.php?space=front&page=front.login">
      <?= Security::csrfField() ?>
      <div style="margin-bottom:12px;">
        <label for="login_email" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Adresse e-mail</label>
        <input id="login_email" name="email" type="email" required style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
      </div>
      <div style="margin-bottom:16px;">
        <label for="login_pass" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Mot de passe</label>
        <input id="login_pass" name="password" type="password" required style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
      </div>
      <button type="submit" class="module-btn" style="width:100%;">Se connecter</button>
    </form>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
