<?php
$isEdit = isset($bilan);
$pageTitle = $isEdit ? 'Modifier le bilan #' . (int)$bilan['idbilan'] : 'Créer un bilan manuel';
require __DIR__ . '/../../Shared/header.php';
?>
<section class="vx-page-head">
  <div>
    <p class="vx-eyebrow">APPLE · <?= $isEdit ? 'ÉDITION DU BILAN' : 'NOUVEAU BILAN' ?></p>
    <h1><?= $isEdit ? 'Modifier le bilan #' . e($bilan['idbilan']) : 'Créer un bilan manuel' ?></h1>
    <p>
      <?php if ($isEdit && ($bilan['statut'] ?? '') === 'publie'): ?>
        Ce bilan est actuellement <strong>publié</strong> (origine <?= e($bilan['origine'] ?? 'ADMIN') ?>). Toute modification le repassera en <strong>brouillon</strong> jusqu'à sa nouvelle validation.
      <?php else: ?>
        Un bilan manuel reste en <strong>brouillon</strong> jusqu'à validation et publication. La recommandation est rédigée ou validée par l'administrateur.
      <?php endif; ?>
    </p>
  </div>
  <a class="vx-btn-light" href="<?= $isEdit ? ('index.php?space=back&page=admin.bilan.show&id=' . e($bilan['idbilan'])) : 'index.php?space=back&page=admin.bilans' ?>">Retour</a>
</section>

<?php if (!empty($error)): ?><p class="vx-alert"><?= e($error) ?></p><?php endif; ?>

<?php if ($isEdit && !empty($aiProposal)): ?>
  <div class="vx-card vx-proposal-card" id="aiProposalBox"
       data-stress="<?= e($aiProposal['niveaustress'] ?? '') ?>"
       data-etat="<?= e($aiProposal['etatpsychologique'] ?? '') ?>"
       data-interp="<?= e($aiProposal['interpretation'] ?? '') ?>"
       data-reco="<?= e($aiProposal['recommandation'] ?? '') ?>">
    <h3 class="vx-card-title">Proposition IA à examiner (<?= e($aiProposal['date_action'] ?? '') ?>)</h3>
    <p><strong>Niveau de stress suggéré :</strong> <?= e($aiProposal['niveaustress'] ?? '') ?></p>
    <p><strong>État psychologique suggéré :</strong> <?= e($aiProposal['etatpsychologique'] ?? '') ?></p>
    <p><strong>Interprétation suggérée :</strong> <?= nl2br(e($aiProposal['interpretation'] ?? '')) ?></p>
    <p><strong>Recommandation suggérée :</strong> <?= nl2br(e($aiProposal['recommandation'] ?? '')) ?></p>
    <button type="button" class="vx-btn-coral vx-btn-sm" id="applyAiProposalBtn">Copier cette proposition dans le formulaire (reste en brouillon)</button>
  </div>
<?php endif; ?>

<form method="post" class="vx-card">
  <?= Security::csrfField() ?>
  <label class="vx-field">Test associé
    <select name="idtest" id="test-select" required>
      <option value="">-- Sélectionner un test --</option>
      <?php foreach ($tests as $t):
        $tScore = (int)$t['etatmental'] + (int)$t['ideenoir'] + (int)$t['estimesoi'] + (int)$t['isolement'] + (int)$t['desepoir'] + (int)$t['souffrance'];
        $selectedId = (string)($_POST['idtest'] ?? ($bilan['idtest'] ?? ($selectedTest['idtest'] ?? '')));
      ?>
        <option value="<?= e($t['idtest']) ?>" data-score="<?= $tScore ?>" <?= $selectedId === (string)$t['idtest'] ? 'selected' : '' ?>>
          Test #<?= e($t['idtest']) ?> — <?= e($t['nomtest']) ?> (<?= e($t['date']) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <div class="vx-score-banner">
    <span>Score calculé automatiquement :</span>
    <strong id="score-preview">— / 18</strong>
  </div>

  <label class="vx-field">Niveau de stress
    <input name="niveaustress" id="field-niveaustress" maxlength="100" required value="<?= e($_POST['niveaustress'] ?? ($bilan['niveaustress'] ?? '')) ?>">
  </label>
  <label class="vx-field">État psychologique
    <input name="etatpsychologique" id="field-etatpsychologique" maxlength="150" required value="<?= e($_POST['etatpsychologique'] ?? ($bilan['etatpsychologique'] ?? '')) ?>">
  </label>
  <label class="vx-field">Interprétation (informative, non diagnostique)
    <textarea name="interpretation" id="field-interpretation" rows="5" required><?= e($_POST['interpretation'] ?? ($bilan['interpretation'] ?? '')) ?></textarea>
  </label>
  <label class="vx-field">Recommandation destinée au patient
    <textarea name="recommandation" id="field-recommandation" rows="5" required><?= e($_POST['recommandation'] ?? ($bilan['recommandation'] ?? '')) ?></textarea>
  </label>

  <p class="vx-note">
    Statut à l'enregistrement : <strong>Brouillon</strong>. La publication et la génération du PDF s'effectuent à l'étape suivante après validation.
  </p>

  <div class="vx-action-bar">
    <button class="vx-btn-primary" type="submit">Enregistrer en brouillon</button>
    <a class="vx-btn-light" href="<?= $isEdit ? ('index.php?space=back&page=admin.bilan.show&id=' . e($bilan['idbilan'])) : 'index.php?space=back&page=admin.bilans' ?>">Annuler</a>
  </div>
</form>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
