<div class="adm-pagehead">
  <div>
    <h1>États de santé</h1>
    <p>Catalogue proposé aux visiteurs du Front Office. Un état ne peut être supprimé que s'il n'a plus aucun conseil.</p>
  </div>
  <div class="adm-actions">
    <a class="adm-btn adm-btn-primary" href="<?= BASE_URL ?>/admin/health/create"><i class="fas fa-plus"></i> Ajouter un état</a>
  </div>
</div>

<section class="adm-card">
  <?php if (!$conditions): ?>
    <div class="adm-empty"><i class="fas fa-heartbeat"></i><strong>Aucun état de santé enregistré</strong>Cliquez sur « Ajouter un état » pour créer le premier.</div>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>État de santé</th><th>Conseils associés</th><th class="col-actions">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($conditions as $condition):
        $nb = $counts[mb_strtolower(trim($condition['type_maladie']))] ?? 0; ?>
        <tr>
          <td><span class="adm-name"><?= e($condition['type_maladie']) ?></span></td>
          <td>
            <?php if ($nb): ?>
              <a class="adm-badge" href="<?= BASE_URL ?>/admin/advice?etat=<?= urlencode($condition['type_maladie']) ?>"><?= $nb ?> conseil<?= $nb > 1 ? 's' : '' ?></a>
            <?php else: ?>
              <span class="adm-badge warning">Aucun conseil</span>
            <?php endif; ?>
          </td>
          <td class="col-actions">
            <div class="adm-row-actions">
              <a class="adm-btn adm-btn-secondary adm-btn-sm" href="<?= BASE_URL ?>/admin/health/edit?id=<?= (int)$condition['id_etat_sante'] ?>"><i class="fas fa-pen"></i> Modifier</a>
              <form method="post" action="<?= BASE_URL ?>/admin/health/delete" onsubmit="return confirm('Supprimer cet état de santé ?')">
                <input type="hidden" name="id_etat_sante" value="<?= (int)$condition['id_etat_sante'] ?>">
                <button class="adm-btn adm-btn-danger adm-btn-sm" type="submit" <?= $nb ? 'disabled title="Supprimez d\'abord ses conseils"' : '' ?>><i class="fas fa-trash"></i> Supprimer</button>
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
