<?php $pageTitle = 'Mes bilans'; require __DIR__ . '/../../Shared/header.php'; ?>
<section class="module-title">
  <p class="eyebrow">SANTÉ MENTALE · APPLE</p>
  <h1>Mes bilans publiés</h1>
  <p>Consultez uniquement vos bilans validés et publiés, ainsi que leurs recommandations et documents PDF.</p>
</section>

<div class="module-table-wrap">
  <table class="module-table">
    <thead>
      <tr>
        <th>Test</th>
        <th>Score / 18</th>
        <th>Niveau de stress</th>
        <th>État psychologique</th>
        <th>Origine</th>
        <th>Publication</th>
        <th>PDF</th>
        <th>Détail</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($bilans as $b):
        $hasPdf = !empty($b['fichier_pdf']) && PdfGenerator::resolveSafePath($b['fichier_pdf']) !== null;
      ?>
        <tr>
          <td><?= e($b['nomtest']) ?> (#<?= e($b['idtest']) ?>)</td>
          <td><strong><?= e($b['scoretotal']) ?> / 18</strong></td>
          <td><?= e($b['niveaustress']) ?></td>
          <td><?= e($b['etatpsychologique']) ?></td>
          <td><span class="module-status"><?= e($b['origine'] ?? 'ADMIN') ?></span></td>
          <td><?= e($b['date_publication'] ?? $b['date']) ?></td>
          <td>
            <?php if ($hasPdf): ?>
              <a target="_blank" rel="noopener" href="index.php?space=front&page=front.bilan.pdf&id=<?= e($b['idbilan']) ?>">PDF</a>
            <?php else: ?>
              <span class="muted-note">—</span>
            <?php endif; ?>
          </td>
          <td><a href="index.php?space=front&page=front.bilan.show&id=<?= e($b['idbilan']) ?>">Voir</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$bilans): ?>
        <tr><td colspan="8" class="empty">Aucun bilan publié pour le moment.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
