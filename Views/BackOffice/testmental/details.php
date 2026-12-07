<?php $pageTitle = 'Détail du test #' . (int)$test['idtest']; require __DIR__ . '/../../Shared/header.php'; ?>
<section class="vx-page-head">
  <div>
    <p class="vx-eyebrow">APPLE · CONSULTATION TEST</p>
    <h1>Test #<?= e($test['idtest']) ?> — <?= e($test['nomtest']) ?></h1>
    <p>Réalisé le <?= e($test['date']) ?></p>
  </div>
  <a class="vx-btn-light" href="index.php?space=back&page=admin.tests">Retour aux tests</a>
</section>

<div class="vx-loading-banner" id="vxAiLoadingBanner" role="status" aria-live="polite">
  <span class="vx-spinner"></span>
  <span>Génération du bilan par l'intelligence artificielle en cours…</span>
</div>

<section class="vx-table-card">
  <div class="vx-table-scroll">
    <table class="vx-table">
      <tbody>
        <tr><th>Patient</th><td><?= !empty($test['iduser']) ? ('Patient #' . e($test['iduser'])) : 'Session autonome (iduser NULL)' ?></td></tr>
        <?php foreach ([
            'etatmental' => 'État mental',
            'ideenoir' => 'Idées noires',
            'estimesoi' => 'Estime de soi',
            'isolement' => 'Isolement',
            'desepoir' => 'Désespoir',
            'souffrance' => 'Souffrance psychologique',
        ] as $key => $label): ?>
          <tr><th><?= e($label) ?></th><td><strong><?= e($test[$key]) ?></strong> / 3</td></tr>
        <?php endforeach; ?>
        <tr>
          <th>Score total (calcul serveur)</th>
          <td>
            <span class="vx-pill <?= $score >= 12 ? 'vx-pill-red' : ($score >= 6 ? 'vx-pill-orange' : 'vx-pill-green') ?>">
              <?= e($score) ?> / 18
            </span>
          </td>
        </tr>
        <tr><th>Date de réalisation</th><td><?= e($test['date']) ?></td></tr>
      </tbody>
    </table>
  </div>
</section>

<div class="vx-action-bar">
  <?php if (!empty($bilan)): ?>
    <a class="vx-btn-primary" href="index.php?space=back&page=admin.bilan.show&id=<?= e($bilan['idbilan']) ?>">
      Consulter le bilan #<?= e($bilan['idbilan']) ?> (<?= e($bilan['statut']) ?>)
    </a>
    <a class="vx-btn-light" href="index.php?space=back&page=admin.bilan.edit&id=<?= e($bilan['idbilan']) ?>">Modifier le bilan</a>
  <?php else: ?>
    <a class="vx-btn-primary" href="index.php?space=back&page=admin.bilan.create&idtest=<?= e($test['idtest']) ?>">Créer un bilan manuel (brouillon)</a>
    <form method="post" action="index.php?space=back&page=admin.bilan.generate_ai" class="vx-inline-form vx-ai-form">
      <?= Security::csrfField() ?>
      <input type="hidden" name="idtest" value="<?= e($test['idtest']) ?>">
      <button type="submit" class="vx-btn-coral">Générer un bilan avec l'IA</button>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
