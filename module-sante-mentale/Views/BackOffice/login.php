<?php $pageTitle = 'Connexion Administration – APPLE Santé mentale'; require __DIR__ . '/../Shared/header.php'; ?>
<section class="vx-login-card">
  <span class="vx-eyebrow">MEDLINK · APPLE – SANTÉ MENTALE</span>
  <h1>Connexion administrateur</h1>
  <p>Accès sécurisé à l'espace d'administration des tests et bilans psychologiques.</p>

  <?php if (isset($_GET['logged_out'])): ?>
    <p class="vx-success">Vous avez été déconnecté.</p>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <p class="vx-alert"><?= e($error) ?></p>
  <?php endif; ?>

  <form method="post" action="index.php?space=back&page=admin.login">
    <?= Security::csrfField() ?>
    <label class="vx-field">Identifiant
      <input type="text" name="username" autocomplete="username" required value="<?= e($_POST['username'] ?? '') ?>">
    </label>
    <label class="vx-field">Mot de passe
      <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button type="submit" class="vx-btn-primary">Se connecter</button>
  </form>
</section>
<?php require __DIR__ . '/../Shared/footer.php'; ?>
