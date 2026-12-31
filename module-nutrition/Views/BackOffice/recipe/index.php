<?php use Models\Advice; ?>
<div class="adm-pagehead">
  <div>
    <h1>Recettes</h1>
    <p>Repas proposés dans le Front Office pour chaque état de santé, avec leurs ingrédients et leurs étapes de préparation.</p>
  </div>
  <div class="adm-actions">
    <a class="adm-btn adm-btn-primary" href="<?= BASE_URL ?>/admin/recipes/create<?= $filter ? '?etat=' . (int)$filter : '' ?>"><i class="fas fa-plus"></i> Ajouter une recette</a>
  </div>
</div>

<section class="adm-card">
  <div class="adm-toolbar">
    <form method="get" action="<?= BASE_URL ?>/admin/recipes">
      <label for="etat">État de santé</label>
      <select class="adm-input" id="etat" name="etat" onchange="this.form.submit()">
        <option value="">Tous les états</option>
        <?php foreach ($conditions as $c): ?>
          <option value="<?= (int)$c['id_etat_sante'] ?>" <?= $filter === (int)$c['id_etat_sante'] ? 'selected' : '' ?>><?= e($c['type_maladie']) ?></option>
        <?php endforeach; ?>
      </select>
      <input class="adm-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher une recette…" aria-label="Rechercher une recette">
      <button class="adm-btn adm-btn-secondary adm-btn-sm" type="submit"><i class="fas fa-magnifying-glass"></i> Rechercher</button>
      <?php if ($filter || $q !== ''): ?><a class="adm-btn adm-btn-secondary adm-btn-sm" href="<?= BASE_URL ?>/admin/recipes">Réinitialiser</a><?php endif; ?>
    </form>
    <span class="adm-result-count"><?= count($items) ?> recette<?= count($items) > 1 ? 's' : '' ?></span>
  </div>

  <?php if (!$items): ?>
    <div class="adm-empty"><i class="fas fa-utensils"></i><strong>Aucune recette<?= $filter || $q !== '' ? ' pour ce filtre' : '' ?></strong>Cliquez sur « Ajouter une recette » pour en créer une.</div>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>Photo</th><th>Recette</th><th>État de santé</th><th>Préparation</th><th class="col-actions">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($items as $r): $img = Advice::imageUrl($r['image_path']); ?>
        <tr>
          <td><?php if ($img): ?><img class="adm-thumb" src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><span class="adm-thumb-empty" title="Aucune photo"><i class="fas fa-image"></i></span><?php endif; ?></td>
          <td>
            <div class="adm-name"><?= e($r['titre']) ?></div>
            <div class="adm-excerpt"><?= e(mb_strimwidth($r['description'], 0, 110, '…')) ?></div>
          </td>
          <td><span class="adm-badge"><?= e($r['type_maladie']) ?></span></td>
          <td class="adm-sub-txt" style="white-space:nowrap">
            <i class="far fa-clock"></i> <?= (int)$r['duree_minutes'] ?> min · <?= (int)$r['portions'] ?> pers.<br>
            <i class="fas fa-carrot"></i> <?= (int)$r['nb_ingredients'] ?> ingrédient<?= (int)$r['nb_ingredients'] > 1 ? 's' : '' ?>
          </td>
          <td class="col-actions">
            <div class="adm-row-actions">
              <a class="adm-btn adm-btn-secondary adm-btn-sm" href="<?= BASE_URL ?>/admin/recipes/edit?id=<?= (int)$r['id_recette'] ?>"><i class="fas fa-pen"></i> Modifier</a>
              <form method="post" action="<?= BASE_URL ?>/admin/recipes/delete" onsubmit="return confirm('Supprimer cette recette ? Elle sera aussi retirée des journaux des visiteurs.')">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id_recette" value="<?= (int)$r['id_recette'] ?>">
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
