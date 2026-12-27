<?php
$isEdit = !empty($editUser);
$pageTitle = ($isEdit ? 'Modifier un utilisateur' : 'Ajouter un utilisateur') . ' · Back Office';
require __DIR__ . '/../../Shared/header.php';
?>

<div class="vx-card" style="padding:22px;max-width:640px;">
  <h1 class="vx-card-title" style="margin:0 0 14px;"><?= $isEdit ? 'Modifier l’utilisateur' : 'Nouvel utilisateur' ?></h1>

  <?php if (!empty($error)): ?>
    <div style="background:#FFF0F0;border-left:4px solid #EA5455;padding:10px 14px;border-radius:8px;margin-bottom:14px;color:#963B3B;">
      <?= e($error) ?>
    </div>
  <?php endif; ?>

  <form method="post" action="index.php?space=back&page=<?= $isEdit ? ('admin.user.edit&id=' . e((int)$editUser['id'])) : 'admin.user.create' ?>">
    <?= Security::csrfField() ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
      <div>
        <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Prénom</label>
        <input name="first_name" type="text" required value="<?= e($editUser['first_name'] ?? '') ?>" style="width:100%;box-sizing:border-box;padding:9px 11px;border:1px solid var(--ml-border);border-radius:8px;">
      </div>
      <div>
        <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Nom</label>
        <input name="last_name" type="text" required value="<?= e($editUser['last_name'] ?? '') ?>" style="width:100%;box-sizing:border-box;padding:9px 11px;border:1px solid var(--ml-border);border-radius:8px;">
      </div>
    </div>
    <div style="margin-bottom:12px;">
      <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">E-mail</label>
      <input name="email" type="email" required value="<?= e($editUser['email'] ?? '') ?>" style="width:100%;box-sizing:border-box;padding:9px 11px;border:1px solid var(--ml-border);border-radius:8px;">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:12px;">
      <div>
        <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Âge</label>
        <input name="age" type="number" min="1" max="120" required value="<?= e((int)($editUser['age'] ?? 25)) ?>" style="width:100%;box-sizing:border-box;padding:9px 11px;border:1px solid var(--ml-border);border-radius:8px;">
      </div>
      <div>
        <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Téléphone</label>
        <input name="phone" type="text" value="<?= e($editUser['phone'] ?? '') ?>" style="width:100%;box-sizing:border-box;padding:9px 11px;border:1px solid var(--ml-border);border-radius:8px;">
      </div>
      <div>
        <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Rôle</label>
        <select name="type" style="width:100%;padding:9px 11px;border:1px solid var(--ml-border);border-radius:8px;">
          <option value="normal" <?= ($editUser['type'] ?? 'normal') === 'normal' ? 'selected' : '' ?>>Patient</option>
          <option value="admin" <?= ($editUser['type'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>
      </div>
    </div>
    <div style="margin-bottom:16px;">
      <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Mot de passe <?= $isEdit ? '(laisser vide pour conserver)' : '' ?></label>
      <input name="password" type="password" <?= $isEdit ? '' : 'required minlength="6"' ?> style="width:100%;box-sizing:border-box;padding:9px 11px;border:1px solid var(--ml-border);border-radius:8px;">
    </div>
    <div style="display:flex;gap:10px;">
      <button type="submit" class="vx-btn vx-btn-primary">Enregistrer</button>
      <a href="index.php?space=back&page=admin.users" class="vx-btn-light" style="text-decoration:none;padding:9px 14px;">Annuler</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
