<?php
$pageTitle = 'Gestion des bilans – APPLE Santé mentale';
require __DIR__ . '/../../Shared/header.php';
$proposalsByBilan = $proposalsByBilan ?? [];
?>
<section class="vx-page-head">
  <div>
    <p class="vx-eyebrow">APPLE · SANTÉ MENTALE</p>
    <h1>Gestion des bilans</h1>
    <p>Un bilan manuel reste en brouillon jusqu'à validation. Modifier un bilan publié le repasse en brouillon jusqu'à republication et régénération du PDF.</p>
  </div>
  <div class="vx-actions-group">
    <a class="vx-btn-light" href="index.php?space=back&page=admin.ai">Génération IA</a>
    <a class="vx-btn-primary" href="index.php?space=back&page=admin.bilan.create">＋ Créer un bilan</a>
  </div>
</section>

<?php if (empty($schemaReady)): ?>
  <p class="vx-alert">
    Attention : les colonnes <code>origine</code> et/ou <code>fichier_pdf</code> sont absentes de la table <code>BILAN</code> dans MySQL. Exécutez <code>migration_apple.sql</code> dans phpMyAdmin.
  </p>
<?php endif; ?>
<?php if (!empty($flashSuccess)): ?><p class="vx-success"><?= e($flashSuccess) ?></p><?php endif; ?>
<?php if (!empty($flashError)): ?><p class="vx-alert"><?= e($flashError) ?></p><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><p class="vx-success">Bilan supprimé.</p><?php endif; ?>

<section class="vx-table-card">
  <div class="vx-toolbar">
    <div class="vx-filter-pills" id="vxBilanFilters">
      <button type="button" class="vx-filter-btn active" data-filter-bilan="all">Tous (<?= e($bilanStats['total'] ?? count($bilans)) ?>)</button>
      <button type="button" class="vx-filter-btn" data-filter-bilan="publie">Publiés (<?= e($bilanStats['published'] ?? 0) ?>)</button>
      <button type="button" class="vx-filter-btn" data-filter-bilan="brouillon">Brouillons (<?= e($bilanStats['draft'] ?? 0) ?>)</button>
      <button type="button" class="vx-filter-btn" data-filter-bilan="IA">Origine IA (<?= e($bilanStats['ia'] ?? 0) ?>)</button>
      <button type="button" class="vx-filter-btn" data-filter-bilan="ADMIN">Origine Admin (<?= e($bilanStats['admin'] ?? 0) ?>)</button>
      <button type="button" class="vx-filter-btn" data-filter-bilan="review">À vérifier</button>
    </div>
    <div class="vx-filter-inputs">
      <input type="search" class="vx-filter-input" id="vxBilanSearchInput" placeholder="Rechercher bilan, test, stress...">
    </div>
  </div>

  <div class="vx-table-scroll">
    <table class="vx-table" id="vxBilansTable">
      <thead>
        <tr>
          <th>ID bilan</th>
          <th>Patient / Test associé</th>
          <th>Score total</th>
          <th>Niveau de stress</th>
          <th>Origine</th>
          <th>Date de création</th>
          <th>Statut</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($bilans as $b):
          $bid = (int)$b['idbilan'];
          $isPub = ($b['statut'] ?? '') === 'publie';
          $origine = strtoupper((string)($b['origine'] ?? 'ADMIN'));
          $score = (int)$b['scoretotal'];
          $hasProposal = !empty($proposalsByBilan[$bid]);
          $needsReview = $hasProposal || (!$isPub && $score >= 12);
          $hasPdf = $isPub && !empty($b['fichier_pdf']) && PdfGenerator::resolveSafePath($b['fichier_pdf']) !== null;
          $searchText = strtolower('#' . $bid . ' #' . $b['idtest'] . ' ' . $b['nomtest'] . ' ' . $b['niveaustress'] . ' ' . $origine . ' ' . $b['statut']);
        ?>
          <tr data-statut="<?= e($b['statut']) ?>"
              data-origine="<?= e($origine) ?>"
              data-review="<?= $needsReview ? '1' : '0' ?>"
              data-search="<?= e($searchText) ?>">
            <td><strong>#<?= e($bid) ?></strong></td>
            <td>
              <a class="vx-row-title" href="index.php?space=back&page=admin.test.show&id=<?= e($b['idtest']) ?>">
                <?= e($b['nomtest']) ?>
              </a>
              <span class="vx-row-sub">Test #<?= e($b['idtest']) ?> · <?= !empty($b['iduser']) ? ('Patient #' . e($b['iduser'])) : 'Session autonome' ?></span>
            </td>
            <td><strong><?= $score ?> / 18</strong></td>
            <td><?= e($b['niveaustress']) ?></td>
            <td>
              <span class="vx-pill <?= $origine === 'IA' ? 'vx-pill-ink' : 'vx-pill-coral' ?>"><?= e($origine) ?></span>
            </td>
            <td><?= e($b['date']) ?></td>
            <td>
              <span class="vx-pill <?= $isPub ? 'vx-pill-green' : 'vx-pill-orange' ?>">
                <?= $isPub ? 'Publié' : 'Brouillon' ?>
              </span>
              <?php if ($needsReview): ?>
                <span class="vx-pill vx-pill-coral">À vérifier</span>
              <?php endif; ?>
            </td>
            <td class="vx-actions-cell">
              <div class="vx-actions-group">
                <a class="vx-btn-light vx-btn-sm" href="index.php?space=back&page=admin.bilan.show&id=<?= e($bid) ?>">Consulter</a>
                <a class="vx-btn-light vx-btn-sm" href="index.php?space=back&page=admin.bilan.edit&id=<?= e($bid) ?>">Modifier</a>
                <?php if (!$isPub): ?>
                  <form method="post" action="index.php?space=back&page=admin.bilan.publish" class="vx-inline-form">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="id" value="<?= e($bid) ?>">
                    <button type="submit" class="vx-btn-green vx-btn-sm">Publier</button>
                  </form>
                <?php endif; ?>
                <?php if ($hasPdf): ?>
                  <a class="vx-btn-primary vx-btn-sm" target="_blank" rel="noopener" href="index.php?space=back&page=admin.bilan.pdf&id=<?= e($bid) ?>">PDF</a>
                <?php endif; ?>
                <form method="post" action="index.php?space=back&page=admin.bilan.delete" class="vx-inline-form" onsubmit="return confirm('Supprimer définitivement ce bilan ?');">
                  <?= Security::csrfField() ?>
                  <input type="hidden" name="id" value="<?= e($bid) ?>">
                  <button type="submit" class="vx-btn-danger vx-btn-sm">Supprimer</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$bilans): ?>
          <tr><td colspan="8" class="vx-empty">Aucun bilan enregistré.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
