<?php $pageTitle = 'Détail du bilan #' . (int)$bilan['idbilan']; require __DIR__ . '/../../Shared/header.php';
$isPublished = ($bilan['statut'] ?? '') === 'publie';
$origine = strtoupper((string)($bilan['origine'] ?? 'ADMIN'));
$hasPdf = $isPublished && !empty($bilan['fichier_pdf']) && PdfGenerator::resolveSafePath($bilan['fichier_pdf']) !== null;
?>
<section class="vx-page-head">
  <div>
    <p class="vx-eyebrow">APPLE · FICHE BILAN</p>
    <h1>Bilan #<?= e($bilan['idbilan']) ?></h1>
    <p>
      Test associé :
      <a href="index.php?space=back&page=admin.test.show&id=<?= e($bilan['idtest']) ?>">
        #<?= e($bilan['idtest']) ?> — <?= e($bilan['nomtest']) ?>
      </a>
    </p>
  </div>
  <a class="vx-btn-light" href="index.php?space=back&page=admin.bilans">Retour aux bilans</a>
</section>

<div class="vx-loading-banner" id="vxAiLoadingBanner" role="status" aria-live="polite">
  <span class="vx-spinner"></span>
  <span>Génération d'une proposition IA en cours…</span>
</div>

<?php if (!empty($flashSuccess)): ?><p class="vx-success"><?= e($flashSuccess) ?></p><?php endif; ?>
<?php if (!empty($flashError)): ?><p class="vx-alert"><?= e($flashError) ?></p><?php endif; ?>

<section class="vx-table-card">
  <div class="vx-table-scroll">
    <table class="vx-table">
      <tbody>
        <tr><th>Score total</th><td><strong><?= e($bilan['scoretotal']) ?> / 18</strong></td></tr>
        <tr><th>Origine</th><td><span class="vx-pill <?= $origine === 'IA' ? 'vx-pill-ink' : 'vx-pill-coral' ?>"><?= e($origine) ?></span></td></tr>
        <tr><th>Statut</th><td><span class="vx-pill <?= $isPublished ? 'vx-pill-green' : 'vx-pill-orange' ?>"><?= $isPublished ? 'Publié' : 'Brouillon' ?></span></td></tr>
        <tr><th>Date de création</th><td><?= e($bilan['date']) ?></td></tr>
        <tr><th>Date de publication</th><td><?= e($bilan['date_publication'] ?? 'Non publié') ?></td></tr>
        <tr><th>Niveau de stress</th><td><?= e($bilan['niveaustress']) ?></td></tr>
        <tr><th>État psychologique</th><td><?= e($bilan['etatpsychologique']) ?></td></tr>
        <tr><th>Interprétation</th><td><?= nl2br(e($bilan['interpretation'])) ?></td></tr>
        <tr><th>Recommandation</th><td><?= nl2br(e($bilan['recommandation'])) ?></td></tr>
        <tr>
          <th>Document PDF</th>
          <td>
            <?php if ($hasPdf): ?>
              <a class="vx-btn-primary vx-btn-sm" target="_blank" rel="noopener" href="index.php?space=back&page=admin.bilan.pdf&id=<?= e($bilan['idbilan']) ?>">Télécharger le PDF</a>
            <?php elseif ($isPublished): ?>
              <span class="vx-note">Aucun PDF généré pour le moment.</span>
            <?php else: ?>
              <span class="vx-note">Le PDF sera généré automatiquement lors de la publication.</span>
            <?php endif; ?>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</section>

<div class="vx-action-bar">
  <a class="vx-btn-light" href="index.php?space=back&page=admin.bilan.edit&id=<?= e($bilan['idbilan']) ?>">Modifier</a>
  <a class="vx-btn-light" href="index.php?space=back&page=admin.test.show&id=<?= e($bilan['idtest']) ?>">Voir le test #<?= e($bilan['idtest']) ?></a>

  <?php if (!$isPublished): ?>
    <form method="post" action="index.php?space=back&page=admin.bilan.publish" class="vx-inline-form">
      <?= Security::csrfField() ?>
      <input type="hidden" name="id" value="<?= e($bilan['idbilan']) ?>">
      <button type="submit" class="vx-btn-green">Valider, publier et générer le PDF</button>
    </form>
  <?php else: ?>
    <form method="post" action="index.php?space=back&page=admin.bilan.pdf_regen" class="vx-inline-form">
      <?= Security::csrfField() ?>
      <input type="hidden" name="id" value="<?= e($bilan['idbilan']) ?>">
      <button type="submit" class="vx-btn-primary">Régénérer le PDF</button>
    </form>
  <?php endif; ?>

  <?php if (!empty($aiConfigured)): ?>
    <form method="post" action="index.php?space=back&page=admin.bilan.generate_ai" class="vx-inline-form vx-ai-form">
      <?= Security::csrfField() ?>
      <input type="hidden" name="idtest" value="<?= e($bilan['idtest']) ?>">
      <button type="submit" class="vx-btn-coral">Demander une proposition IA (sans écraser)</button>
    </form>
  <?php endif; ?>

  <?php
    $bilanRef = NotificationService::getPatientReferralForBilan((int)$bilan['idbilan']);
  ?>
  <?php if ($bilanRef && ($bilanRef['status'] ?? '') === 'psy_envoye' && !empty($bilanRef['psy'])): ?>
    <span class="vx-pill vx-pill-green">Psy envoyé : <?= e($bilanRef['psy']['name'] ?? '') ?></span>
  <?php else: ?>
    <form method="post" action="index.php?space=back&page=admin.bilan.refer_psy" class="vx-inline-form">
      <?= Security::csrfField() ?>
      <input type="hidden" name="idbilan" value="<?= e((int)$bilan['idbilan']) ?>">
      <button type="submit" class="vx-btn-primary">Orienter vers un psy (Rendez-vous · Filtrage IA)</button>
    </form>
  <?php endif; ?>
</div>

<?php if (!empty($aiProposal)): ?>
  <div class="vx-card vx-proposal-card">
    <h3 class="vx-card-title">Dernière proposition IA reçue (<?= e($aiProposal['date_action'] ?? '') ?>)</h3>
    <p><strong>Niveau de stress :</strong> <?= e($aiProposal['niveaustress'] ?? '') ?></p>
    <p><strong>État psychologique :</strong> <?= e($aiProposal['etatpsychologique'] ?? '') ?></p>
    <p><strong>Interprétation :</strong> <?= nl2br(e($aiProposal['interpretation'] ?? '')) ?></p>
    <p><strong>Recommandation :</strong> <?= nl2br(e($aiProposal['recommandation'] ?? '')) ?></p>
    <a class="vx-btn-primary vx-btn-sm" href="index.php?space=back&page=admin.bilan.edit&id=<?= e($bilan['idbilan']) ?>">Examiner dans le formulaire d'édition</a>
  </div>
<?php endif; ?>

<?php if (!empty($history)): ?>
  <div class="vx-card">
    <h3 class="vx-card-title">Historique des actions</h3>
    <ul class="vx-history-list">
      <?php foreach ($history as $h): ?>
        <li>
          <strong><?= e($h['date_action']) ?></strong> — <code><?= e($h['action']) ?></code>
          <?php if ($h['action'] !== 'PROPOSITION_IA' && !empty($h['details'])): ?>
            : <?= e($h['details']) ?>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
