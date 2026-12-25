<?php
$pageTitle = 'Génération IA – APPLE Santé mentale';
require __DIR__ . '/../../Shared/header.php';
$proposalsByBilan = $proposalsByBilan ?? [];
?>
<section class="vx-page-head">
  <div>
    <p class="vx-eyebrow">APPLE · INTELLIGENCE ARTIFICIELLE</p>
    <h1>Génération de bilans par IA</h1>
    <p>Générez un bilan informatif (et non diagnostique) depuis les réponses enregistrées. Un bilan IA est publié automatiquement après contrôle s'il n'existe aucun bilan préalable ; sinon une proposition à examiner est créée sans écraser le bilan existant.</p>
  </div>
  <a class="vx-btn-light" href="index.php?space=back&page=admin.bilans">Retour aux bilans</a>
</section>

<div class="vx-loading-banner" id="vxAiLoadingBanner" role="status" aria-live="polite">
  <span class="vx-spinner"></span>
  <span>Génération du bilan par l'intelligence artificielle en cours… Veuillez patienter.</span>
</div>

<?php if (empty($aiConfigured)): ?>
  <p class="vx-alert">La clé serveur <code>APPLE_AI_API_KEY</code> n'est pas configurée. Renseignez-la dans <code>.env</code> ou dans les variables d'environnement Apache pour activer la génération IA.</p>
<?php endif; ?>
<?php if (!empty($flashSuccess)): ?><p class="vx-success"><?= e($flashSuccess) ?></p><?php endif; ?>
<?php if (!empty($flashError)): ?><p class="vx-alert"><?= e($flashError) ?></p><?php endif; ?>

<?php if (!empty($highlightedBilan)):
  $hb = $highlightedBilan;
  $hasPdf = ($hb['statut'] ?? '') === 'publie' && !empty($hb['fichier_pdf']) && PdfGenerator::resolveSafePath($hb['fichier_pdf']) !== null;
?>
  <div class="vx-card vx-proposal-card">
    <div class="vx-stats-head">
      <div>
        <span class="vx-pill vx-pill-ink">Origine : <?= e($hb['origine'] ?? 'IA') ?></span>
        <span class="vx-pill <?= ($hb['statut'] ?? '') === 'publie' ? 'vx-pill-green' : 'vx-pill-orange' ?>"><?= e($hb['statut']) ?></span>
        <h2 class="vx-card-title" style="margin-top:8px;">
          <?= !empty($highlightedProposal) ? 'Proposition IA générée pour examen' : 'Résultat généré — Bilan #' . e($hb['idbilan']) ?>
        </h2>
      </div>
      <div class="vx-actions-group">
        <a class="vx-btn-light vx-btn-sm" href="index.php?space=back&page=admin.bilan.show&id=<?= e($hb['idbilan']) ?>">Consulter la fiche</a>
        <a class="vx-btn-light vx-btn-sm" href="index.php?space=back&page=admin.bilan.edit&id=<?= e($hb['idbilan']) ?>">Modifier</a>
        <?php if ($hasPdf): ?>
          <a class="vx-btn-primary vx-btn-sm" target="_blank" rel="noopener" href="index.php?space=back&page=admin.bilan.pdf&id=<?= e($hb['idbilan']) ?>">Télécharger PDF</a>
        <?php endif; ?>
      </div>
    </div>

    <?php $showData = !empty($highlightedProposal) ? $highlightedProposal : $hb; ?>
    <p><strong>Niveau de stress :</strong> <?= e($showData['niveaustress'] ?? '') ?></p>
    <p><strong>État psychologique :</strong> <?= e($showData['etatpsychologique'] ?? '') ?></p>
    <p><strong>Interprétation :</strong> <?= nl2br(e($showData['interpretation'] ?? '')) ?></p>
    <p><strong>Recommandation :</strong> <?= nl2br(e($showData['recommandation'] ?? '')) ?></p>
  </div>
<?php endif; ?>

<section class="vx-table-card">
  <div class="vx-toolbar">
    <div>
      <h3 class="vx-card-title">Tests disponibles pour la génération IA</h3>
      <p class="vx-card-sub">Le score sur 18 est calculé automatiquement par le serveur.</p>
    </div>
  </div>
  <div class="vx-table-scroll">
    <table class="vx-table">
      <thead>
        <tr>
          <th>Test</th>
          <th>Date</th>
          <th>Score calculé</th>
          <th>Bilan existant</th>
          <th>Origine</th>
          <th>Action IA</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tests as $t):
          $tid = (int)$t['idtest'];
          $score = (int)$t['etatmental'] + (int)$t['ideenoir'] + (int)$t['estimesoi'] + (int)$t['isolement'] + (int)$t['desepoir'] + (int)$t['souffrance'];
          $bilan = $bilansByTest[$tid] ?? null;
          $hasProp = $bilan && !empty($proposalsByBilan[(int)$bilan['idbilan']]);
        ?>
          <tr>
            <td>
              <a class="vx-row-title" href="index.php?space=back&page=admin.test.show&id=<?= e($tid) ?>">
                #<?= e($tid) ?> — <?= e($t['nomtest']) ?>
              </a>
              <span class="vx-row-sub"><?= !empty($t['iduser']) ? ('Patient #' . e($t['iduser'])) : 'Session autonome' ?></span>
            </td>
            <td><?= e($t['date']) ?></td>
            <td><strong><?= $score ?> / 18</strong></td>
            <td>
              <?php if ($bilan): ?>
                <span class="vx-pill <?= ($bilan['statut'] ?? '') === 'publie' ? 'vx-pill-green' : 'vx-pill-orange' ?>">
                  Bilan #<?= e($bilan['idbilan']) ?> (<?= e($bilan['statut']) ?>)
                </span>
                <?php if ($hasProp): ?>
                  <span class="vx-pill vx-pill-coral">Proposition IA prête</span>
                <?php endif; ?>
              <?php else: ?>
                <span class="vx-pill vx-pill-coral">Aucun bilan</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($bilan): ?>
                <span class="vx-pill <?= ($bilan['origine'] ?? 'ADMIN') === 'IA' ? 'vx-pill-ink' : 'vx-pill-orange' ?>">
                  <?= e($bilan['origine'] ?? 'ADMIN') ?>
                </span>
              <?php else: ?>
                <span class="vx-note">—</span>
              <?php endif; ?>
            </td>
            <td class="vx-actions-cell">
              <?php if (!empty($aiConfigured)): ?>
                <form method="post" action="index.php?space=back&page=admin.bilan.generate_ai" class="vx-inline-form vx-ai-form">
                  <?= Security::csrfField() ?>
                  <input type="hidden" name="idtest" value="<?= e($tid) ?>">
                  <input type="hidden" name="return_to" value="ai">
                  <button type="submit" class="vx-btn-primary vx-btn-sm">
                    <?= $bilan ? 'Générer une proposition IA' : "Générer un bilan avec l'IA" ?>
                  </button>
                </form>
              <?php else: ?>
                <span class="vx-note">Clé IA requise</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$tests): ?>
          <tr><td colspan="6" class="vx-empty">Aucun test disponible.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
