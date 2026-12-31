<?php
// Contenu de « Mon profil », commun au Front Office et au Back Office (une seule version à maintenir).
// Variables attendues : $user, $flash, $csrf, $h, $val, $photo, $initial, $isAdmin.
// $fromBack = true : après un envoi de formulaire, on reste dans le Back Office.
if (!isset($user)) exit;
$from = !empty($fromBack) ? '&from=back' : '';
?>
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
          <form method="post" action="<?= UserController::actionUrl('profile-photo') . $from ?>" enctype="multipart/form-data" class="photo-form" data-validate novalidate>
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <div class="form-group" style="margin-bottom:0;">
              <label for="photo" class="module-btn module-btn-coral"><i class="fas fa-camera"></i> Changer la photo</label>
              <input id="photo" class="visually-hidden" name="photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-max-mb="2" data-autosubmit>
              <small class="field-error"></small>
            </div>
            <noscript><button class="module-btn" type="submit">Envoyer la photo</button></noscript>
          </form>
          <?php if ($photo): ?>
            <form method="post" action="<?= UserController::actionUrl('profile-photo') . $from ?>" class="photo-form" data-validate data-confirm="Supprimer votre photo de profil ?" novalidate>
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
            <div class="module-notice" style="margin-bottom: 18px; border-left-color: <?= ($flash['type'] ?? '') === 'success' ? '#233327' : '#52857e' ?>;">
              <ul style="margin:0; padding-left:18px;"><?php foreach ($flash['messages'] as $m): ?><li><?= $h($m) ?></li><?php endforeach; ?></ul>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= UserController::actionUrl('profile-update') . $from ?>" data-validate novalidate>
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
              <a class="module-btn module-btn-light" href="<?= !empty($fromBack) ? UserController::backUrl() : UserController::frontUrl() ?>"><?= !empty($fromBack) ? 'Retour au tableau de bord' : 'Retour à l\'accueil' ?></a>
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
            <form method="post" action="<?= UserController::actionUrl('profile-delete') . $from ?>" data-validate data-confirm="Supprimer définitivement votre compte ? Cette action est irréversible." novalidate>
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
