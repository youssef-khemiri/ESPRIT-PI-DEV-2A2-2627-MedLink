<?php
/* Bilan : besoins calculés (NutritionPlan) + analyse (GoalAdvisor). Variables : $result, $csrf. */
$plan = $result['plan'];
$an = $result['analysis'];
$n = fn($x, int $d = 0) => number_format((float)$x, $d, ',', "\u{202F}");
$modeLabel = ['perte' => 'Perte de poids', 'prise' => 'Prise de poids', 'maintien' => 'Maintien du poids', 'croissance' => 'Croissance'][$plan['mode']];
$modeIcon = ['perte' => 'fa-arrow-trend-down', 'prise' => 'fa-arrow-trend-up', 'maintien' => 'fa-scale-balanced', 'croissance' => 'fa-seedling'][$plan['mode']];
$adj = $plan['ajustement'];
$adjText = $adj < 0 ? '−' . abs($adj) . ' kcal/j' : ($adj > 0 ? '+' . $adj . ' kcal/j' : 'Aucun ajustement');
$m = $plan['macros'];
$p1 = $m[0]['pct']; $p2 = $p1 + $m[1]['pct'];
$gauge = !$plan['jeune'] ? max(2, min(98, ($plan['imc'] - 15) / 25 * 100)) : null;
?>
<section class="fo-section og-result">
  <div class="fo-container">
    <div class="fo-sechead fo-center">
      <span class="fo-eyebrow">Votre bilan</span>
      <h2 class="fo-title">Vos besoins et votre plan</h2>
      <div class="og-identity">
        <i class="fas fa-user-circle"></i>
        <div>
          <strong><?= e($identity['complet'] !== '' ? $identity['complet'] : 'Bilan personnel') ?></strong>
          <small><?= $identity['email'] ? e($identity['email']) : '' ?><?= $identity['email'] && $identity['telephone'] ? ' · ' : '' ?><?= $identity['telephone'] ? e($identity['telephone']) : '' ?><?= ($identity['email'] || $identity['telephone']) ? ' · ' : '' ?>Bilan n° <?= (int)$result['id'] ?> du <?= e(date('d/m/Y à H:i', $result['at'])) ?></small>
        </div>
      </div>
      <p class="fo-lead"><?= e($plan['categorie_label']) ?> · <?= (int)$result['resume']['age'] ?> ans · <?= $n($result['resume']['taille']) ?> cm · <?= $n($result['resume']['poids'], 1) ?> kg<?php if ($result['etats']): ?> · <?= e(implode(', ', $result['etats'])) ?><?php endif; ?></p>
      <div class="og-actions">
        <a class="fo-btn fo-btn-line" href="<?= BASE_URL ?>/objectif?modifier=1#questionnaire"><i class="fas fa-pen"></i> Modifier mes réponses</a>
        <button type="button" class="fo-btn fo-btn-line og-print" hidden><i class="fas fa-print"></i> Imprimer</button>
        <form method="post" action="<?= BASE_URL ?>/objectif/effacer" class="og-inline">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="id_bilan" value="<?= (int)$result['id'] ?>">
          <button type="submit" class="fo-btn fo-btn-line"><i class="fas fa-trash-can"></i> Supprimer ce bilan</button>
        </form>
      </div>
    </div>

    <?php if ($plan['alertes']): ?>
      <div class="og-alerts">
        <?php foreach ($plan['alertes'] as [$tone, $text]): ?>
          <p class="og-alert og-alert-<?= $tone === 'warn' ? 'warn' : 'info' ?>"><i class="fas <?= $tone === 'warn' ? 'fa-triangle-exclamation' : 'fa-circle-info' ?>"></i><span><?= e($text) ?></span></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Chiffres clés -->
    <div class="og-stats">
      <article class="og-stat og-stat-main">
        <span class="og-stat-icon"><i class="fas <?= $modeIcon ?>"></i></span>
        <p class="og-stat-label"><?= e($modeLabel) ?> · objectif calorique</p>
        <p class="og-stat-value"><?= $n($plan['kcal']) ?> <small>kcal/jour</small></p>
        <p class="og-stat-sub"><?= e($adjText) ?><?php if ($plan['rythme_kg'] > 0): ?> · ≈ <?= $plan['mode'] === 'perte' ? '−' : '+' ?><?= $n($plan['rythme_kg'], 2) ?> kg / semaine<?php endif; ?></p>
      </article>
      <article class="og-stat">
        <span class="og-stat-icon"><i class="fas fa-fire"></i></span>
        <p class="og-stat-label">Métabolisme de base</p>
        <p class="og-stat-value"><?= $n($plan['bmr']) ?> <small>kcal</small></p>
        <p class="og-stat-sub">Énergie au repos</p>
      </article>
      <article class="og-stat">
        <span class="og-stat-icon"><i class="fas fa-person-running"></i></span>
        <p class="og-stat-label">Dépense quotidienne</p>
        <p class="og-stat-value"><?= $n($plan['tdee']) ?> <small>kcal</small></p>
        <p class="og-stat-sub">Avec votre activité (×<?= $n($plan['pal'], 2) ?>)</p>
      </article>
      <article class="og-stat">
        <span class="og-stat-icon"><i class="fas fa-weight-scale"></i></span>
        <p class="og-stat-label">IMC</p>
        <p class="og-stat-value"><?= $n($plan['imc'], 1) ?></p>
        <p class="og-stat-sub og-tone-<?= e($plan['imc_tone']) ?>"><?= e($plan['imc_label']) ?></p>
      </article>
    </div>

    <?php if ($gauge !== null): ?>
      <div class="og-card og-imc">
        <div class="og-gauge" role="img" aria-label="IMC de <?= $n($plan['imc'], 1) ?> sur une échelle de 15 à 40">
          <span class="og-gauge-mark" style="left:<?= round($gauge, 1) ?>%"><b><?= $n($plan['imc'], 1) ?></b></span>
        </div>
        <div class="og-gauge-scale"><span>15</span><span>18,5</span><span>25</span><span>30</span><span>40</span></div>
        <?php if ($plan['poids_min']): ?>
          <p class="og-hint">Pour votre taille, la zone de poids santé se situe entre <strong><?= $n($plan['poids_min'], 1) ?> et <?= $n($plan['poids_max'], 1) ?> kg</strong>.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($plan['cible']): $c = $plan['cible']; ?>
      <div class="og-card og-target">
        <i class="fas fa-flag-checkered"></i>
        <div>
          <strong>Poids visé : <?= $n($c['cible'], 1) ?> kg</strong> (<?= $plan['mode'] === 'perte' ? '−' : '+' ?><?= $n($c['ecart'], 1) ?> kg)
          <p><?php if ($c['long']): ?>Au rythme proposé, cela représente plus de 2 ans : avancez par étapes de 5 à 10 % de votre poids et refaites le point avec un professionnel.<?php else: ?>Au rythme proposé : environ <strong><?= (int)$c['semaines'] ?> semaines</strong> (vers le <?= date('d/m/Y', strtotime('+' . (int)$c['semaines'] . ' weeks')) ?>). Le poids varie : voyez l'évolution sur plusieurs semaines.<?php endif; ?></p>
        </div>
      </div>
    <?php endif; ?>

    <!-- Macros + répartition des repas -->
    <div class="og-two">
      <article class="og-card">
        <h3 class="og-h3"><i class="fas fa-chart-pie"></i> Vos macronutriments</h3>
        <div class="og-macros">
          <div class="og-donut" style="--p1:<?= $p1 ?>%;--p2:<?= $p2 ?>%" role="img" aria-label="Protéines <?= $m[0]['pct'] ?> %, glucides <?= $m[1]['pct'] ?> %, lipides <?= $m[2]['pct'] ?> %">
            <span><b><?= $n($plan['kcal']) ?></b><small>kcal</small></span>
          </div>
          <ul class="og-legend">
            <?php foreach ($m as $row): ?>
              <li><i class="og-dot og-dot-<?= e($row['cle']) ?>"></i><span><?= e($row['nom']) ?></span><b><?= (int)$row['g'] ?> g</b><small><?= (int)$row['pct'] ?> %</small></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </article>
      <article class="og-card">
        <h3 class="og-h3"><i class="fas fa-utensils"></i> Répartition sur la journée</h3>
        <ul class="og-meals">
          <?php foreach ($plan['repas'] as $r): ?>
            <li>
              <div class="og-meal-top"><span><?= e($r['nom']) ?></span><b>≈ <?= (int)$r['kcal'] ?> kcal</b></div>
              <div class="og-bar"><i style="width:<?= (int)$r['pct'] ?>%"></i></div>
            </li>
          <?php endforeach; ?>
        </ul>
      </article>
    </div>

    <!-- Repères nutritionnels -->
    <article class="og-card">
      <h3 class="og-h3"><i class="fas fa-table-list"></i> Vos repères nutritionnels (par jour)</h3>
      <div class="og-facts">
        <?php
        $facts = [
            ['fa-wheat-awn', 'Fibres', '≥ ' . (int)$plan['fibres_g'] . ' g', 'Légumes, fruits, légumineuses, céréales complètes'],
            ['fa-glass-water', 'Eau', '≈ ' . $n($plan['eau_l'], 1) . ' L', 'Eau, tisanes, soupes (repère indicatif)'],
            ['fa-bacon', 'Graisses saturées', '≤ ' . (int)$plan['ag_satures_g'] . ' g', 'Moins de ' . (int)$plan['ag_satures_pct'] . ' % des calories'],
            ['fa-cube', 'Sucres ajoutés', '≤ ' . (int)$plan['sucres_ajoutes_g'] . ' g', 'Moins de 10 % des calories'],
            ['fa-pepper-hot', 'Sel', '≤ ' . $n($plan['sel_g'], 1) . ' g', 'Soit ≈ ' . $n($plan['sodium_mg']) . ' mg de sodium'],
            ['fa-droplet', 'Fer', (int)$plan['fer_mg'] . ' mg', 'Viandes, poissons, lentilles, épinards'],
            ['fa-bone', 'Calcium', $n($plan['calcium_mg']) . ' mg', 'Produits laitiers, boissons végétales enrichies, légumes verts'],
            ['fa-sun', 'Vitamine D', (int)$plan['vitd_ug'] . ' µg', 'Poissons gras, œufs, exposition au soleil'],
        ];
        foreach ($facts as [$ic, $lab, $val, $note]): ?>
          <div class="og-fact"><i class="fas <?= $ic ?>"></i><div><span><?= e($lab) ?></span><small><?= e($note) ?></small></div><b><?= e($val) ?></b></div>
        <?php endforeach; ?>
      </div>
    </article>

    <!-- Analyse personnalisée -->
    <article class="og-card og-ai">
      <div class="og-ai-head">
        <h3 class="og-h3"><i class="fas fa-wand-magic-sparkles"></i> Analyse personnalisée</h3>
        <span class="og-badge <?= $an['source'] === 'ia' ? 'og-badge-ai' : '' ?>"><?= $an['source'] === 'ia' ? 'Rédigée par l\'IA (Gemini)' : 'Analyse locale' ?></span>
      </div>
      <?php if ($an['source'] !== 'ia'): ?>
        <p class="og-hint"><i class="fas fa-circle-info"></i> L'analyse par l'IA n'a pas été utilisée (désactivée, indisponible ou réponse incomplète) : voici une analyse générale basée sur vos besoins.</p>
      <?php endif; ?>
      <p class="og-summary"><?= e($an['resume']) ?></p>

      <?php if ($an['points_cles']): ?>
        <ul class="og-keys"><?php foreach ($an['points_cles'] as $k): ?><li><i class="fas fa-circle-check"></i><span><?= e($k) ?></span></li><?php endforeach; ?></ul>
      <?php endif; ?>

      <div class="og-two og-foods">
        <div>
          <h4 class="og-h4 og-good"><i class="fas fa-circle-plus"></i> À privilégier</h4>
          <ul class="fo-chips og-chips"><?php foreach ($an['a_privilegier'] as $k): ?><li class="og-chip-good"><?= e($k) ?></li><?php endforeach; ?></ul>
        </div>
        <div>
          <h4 class="og-h4 og-bad"><i class="fas fa-circle-minus"></i> À limiter</h4>
          <ul class="fo-chips og-chips"><?php foreach ($an['a_limiter'] as $k): ?><li class="og-chip-bad"><?= e($k) ?></li><?php endforeach; ?></ul>
        </div>
      </div>

      <h4 class="og-h4"><i class="fas fa-calendar-day"></i> Exemple de journée</h4>
      <ol class="og-day">
        <?php foreach ($plan['repas'] as $i => $r): ?>
          <li><div><b><?= e($r['nom']) ?></b><small>≈ <?= (int)$r['kcal'] ?> kcal</small></div><p><?= e($an['journee_type'][$i] ?? '') ?></p></li>
        <?php endforeach; ?>
      </ol>

      <?php if ($an['habitudes']): ?>
        <h4 class="og-h4"><i class="fas fa-heart-pulse"></i> Habitudes qui aident</h4>
        <ul class="og-list"><?php foreach ($an['habitudes'] as $k): ?><li><?= e($k) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>

      <?php if ($an['precautions']): ?>
        <div class="og-warn-box">
          <h4 class="og-h4"><i class="fas fa-user-doctor"></i> Précautions</h4>
          <ul class="og-list"><?php foreach ($an['precautions'] as $k): ?><li><?= e($k) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
    </article>

    <form class="og-redo" method="post" action="<?= BASE_URL ?>/objectif/refaire">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <button type="submit" class="fo-btn fo-btn-primary"><i class="fas fa-rotate-right"></i> Refaire le test</button>
      <small>Repartez d'un questionnaire vide. Vos bilans précédents restent dans l'historique.</small>
    </form>

    <p class="og-disclaimer"><i class="fas fa-triangle-exclamation"></i> Ces résultats sont des <strong>estimations générales</strong> (formules de Mifflin-St Jeor et de l'OMS) : ils ne remplacent pas l'avis d'un médecin ou d'un diététicien, surtout en cas de maladie, de traitement, de grossesse, ou pour un enfant ou un adolescent. En cas de doute ou de symptômes, consultez un professionnel de santé.</p>
  </div>
</section>
