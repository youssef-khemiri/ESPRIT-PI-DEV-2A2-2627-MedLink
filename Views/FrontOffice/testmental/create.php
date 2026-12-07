<?php
$pageTitle = isset($test) ? 'Modifier mon test' : 'Passer un test';
require __DIR__ . '/../../Shared/header.php';
$values = $test ?? [];
$questions = [
    'etatmental' => [
        'legend' => '1. État mental',
        'prompt' => "Avez-vous parfois l'impression que votre quotidien perd de son sens ou que votre moral baisse ?",
    ],
    'ideenoir' => [
        'legend' => '2. Idées noires',
        'prompt' => 'Avez-vous parfois des pensées sombres ou des idées noires lorsque vous traversez une période difficile ?',
    ],
    'estimesoi' => [
        'legend' => '3. Estime de soi',
        'prompt' => "Avez-vous souvent l'impression de manquer de valeur ou de confiance en vous ?",
    ],
    'isolement' => [
        'legend' => '4. Isolement',
        'prompt' => "Avez-vous tendance à vous isoler et à éviter le contact avec votre entourage ?",
    ],
    'desepoir' => [
        'legend' => '5. Désespoir',
        'prompt' => "Avez-vous parfois le sentiment que rien ne pourra améliorer votre avenir ?",
    ],
    'souffrance' => [
        'legend' => '6. Souffrance psychologique',
        'prompt' => "Ressentez-vous une souffrance émotionnelle ou psychologique difficile à exprimer ?",
    ],
];
$choices = [0 => 'Jamais (0)', 1 => 'Rarement (1)', 2 => 'Souvent (2)', 3 => 'Très souvent (3)'];
?>
<section class="module-title">
  <p class="eyebrow">QUESTIONNAIRE APPLE</p>
  <h1><?= isset($test) ? 'Modifier mon test' : 'Test de bien-être psychologique' ?></h1>
  <p>Répondez aux 6 questions ci-dessous (notées de 0 à 3). Le score total sur 18 sera calculé automatiquement par le serveur en lecture seule.</p>
</section>

<div class="module-notice">
  <strong>À savoir :</strong> ce questionnaire est un outil de suivi personnel et ne constitue pas un diagnostic médical. En cas de détresse immédiate, contactez un professionnel de santé ou le 15 / 112 / 3114.
</div>

<?php if (!empty($error)): ?><p class="module-alert"><?= e($error) ?></p><?php endif; ?>

<form method="post" class="module-panel quiz-form" id="quizForm">
  <?= Security::csrfField() ?>
  <label class="module-field">Nom du test
    <input type="text" name="nomtest" maxlength="150" value="<?= e($values['nomtest'] ?? 'Test de bien-être psychologique') ?>" required>
  </label>

  <?php foreach ($questions as $key => $q): ?>
    <fieldset class="module-question">
      <legend><?= e($q['legend']) ?></legend>
      <p><?= e($q['prompt']) ?></p>
      <div class="module-choices">
        <?php foreach ($choices as $val => $label): ?>
          <label class="module-choice">
            <input type="radio" name="<?= e($key) ?>" value="<?= $val ?>"
              <?= (string)($values[$key] ?? '') === (string)$val ? 'checked' : '' ?> required>
            <span><?= e($label) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </fieldset>
  <?php endforeach; ?>

  <div class="module-score-box">
    Aperçu du score (lecture seule, calcul final côté serveur) :
    <strong id="quizScorePreview">0 / 18</strong>
  </div>

  <div class="actions-inline">
    <button class="module-btn" type="submit"><?= isset($test) ? 'Enregistrer mes réponses' : 'Envoyer' ?></button>
    <a class="module-btn module-btn-light" href="index.php?space=front&page=front.tests">Annuler</a>
  </div>
</form>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
