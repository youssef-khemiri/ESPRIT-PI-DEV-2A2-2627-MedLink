<?php $pageTitle = 'Mon résultat'; require __DIR__ . '/../../Shared/header.php'; ?>
<section class="module-title">
  <p class="eyebrow">RÉSULTAT DU QUESTIONNAIRE</p>
  <h1><?= e($test['nomtest']) ?></h1>
  <p>Réalisé le <?= e($test['date']) ?> — Score calculé automatiquement par le serveur.</p>
</section>

<?php if (!empty($patientSuccess)): ?><p class="module-success" role="status">✓ <?= e($patientSuccess) ?></p><?php endif; ?>
<?php if (!empty($aiSuccess)): ?><p class="module-success"><?= e($aiSuccess) ?></p><?php endif; ?>
<?php if (!empty($aiError)): ?><p class="module-alert"><?= e($aiError) ?></p><?php endif; ?>

<div class="module-panel">
  <div class="module-score-box">
    Votre score calculé automatiquement (lecture seule) : <strong><?= (int)$score ?> / 18</strong>
  </div>
  <p class="muted-note">
    Ce score résume uniquement vos réponses (de 0 à 3 sur 6 critères). Il est purement informatif et ne constitue pas un diagnostic médical.
  </p>

  <div class="answers-grid">
    <div><span>État mental</span><strong><?= (int)$test['etatmental'] ?> / 3</strong></div>
    <div><span>Idées noires</span><strong><?= (int)$test['ideenoir'] ?> / 3</strong></div>
    <div><span>Estime de soi</span><strong><?= (int)$test['estimesoi'] ?> / 3</strong></div>
    <div><span>Isolement</span><strong><?= (int)$test['isolement'] ?> / 3</strong></div>
    <div><span>Désespoir</span><strong><?= (int)$test['desepoir'] ?> / 3</strong></div>
    <div><span>Souffrance psychologique</span><strong><?= (int)$test['souffrance'] ?> / 3</strong></div>
  </div>

  <?php if (AiService::aideUrgente($test, (int)$score)): ?>
    <p class="module-alert" role="alert">
      <strong>Vous n'avez pas à traverser cela seul(e).</strong> Si vous pensez à vous faire du mal ou si vous vous sentez en danger,
      appelez le <a href="tel:190">SAMU au 190</a> ou allez aux urgences les plus proches, et parlez-en à une personne de confiance.
    </p>
  <?php endif; ?>

  <?php if ($bilan): ?>
    <hr class="panel-sep">
    <h2>Votre bilan publié</h2>
    <p><strong>Origine :</strong> <?= e($bilan['origine'] ?? 'ADMIN') ?> · <strong>Date de publication :</strong> <?= e($bilan['date_publication'] ?? $bilan['date']) ?></p>
    <p><strong>Niveau de stress :</strong> <?= e($bilan['niveaustress']) ?></p>
    <p><strong>État psychologique :</strong> <?= e($bilan['etatpsychologique']) ?></p>
    <h3>Interprétation</h3>
    <p><?= nl2br(e($bilan['interpretation'])) ?></p>
    <h3>Recommandation</h3>
    <p><?= nl2br(e($bilan['recommandation'])) ?></p>
    <?php if (!empty($bilan['fichier_pdf']) && PdfGenerator::resolveSafePath($bilan['fichier_pdf']) !== null): ?>
      <p>
        <a class="module-btn module-btn-coral" target="_blank" rel="noopener" href="index.php?space=front&page=front.bilan.pdf&id=<?= e($bilan['idbilan']) ?>">
          Télécharger le bilan en PDF
        </a>
      </p>
    <?php endif; ?>
  <?php elseif ($existingAnyBilan): ?>
    <p class="module-notice">
      Votre bilan est actuellement en cours de préparation ou de révision par l'administrateur. Il apparaîtra ici dès sa publication.
    </p>
    <?php if (($existingAnyBilan['origine'] ?? 'ADMIN') === 'ADMIN' && $aiConfigured): ?>
      <form method="post" action="index.php?space=front&page=front.test.generate_ai" class="inline-form">
        <?= Security::csrfField() ?>
        <input type="hidden" name="idtest" value="<?= e($test['idtest']) ?>">
        <button class="module-btn module-btn-coral" type="submit">Demander une proposition IA complémentaire</button>
      </form>
    <?php endif; ?>
  <?php else: ?>
    <div class="module-notice">
      Aucun bilan n'a encore été publié pour ce test. Vous pouvez attendre le bilan rédigé par l'administrateur ou demander une génération immédiate.
    </div>
    <form method="post" action="index.php?space=front&page=front.test.generate_ai" class="inline-form">
      <?= Security::csrfField() ?>
      <input type="hidden" name="idtest" value="<?= e($test['idtest']) ?>">
      <button class="module-btn module-btn-coral" type="submit"><?= $aiConfigured ? "✦ Générer mon bilan avec l'IA" : '✦ Générer mon bilan' ?></button>
    </form>
  <?php endif; ?>

  <div class="actions-inline" style="margin-top:20px;">
    <?php if ($bilan): ?>
      <a class="module-btn module-btn-coral" data-noslide="1" target="_top" href="../module_rendezvous/index.php?space=front&controller=consultation&action=form&from=sante&bilan=<?= (int)$bilan['idbilan'] ?>">Voir un psychologue</a>
    <?php endif; ?>
    <a class="module-btn" href="index.php?space=front&page=front.bilans">Consulter mes bilans</a>
    <a class="module-btn module-btn-light" href="index.php?space=front&page=front.tests">Retour à mes tests</a>
  </div>
</div>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
