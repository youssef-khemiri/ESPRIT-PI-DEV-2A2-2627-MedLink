<?php use Models\Advice; ?>
<div class="adm-pagehead">
  <div>
    <h1>Conseils nutritionnels</h1>
    <p>Chaque conseil s'affiche dans le Front Office pour l'état de santé auquel il est associé.</p>
  </div>
  <div class="adm-actions">
    <a class="adm-btn adm-btn-primary" href="<?= BASE_URL ?>/admin/advice/create"><i class="fas fa-plus"></i> Ajouter un conseil</a>
  </div>
</div>

<section class="adm-card">
  <div class="adm-toolbar">
    <form method="get" action="<?= BASE_URL ?>/admin/advice">
      <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
      <label for="etat">État de santé</label>
      <select class="adm-input" id="etat" name="etat" onchange="this.form.submit()">
        <option value="">Tous les états</option>
        <?php foreach ($conditions as $c): ?>
          <option value="<?= e($c['type_maladie']) ?>" <?= mb_strtolower($filter) === mb_strtolower($c['type_maladie']) ? 'selected' : '' ?>><?= e($c['type_maladie']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($filter !== '' || $q !== ''): ?><a class="adm-btn adm-btn-secondary adm-btn-sm" href="<?= BASE_URL ?>/admin/advice">Réinitialiser</a><?php endif; ?>
    </form>
    <span class="adm-result-count"><?= count($items) ?> conseil<?= count($items) > 1 ? 's' : '' ?></span>
  </div>

  <?php if (!$items): ?>
    <div class="adm-empty"><i class="fas fa-apple-alt"></i><strong>Aucun conseil<?= $filter !== '' ? ' pour cet état' : '' ?></strong>Cliquez sur « Ajouter un conseil » pour en créer un.</div>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>Photo</th><th>Conseil</th><th>État de santé</th><th class="col-actions">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($items as $item): $img = Advice::imageUrl($item['image_path']); ?>
        <tr>
          <td><?php if ($img): ?><img class="adm-thumb" src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><span class="adm-thumb-empty" title="Aucune photo"><i class="fas fa-image"></i></span><?php endif; ?></td>
          <td>
            <div class="adm-name"><?= e($item['nom_conseil']) ?></div>
            <div class="adm-excerpt"><?= e(mb_strimwidth($item['conseil'], 0, 110, '…')) ?></div>
          </td>
          <td><span class="adm-badge"><?= e($item['type_maladie']) ?></span></td>
          <td class="col-actions">
            <div class="adm-row-actions">
              <a class="adm-btn adm-btn-secondary adm-btn-sm" href="<?= BASE_URL ?>/admin/advice/edit?id=<?= (int)$item['id_conseil'] ?>"><i class="fas fa-pen"></i> Modifier</a>
              <form method="post" action="<?= BASE_URL ?>/admin/advice/delete" onsubmit="return confirm('Supprimer ce conseil ?')">
                <input type="hidden" name="id_conseil" value="<?= (int)$item['id_conseil'] ?>">
                <button class="adm-btn adm-btn-danger adm-btn-sm" type="submit"><i class="fas fa-trash"></i> Supprimer</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
