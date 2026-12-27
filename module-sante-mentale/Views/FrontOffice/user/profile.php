<?php
$pageTitle = 'Mon profil · MEDLINK';
require __DIR__ . '/../../Shared/header.php';
?>

<div class="module-title">
  <p class="eyebrow">COMPTE PERSONNEL · MEDLINK</p>
  <h1>Mon profil</h1>
</div>

<?php if (!empty($error)): ?>
  <div class="module-notice" style="border-left-color:#c7372f;margin-bottom:18px;"><?= e($error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
  <div class="module-notice" style="border-left-color:#28c76f;margin-bottom:18px;"><?= e($success) ?></div>
<?php endif; ?>

<section class="module-panel" style="max-width:640px;">
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:18px;">
    <?php if (!empty($user['photo'])): ?>
      <img src="Views/assets/uploads/<?= e($user['photo']) ?>" alt="Photo de profil" style="width:68px;height:68px;border-radius:50%;object-fit:cover;border:2px solid var(--ml-terracotta);">
    <?php else: ?>
      <div style="width:68px;height:68px;border-radius:50%;background:var(--ml-forest);color:#fff;display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:700;">
        <?= e(strtoupper(substr((string)($user['first_name'] ?? 'U'), 0, 1))) ?>
      </div>
    <?php endif; ?>
    <div>
      <strong style="font-size:18px;color:var(--ml-forest);"><?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></strong>
      <div style="font-size:13px;color:var(--ml-text-muted);"><?= e($user['email'] ?? '') ?> · Rôle : <?= e($user['type'] ?? 'normal') ?></div>
    </div>
  </div>

  <form method="post" action="index.php?space=front&page=front.profile" enctype="multipart/form-data">
    <?= Security::csrfField() ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
      <div>
        <label for="prof_first" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Prénom</label>
        <input id="prof_first" name="first_name" type="text" required value="<?= e($user['first_name'] ?? '') ?>" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
      </div>
      <div>
        <label for="prof_last" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Nom</label>
        <input id="prof_last" name="last_name" type="text" required value="<?= e($user['last_name'] ?? '') ?>" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
      </div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
      <div>
        <label for="prof_age" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Âge</label>
        <input id="prof_age" name="age" type="number" min="1" max="120" required value="<?= e((int)($user['age'] ?? 18)) ?>" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
      </div>
      <div>
        <label for="prof_phone" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Téléphone</label>
        <input id="prof_phone" name="phone" type="text" value="<?= e($user['phone'] ?? '') ?>" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid var(--ml-border);border-radius:10px;">
      </div>
    </div>
    <div style="margin-bottom:16px;">
      <label for="prof_photo" style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;">Photo de profil (JPG/PNG/WEBP, max 2 Mo)</label>
      <input id="prof_photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
    </div>
    <button type="submit" class="module-btn">Enregistrer les modifications</button>
  </form>
</section>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
