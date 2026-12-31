<?php
$goalLbl = ['perdre' => 'Perdre du poids', 'maintenir' => 'Maintenir', 'prendre' => 'Prendre du poids'];
$n = fn($v) => rtrim(rtrim((string)$v, '0'), '.');
?>
<div class="adm-pagehead">
  <div>
    <h1>Bilans objectif poids</h1>
    <p>Bilans réalisés par les visiteurs dans « Mon objectif poids ». Les états de santé viennent d'une jointure avec le catalogue ; le nom et les coordonnées viennent du compte (table users), jamais d'une copie.</p>
  </div>
</div>

<section class="adm-stats" aria-label="Répartition">
  <div class="adm-card adm-stat"><span class="adm-stat-icon rose"><i class="fas fa-bullseye"></i></span><div><div class="adm-stat-value"><?= count($bilans) ?></div><div class="adm-stat-label">Bilans</div></div></div>
  <div class="adm-card adm-stat"><span class="adm-stat-icon navy"><i class="fas fa-arrow-trend-down"></i></span><div><div class="adm-stat-value"><?= (int)$byGoal['perdre'] ?></div><div class="adm-stat-label">Perdre du poids</div></div></div>
  <div class="adm-card adm-stat"><span class="adm-stat-icon green"><i class="fas fa-arrow-trend-up"></i></span><div><div class="adm-stat-value"><?= (int)$byGoal['prendre'] ?></div><div class="adm-stat-label">Prendre du poids</div></div></div>
  <div class="adm-card adm-stat"><span class="adm-stat-icon amber"><i class="fas fa-wand-magic-sparkles"></i></span><div><div class="adm-stat-value"><?= (int)$bySource['ia'] ?></div><div class="adm-stat-label">Analyses par l'IA</div></div></div>
</section>

<section class="adm-card">
  <?php if (!$bilans): ?>
    <div class="adm-empty"><i class="fas fa-bullseye"></i><strong>Aucun bilan pour le moment</strong>Ils apparaîtront ici dès qu'un visiteur aura rempli « Mon objectif poids ».</div>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>Bilan</th><th>Personne</th><th>Objectif</th><th>États de santé</th><th>Calories</th><th class="col-actions">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($bilans as $b):
        $who = trim(($b['prenom'] ?? '') . ' ' . ($b['nom'] ?? '')); ?>
        <tr>
          <td><span class="adm-name">n° <?= (int)$b['id_bilan'] ?></span><div class="adm-sub-txt"><?= e(date('d/m/Y H:i', strtotime($b['date_bilan']))) ?></div></td>
          <td>
            <span class="adm-name"><?= e($who !== '' ? $who : 'Visiteur anonyme') ?></span>
            <div class="adm-sub-txt"><?= $b['sexe'] === 'M' ? 'Homme' : 'Femme' ?> · <?= (int)$b['age'] ?> ans · <?= $n($b['poids_kg']) ?> kg · IMC <?= $n($b['imc']) ?><?= $b['id_utilisateur'] ? ' · compte n° ' . (int)$b['id_utilisateur'] : '' ?></div>
            <?php if (!empty($b['email']) || !empty($b['telephone'])): ?><div class="adm-sub-txt"><?= e(trim(($b['email'] ?? '') . (!empty($b['telephone']) ? ' · ' . $b['telephone'] : ''), ' ·')) ?></div><?php endif; ?>
          </td>
          <td><span class="adm-badge neutral"><?= e($goalLbl[$b['objectif']] ?? $b['objectif']) ?></span><?php if ($b['poids_cible_kg'] !== null): ?><div class="adm-sub-txt">cible <?= $n($b['poids_cible_kg']) ?> kg</div><?php endif; ?></td>
          <td><?php if ($b['etats']): ?><div class="adm-tags"><?php foreach ($b['etats'] as $s): ?><span class="adm-badge"><?= e($s) ?></span><?php endforeach; ?></div><?php else: ?><span class="adm-sub-txt">—</span><?php endif; ?></td>
          <td><span class="adm-count"><?= (int)$b['calories_cibles'] ?></span> <span class="adm-sub-txt">kcal</span><div class="adm-sub-txt"><?= $b['source_analyse'] === 'ia' ? 'analyse IA' : 'analyse locale' ?></div></td>
          <td class="col-actions">
            <form method="post" action="<?= BASE_URL ?>/admin/bilans/delete" onsubmit="return confirm('Supprimer ce bilan ?')">
              <input type="hidden" name="id_bilan" value="<?= (int)$b['id_bilan'] ?>">
              <button class="adm-btn adm-btn-danger adm-btn-sm" type="submit"><i class="fas fa-trash"></i> Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
