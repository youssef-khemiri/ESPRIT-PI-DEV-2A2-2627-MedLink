<?php $pageTitle = 'Détail du bilan'; require __DIR__ . '/../../Shared/header.php'; ?>
<section class="module-title">
  <p class="eyebrow">SANTÉ MENTALE · BILAN PUBLIÉ</p>
  <h1>Détail de votre bilan</h1>
  <p><?= e($bilan['nomtest']) ?></p>
</section>

<div class="module-notice">
  Ce bilan est fourni à titre informatif et ne remplace pas l'avis d'un professionnel de santé.
</div>

<div class="module-table-wrap">
  <table class="module-table">
    <tbody>
      <tr><th>Score total (lecture seule)</th><td><strong><?= e($bilan['scoretotal']) ?> / 18</strong></td></tr>
      <tr><th>Niveau de stress</th><td><?= e($bilan['niveaustress']) ?></td></tr>
      <tr><th>État psychologique</th><td><?= e($bilan['etatpsychologique']) ?></td></tr>
      <tr><th>Interprétation</th><td><?= nl2br(e($bilan['interpretation'])) ?></td></tr>
      <tr><th>Recommandation</th><td><?= nl2br(e($bilan['recommandation'])) ?></td></tr>
      <tr><th>Origine</th><td><?= e($bilan['origine'] ?? 'ADMIN') ?></td></tr>
      <tr><th>Date de publication</th><td><?= e($bilan['date_publication'] ?? $bilan['date']) ?></td></tr>
      <tr>
        <th>Document PDF</th>
        <td>
          <?php if (!empty($bilan['fichier_pdf']) && PdfGenerator::resolveSafePath($bilan['fichier_pdf']) !== null): ?>
            <a class="module-btn module-btn-coral" target="_blank" rel="noopener" href="index.php?space=front&page=front.bilan.pdf&id=<?= e($bilan['idbilan']) ?>">
              Télécharger le bilan PDF
            </a>
          <?php else: ?>
            <span>PDF non disponible.</span>
          <?php endif; ?>
        </td>
      </tr>
    </tbody>
  </table>
</div>
<p><a class="module-btn module-btn-light" href="index.php?space=front&page=front.bilans">Retour à mes bilans</a></p>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
