<?php
/* Page « Mon objectif poids » : questionnaire + bilan. Variables : $form (réponses sauvegardées ou saisies), $saved, $edit, $errors, $result, $activites, $regimes, $csrf, $aiOn. */
$v = fn(string $k, $d = '') => $form[$k] ?? $d;
$checked = fn(string $k, $val, bool $default = false) => (isset($form[$k]) ? (string)$form[$k] === (string)$val : $default) ? ' checked' : '';
$etatsChecked = is_array($form['etats'] ?? null) ? $form['etats'] : [];
?>
<section class="fo-section og-top">
  <div class="fo-container">
    <div class="fo-sechead fo-center fo-reveal">
      <span class="fo-eyebrow">Mon objectif poids</span>
      <h1 class="fo-title">Perdre, maintenir ou prendre du poids, en sécurité</h1>
      <p class="fo-lead">Répondez à quelques questions : nous calculons vos besoins en calories et en nutriments, puis l'IA rédige une analyse adaptée à votre âge, à votre sexe et à votre état de santé.</p>
    </div>
  </div>
</section>

<section id="questionnaire" class="fo-section og-form-sec">
  <div class="fo-container">
    <div id="og-feedback" aria-live="polite">
      <?php if ($errors): ?>
        <div class="og-errors" role="alert">
          <strong><i class="fas fa-circle-exclamation"></i> Quelques réponses sont à corriger :</strong>
          <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
    </div>

    <?php if (!$edit):
      $n1 = fn($x) => rtrim(rtrim(number_format((float)$x, 1, ',', ''), '0'), ',');
      $goalLbl = ['perdre' => 'Perdre du poids', 'maintenir' => 'Maintenir mon poids', 'prendre' => 'Prendre du poids'];
      $recap = [
        ['fa-venus-mars', 'Vous êtes', ($form['sexe'] ?? '') === 'M' ? 'Un homme' : 'Une femme'],
        ['fa-cake-candles', 'Âge', (int)($form['age'] ?? 0) . ' ans'],
        ['fa-bullseye', 'Objectif', ($goalLbl[$form['objectif'] ?? ''] ?? '') . (($form['cible'] ?? null) !== null && $form['cible'] !== '' ? ' · poids visé ' . $n1($form['cible']) . ' kg (rythme ' . (($form['rythme'] ?? '') === 'soutenu' ? 'soutenu' : 'doux') . ')' : '')],
        ['fa-ruler-vertical', 'Taille et poids', $n1($form['taille'] ?? 0) . ' cm · ' . $n1($form['poids'] ?? 0) . ' kg'],
        ['fa-person-running', 'Activité', $activites[(int)($form['activite'] ?? 0)] ?? ''],
        ['fa-heart-pulse', 'États de santé', $selectedConditions ? implode(', ', array_column($selectedConditions, 'type_maladie')) : 'Aucun choisi'],
        ['fa-utensils', 'Repas', (int)($form['repas'] ?? 3) . ' par jour · ' . ($regimes[$form['regime'] ?? 'omnivore'] ?? 'Omnivore')],
      ];
      if (!empty($form['allergies'])) $recap[] = ['fa-triangle-exclamation', 'Allergies', $form['allergies']];
      if (!empty($form['notes'])) $recap[] = ['fa-comment', 'Précisions', $form['notes']];
      $recap[] = ['fa-wand-magic-sparkles', 'Analyse', !empty($form['ia']) && $aiOn ? 'Avec l’IA (Google Gemini)' : 'Analyse locale'];
    ?>
    <article class="og-card og-saved" aria-labelledby="og-saved-title">
      <h3 class="og-h3" id="og-saved-title"><i class="fas fa-circle-check"></i> Vos réponses sont sauvegardées</h3>
      <dl class="og-recap">
        <?php foreach ($recap as [$ico, $label, $value]): ?>
          <div><dt><i class="fas <?= e($ico) ?>"></i> <?= e($label) ?></dt><dd><?= e((string)$value) ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <div class="og-actions">
        <a class="fo-btn fo-btn-line" href="<?= BASE_URL ?>/objectif?modifier=1#questionnaire"><i class="fas fa-pen"></i> Modifier mes réponses</a>
        <form class="og-analyse" method="post" action="<?= BASE_URL ?>/objectif/analyser">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <button type="submit" class="fo-btn fo-btn-primary og-go" id="og-go"><i class="fas fa-wand-magic-sparkles"></i> <span>Analyser mon profil</span></button>
        </form>
      </div>
      <p class="og-hint"><?php if (current_user()): ?>Elles sont enregistrées dans votre compte : vous les retrouvez sur tous vos appareils.<?php else: ?>Elles sont enregistrées sur ce navigateur.<?php endif; ?></p>
    </article>
    <?php else: ?>
    <form id="og-form" class="og-form" method="post" action="<?= BASE_URL ?>/objectif/sauvegarder" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

      <fieldset class="og-card">
        <legend><span class="og-num">1</span> Qui êtes-vous ?</legend>
        <div class="og-grid og-grid-2">
          <div class="og-field">
            <span class="og-label" id="l-sexe">Vous êtes</span>
            <div class="og-choices og-choices-2" role="radiogroup" aria-labelledby="l-sexe">
              <label class="og-choice"><input type="radio" name="sexe" value="F" required<?= $checked('sexe', 'F') ?>><span class="og-choice-body"><i class="fas fa-venus"></i><strong>Une femme</strong></span></label>
              <label class="og-choice"><input type="radio" name="sexe" value="M" required<?= $checked('sexe', 'M') ?>><span class="og-choice-body"><i class="fas fa-mars"></i><strong>Un homme</strong></span></label>
            </div>
          </div>
          <div class="og-field">
            <label class="og-label" for="age">Âge (ans)</label>
            <input class="og-input" type="number" id="age" name="age" min="3" max="110" step="1" inputmode="numeric" required value="<?= e((string)$v('age', ($identity['age'] ?? 0) >= 3 ? $identity['age'] : '')) ?>" placeholder="Ex. 34">
            <p class="og-hint" id="og-agecat" aria-live="polite">Enfant (3-11), adolescent (12-17), adulte (18-64) ou senior (65 et +).</p>
          </div>
        </div>
      </fieldset>

      <fieldset class="og-card">
        <legend><span class="og-num">2</span> Votre objectif</legend>
        <div class="og-choices og-choices-3" role="radiogroup" aria-label="Objectif">
          <label class="og-choice"><input type="radio" name="objectif" value="perdre" required<?= $checked('objectif', 'perdre') ?>><span class="og-choice-body"><i class="fas fa-arrow-trend-down"></i><strong>Perdre du poids</strong><small>Déficit doux et progressif</small></span></label>
          <label class="og-choice"><input type="radio" name="objectif" value="maintenir" required<?= $checked('objectif', 'maintenir') ?>><span class="og-choice-body"><i class="fas fa-scale-balanced"></i><strong>Maintenir</strong><small>Garder un poids stable</small></span></label>
          <label class="og-choice"><input type="radio" name="objectif" value="prendre" required<?= $checked('objectif', 'prendre') ?>><span class="og-choice-body"><i class="fas fa-arrow-trend-up"></i><strong>Prendre du poids</strong><small>Surplus modéré et sain</small></span></label>
        </div>
        <div class="og-grid og-grid-2 og-goal-extra" id="og-goal-extra">
          <div class="og-field">
            <label class="og-label" for="cible">Poids visé (kg) <em>facultatif</em></label>
            <input class="og-input" type="number" id="cible" name="cible" min="10" max="300" step="0.1" inputmode="decimal" value="<?= e((string)$v('cible')) ?>" placeholder="Ex. 68">
          </div>
          <div class="og-field">
            <span class="og-label" id="l-rythme">Rythme souhaité</span>
            <div class="og-choices og-choices-2" role="radiogroup" aria-labelledby="l-rythme">
              <label class="og-choice og-choice-sm"><input type="radio" name="rythme" value="doux"<?= $checked('rythme', 'doux', true) ?>><span class="og-choice-body"><strong>Doux</strong><small>≈ 0,25 kg / semaine</small></span></label>
              <label class="og-choice og-choice-sm"><input type="radio" name="rythme" value="soutenu"<?= $checked('rythme', 'soutenu') ?>><span class="og-choice-body"><strong>Soutenu</strong><small>≈ 0,5 kg / semaine</small></span></label>
            </div>
          </div>
        </div>
      </fieldset>

      <fieldset class="og-card">
        <legend><span class="og-num">3</span> Vos mesures</legend>
        <div class="og-grid og-grid-2">
          <div class="og-field">
            <label class="og-label" for="taille">Taille (cm)</label>
            <input class="og-input" type="number" id="taille" name="taille" min="80" max="230" step="1" inputmode="numeric" required value="<?= e((string)($v('taille') ?: '')) ?>" placeholder="Ex. 165">
          </div>
          <div class="og-field">
            <label class="og-label" for="poids">Poids actuel (kg)</label>
            <input class="og-input" type="number" id="poids" name="poids" min="10" max="300" step="0.1" inputmode="decimal" required value="<?= e((string)($v('poids') ?: '')) ?>" placeholder="Ex. 72">
          </div>
        </div>
      </fieldset>

      <fieldset class="og-card">
        <legend><span class="og-num">4</span> Votre activité physique</legend>
        <div class="og-choices og-choices-list" role="radiogroup" aria-label="Activité physique">
          <?php foreach ($activites as $key => $label): ?>
            <label class="og-choice og-choice-row"><input type="radio" name="activite" value="<?= (int)$key ?>" required<?= $checked('activite', $key) ?>><span class="og-choice-body"><i class="fas <?= ['', 'fa-couch', 'fa-person-walking', 'fa-bicycle', 'fa-person-running', 'fa-dumbbell'][$key] ?>"></i><strong><?= e($label) ?></strong></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>

      <fieldset class="og-card">
        <legend><span class="og-num">5</span> Votre santé</legend>
        <div class="og-field">
          <span class="og-label" id="l-etats">Vos états de santé</span>
          <?php if ($selectedConditions): ?>
            <ul class="og-states" aria-labelledby="l-etats">
              <?php foreach ($selectedConditions as $c): ?><li><i class="fas fa-check"></i> <?= e($c['type_maladie']) ?></li><?php endforeach; ?>
            </ul>
            <p class="og-hint"><i class="fas fa-link"></i> Ce sont les états choisis dans « Mon état de santé » : ils sont pris en compte ici et partout dans le module. <a class="og-link" href="<?= BASE_URL ?>/#etat-sante">Les modifier</a></p>
          <?php else: ?>
            <p class="og-hint"><i class="fas fa-circle-info"></i> Aucun état de santé choisi pour le moment. <a class="og-link" href="<?= BASE_URL ?>/#etat-sante">Choisir mon état de santé</a> pour que l'analyse en tienne compte (facultatif).</p>
          <?php endif; ?>
        </div>
        <label class="og-check" id="og-pregnant" hidden><input type="checkbox" name="grossesse" value="1"<?= !empty($form['grossesse']) ? ' checked' : '' ?>><span>Je suis enceinte ou j'allaite</span></label>
        <div class="og-grid og-grid-2">
          <div class="og-field">
            <label class="og-label" for="allergies">Allergies ou intolérances <em>facultatif</em></label>
            <input class="og-input" type="text" id="allergies" name="allergies" maxlength="200" value="<?= e((string)$v('allergies')) ?>" placeholder="Ex. arachides, lactose">
          </div>
          <div class="og-field">
            <label class="og-label" for="notes">Précisions <em>facultatif</em></label>
            <input class="og-input" type="text" id="notes" name="notes" maxlength="200" value="<?= e((string)$v('notes')) ?>" placeholder="Ex. je mange peu le matin, je cuisine peu">
          </div>
        </div>
      </fieldset>

      <fieldset class="og-card">
        <legend><span class="og-num">6</span> Vos repas</legend>
        <div class="og-grid og-grid-2">
          <div class="og-field">
            <span class="og-label" id="l-repas">Repas par jour</span>
            <div class="og-choices og-choices-3" role="radiogroup" aria-labelledby="l-repas">
              <?php foreach ([3 => '3 repas', 4 => '3 repas + 1 collation', 5 => '3 repas + 2 collations'] as $n => $lbl): ?>
                <label class="og-choice og-choice-sm"><input type="radio" name="repas" value="<?= $n ?>"<?= $checked('repas', $n, $n === 3) ?>><span class="og-choice-body"><strong><?= e($lbl) ?></strong></span></label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="og-field">
            <span class="og-label" id="l-regime">Régime alimentaire</span>
            <div class="og-choices og-choices-3" role="radiogroup" aria-labelledby="l-regime">
              <?php foreach ($regimes as $key => $lbl): ?>
                <label class="og-choice og-choice-sm"><input type="radio" name="regime" value="<?= e($key) ?>"<?= $checked('regime', $key, $key === 'omnivore') ?>><span class="og-choice-body"><strong><?= e($lbl) ?></strong></span></label>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </fieldset>

      <div class="og-submit">
        <label class="og-check">
          <input type="checkbox" name="ia" value="1"<?= (isset($form['ia']) ? !empty($form['ia']) : $aiOn) ? ' checked' : '' ?><?= $aiOn ? '' : ' disabled' ?>>
          <span><?php if ($aiOn): ?>Utiliser l'IA (Google Gemini) pour l'analyse personnalisée. Vos réponses, <strong>sans nom ni identité</strong>, lui sont envoyées ; décochez pour une analyse locale.<?php else: ?>L'IA n'est pas configurée : une analyse locale sera utilisée.<?php endif; ?></span>
        </label>
        <div class="og-actions">
          <?php if ($saved): ?><a class="fo-btn fo-btn-line" href="<?= BASE_URL ?>/objectif#questionnaire"><i class="fas fa-xmark"></i> Annuler</a><?php endif; ?>
          <button type="submit" class="fo-btn fo-btn-primary og-go" id="og-save"><i class="fas fa-floppy-disk"></i> <span>Sauvegarder mes réponses</span></button>
        </div>
        <p class="og-hint">Vous pourrez relire et modifier vos réponses avant de lancer l'analyse.</p>
      </div>
    </form>
    <?php endif; ?>
  </div>
</section>

<div id="resultat" tabindex="-1">
  <?php if ($result) require __DIR__ . '/result.php'; ?>
  <div class="fo-container" style="text-align:center;margin:28px auto 0;">
    <a class="fo-btn fo-btn-primary" href="<?= e(dirname(BASE_URL) . '/module_rendezvous/index.php?space=front&controller=consultation&action=form&from=nutrition' . ($result ? '&bilan=' . (int)$result['id'] : '')) ?>">
      <i class="fas fa-user-doctor"></i> Consultez un nutritionniste
    </a>
    <?php if ($nutriRdv): ?>
      <p style="margin-top:10px;"><i class="fas fa-circle-check"></i> Rendez-vous pris avec <?= e($nutriRdv['prenom'] . ' ' . $nutriRdv['nom']) ?> le <?= e(date('d/m/Y', strtotime($nutriRdv['date_rdv']))) ?> à <?= e(substr($nutriRdv['heure_rdv'], 0, 5)) ?>.</p>
    <?php endif; ?>
  </div>
  <?php if (count($history) > 0): ?>
    <section class="fo-section og-history">
      <div class="fo-container">
        <article class="og-card">
          <h3 class="og-h3"><i class="fas fa-clock-rotate-left"></i> Mes bilans précédents</h3>
          <ul class="og-hist">
            <?php foreach ($history as $h): $isCur = $result && (int)$h['id_bilan'] === $result['id']; ?>
              <li<?= $isCur ? ' class="is-current"' : '' ?>>
                <a href="<?= BASE_URL ?>/objectif?bilan=<?= (int)$h['id_bilan'] ?>#resultat"<?= $isCur ? ' aria-current="true"' : '' ?>>
                  <span><b><?= e(date('d/m/Y', strtotime($h['date_bilan']))) ?></b> <small><?= e(date('H:i', strtotime($h['date_bilan']))) ?></small></span>
                  <span><?= e(['perdre' => 'Perdre du poids', 'maintenir' => 'Maintenir', 'prendre' => 'Prendre du poids'][$h['objectif']]) ?></span>
                  <span><?= number_format((float)$h['poids_kg'], 1, ',', '') ?> kg</span>
                  <span><?= (int)$h['calories_cibles'] ?> kcal</span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </article>
      </div>
    </section>
  <?php endif; ?>
</div>
