<?php
$pageTitle = 'Gestion des utilisateurs · Back Office';
require __DIR__ . '/../../Shared/header.php';
?>

<div class="vx-card" style="padding:20px 22px;">
  <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
    <div>
      <h1 class="vx-card-title" style="margin:0;">Gestion des utilisateurs</h1>
      <p class="vx-card-sub" style="margin:4px 0 0;">Comptes patients et administrateurs MEDLINK</p>
    </div>
    <a href="index.php?space=back&page=admin.user.create" class="vx-btn vx-btn-primary" style="text-decoration:none;">+ Ajouter un utilisateur</a>
  </div>

  <div class="vx-table-wrap">
    <table class="vx-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nom</th>
          <th>E-mail</th>
          <th>Âge / Tél.</th>
          <th>Rôle</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($usersList as $u): ?>
          <tr>
            <td>#<?= e((int)$u['id']) ?></td>
            <td><strong><?= e(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?></strong></td>
            <td><?= e($u['email'] ?? '') ?></td>
            <td><?= e((int)($u['age'] ?? 0)) ?> ans · <?= e($u['phone'] ?: '—') ?></td>
            <td>
              <span class="vx-pill <?= ($u['type'] ?? '') === 'admin' ? 'vx-pill-red' : 'vx-pill-green' ?>">
                <?= ($u['type'] ?? '') === 'admin' ? 'Admin' : 'Patient' ?>
              </span>
            </td>
            <td style="display:flex;gap:8px;align-items:center;">
              <a href="index.php?space=back&page=admin.user.edit&id=<?= e((int)$u['id']) ?>" class="vx-btn-light vx-btn-sm" style="text-decoration:none;">Modifier</a>
              <?php if ((int)$u['id'] !== Security::currentPatientId()): ?>
                <form method="post" action="index.php?space=back&page=admin.user.delete" onsubmit="return confirm('Supprimer cet utilisateur ?');" style="margin:0;">
                  <?= Security::csrfField() ?>
                  <input type="hidden" name="id" value="<?= e((int)$u['id']) ?>">
                  <button type="submit" class="vx-btn-danger vx-btn-sm">Supprimer</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$usersList): ?>
          <tr><td colspan="6" class="vx-empty">Aucun utilisateur enregistré.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
