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
<?php
  $referral = NotificationService::getPatientReferralForBilan((int)($bilan['idbilan'] ?? 0));
?>
<section class="module-panel" style="margin-top:20px;">
  <h2 style="margin:0 0 8px;font-size:18px;">Orientation vers un spécialiste (Module Rendez-vous)</h2>
  <?php if (!$referral): ?>
    <p style="margin:0 0 12px;color:var(--ml-text-muted);font-size:14px;">Souhaitez-vous être orienté vers un spécialiste adapté à votre bilan ?</p>
    <form method="post" action="index.php?space=front&page=front.bilan.consult_specialist">
      <?= Security::csrfField() ?>
      <input type="hidden" name="idbilan" value="<?= e((int)$bilan['idbilan']) ?>">
      <button type="submit" class="module-btn module-btn-coral">Consulter un spécialiste</button>
    </form>
  <?php elseif (($referral['status'] ?? '') === 'en_attente_rdv'): ?>
    <div class="module-notice" style="margin:0;">
      <strong>Demande transmise :</strong> votre demande a été envoyée au Back Office Rendez-vous. Un spécialiste adapté est en cours de sélection par filtrage IA.
    </div>
  <?php elseif (!empty($referral['psy']) && is_array($referral['psy'])): $psy = $referral['psy']; ?>
    <div style="background:var(--ml-sage-soft);border:1px solid var(--ml-border);border-radius:14px;padding:16px;">
      <strong style="display:block;font-size:16px;color:var(--ml-forest);margin-bottom:4px;"><?= e($psy['name'] ?? '') ?></strong>
      <p style="margin:0 0 6px;font-size:13.5px;color:var(--ml-text);"><?= e($psy['specialty'] ?? '') ?></p>
      <p style="margin:0 0 6px;font-size:13px;color:var(--ml-text-muted);">
        📞 <?= e($psy['phone'] ?? '') ?> · ✉️ <?= e($psy['email'] ?? '') ?>
      </p>
      <p style="margin:0 0 12px;font-size:12.5px;color:var(--ml-forest);font-weight:600;"><?= e($psy['ai_reason'] ?? '') ?></p>
      <a href="index.php?space=front&page=front.module.rdv" class="module-btn">Prendre un rendez-vous</a>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
