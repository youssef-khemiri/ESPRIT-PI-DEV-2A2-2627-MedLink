<?php
// Points (x, y) d'une série de valeurs dans un cadre de $w × $h.
$points = function (array $vals, float $w, float $h, float $pad = 6): array {
    $n = count($vals); $max = max(1, max($vals)); $pts = [];
    foreach ($vals as $i => $v) $pts[] = [round($n > 1 ? $i * $w / ($n - 1) : $w / 2, 1), round($h - $pad - ($v / $max) * ($h - 2 * $pad), 1)];
    return $pts;
};
// Courbe lissée (segments de Bézier) passant par les points.
$smooth = function (array $p): string {
    $d = 'M' . $p[0][0] . ',' . $p[0][1];
    for ($i = 1; $i < count($p); $i++) {
        $mx = round(($p[$i - 1][0] + $p[$i][0]) / 2, 1);
        $d .= ' C' . $mx . ',' . $p[$i - 1][1] . ' ' . $mx . ',' . $p[$i][1] . ' ' . $p[$i][0] . ',' . $p[$i][1];
    }
    return $d;
};

$bilansByState = [];
foreach ($byCondition as $b) $bilansByState[$b['id']] = $b['count'];
$chartRows = [];
foreach ($rows as $r) $chartRows[] = ['name' => $r['name'], 'a' => (int)$r['count'], 'b' => (int)($bilansByState[$r['id']] ?? 0)];
$maxTotal = max(1, ...array_map(fn($r) => $r['a'] + $r['b'], $chartRows ?: [['a' => 1, 'b' => 0]]));
$maxBilanDay = max(1, ...$bilansPerDay);
$coveragePct = $totalConditions ? (int)round($covered / $totalConditions * 100) : 0;
$pending = count($withoutAdvice) + count($withoutPhoto);
?>
<div class="dash">

  <!-- Bienvenue -->
  <section class="adm-card dash-pad welcome span-4" aria-labelledby="bienvenue">
    <span class="welcome-medal" aria-hidden="true">
      <svg viewBox="0 0 82 110"><path d="M12 0h22l9 40H27z" fill="#1d2140"/><path d="M70 0H48l-9 40h16z" fill="#2b3157"/>
        <circle cx="41" cy="72" r="34" fill="#e0604f"/><circle cx="41" cy="72" r="27" fill="#ef8a79" stroke="#fff" stroke-width="2.5" opacity=".95"/>
        <path d="M41 56l5.2 10.6 11.7 1.7-8.5 8.2 2 11.6L41 82.6 30.6 88.1l2-11.6-8.5-8.2 11.7-1.7z" fill="#fff"/></svg>
    </span>
    <h1 class="dash-title" id="bienvenue">Bienvenue, Équipe Nutrition</h1>
    <p class="dash-sub"><?= $pending ? (int)$pending . ' point' . ($pending > 1 ? 's' : '') . ' à compléter dans le contenu' : 'Tout le contenu publié est complet' ?></p>
    <div class="welcome-big"><strong><?= (int)$totalAdvice ?></strong><span>conseils</span></div>
    <a class="adm-btn adm-btn-primary" href="<?= BASE_URL ?>/admin/advice">Gérer les conseils</a>
  </section>

  <!-- Statistiques -->
  <section class="adm-card dash-pad span-8" aria-labelledby="stats">
    <span class="dash-live">Mise à jour en direct</span>
    <h2 class="dash-title" id="stats">Statistiques</h2>
    <div class="stat-row">
      <div class="stat-item"><span class="stat-ico"><i class="fas fa-heart-pulse"></i></span><div><b><?= (int)$totalConditions ?></b><span>États de santé</span></div></div>
      <div class="stat-item"><span class="stat-ico cream"><i class="fas fa-lightbulb"></i></span><div><b><?= (int)$totalAdvice ?></b><span>Conseils</span></div></div>
      <div class="stat-item"><span class="stat-ico rose"><i class="fas fa-utensils"></i></span><div><b><?= (int)$totalRecipes ?></b><span>Repas</span></div></div>
      <div class="stat-item"><span class="stat-ico green"><i class="fas fa-bullseye"></i></span><div><b><?= (int)$totalBilans ?></b><span>Bilans</span></div></div>
    </div>
  </section>

  <!-- Colonne de gauche -->
  <div class="left-col span-3">
    <div class="kpi-pair">
      <section class="adm-card kpi" aria-label="Bilans des 7 derniers jours">
        <span class="kpi-label">Bilans · 7 jours</span>
        <span class="kpi-value"><?= array_sum($bilansPerDay) ?></span>
        <div class="kpi-viz"><div class="bars" role="img" aria-label="Bilans par jour sur 7 jours">
          <?php foreach ($bilansPerDay as $v): ?><i class="<?= $v > 0 && $v === max($bilansPerDay) ? 'hi' : '' ?>" style="--h: <?= $v ? round($v / $maxBilanDay * 100) : 10 ?>"></i><?php endforeach; ?>
        </div></div>
      </section>
      <section class="adm-card kpi" aria-label="Repas ajoutés au journal">
        <span class="kpi-label">Journal · 7 jours</span>
        <span class="kpi-value"><?= array_sum($journalPerDay) ?></span>
        <?php $jp = $points($journalPerDay, 120, 50, 8); ?>
        <div class="kpi-viz"><svg viewBox="0 0 120 50" role="img" aria-label="Repas ajoutés au journal par jour">
          <polyline points="<?= implode(' ', array_map(fn($p) => $p[0] . ',' . $p[1], $jp)) ?>" fill="none" stroke="#1b1d2b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          <?php foreach ($jp as $i => $p): if ($i % 2 === 1): ?><circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="3" fill="#fff" stroke="#1b1d2b" stroke-width="2"/><?php endif; endforeach; ?>
        </svg></div>
      </section>
    </div>

    <section class="adm-card donut-card" aria-labelledby="couverture">
      <div>
        <h2 class="dash-title" id="couverture">Taux de couverture</h2>
        <p class="dash-sub">Global</p>
        <p class="big"><?= (int)$covered ?> / <?= (int)$totalConditions ?></p>
        <p class="small"><?= count($withoutAdvice) ?> sans conseil · <?= count($withoutPhoto) ?> sans photo</p>
      </div>
      <div class="donut" style="--p: <?= $coveragePct ?>" role="img" aria-label="<?= $coveragePct ?> % des états ont un conseil"><span><?= $coveragePct ?>%<small>Couverts</small></span></div>
    </section>
  </div>

  <!-- Rapport -->
  <section class="adm-card report span-9" aria-labelledby="rapport">
    <div class="report-main">
      <div class="report-head">
        <h2 class="dash-title" id="rapport">Rapport par état de santé</h2>
        <div class="legend"><span class="l1"><i></i>Conseils</span><span class="l2"><i></i>Bilans</span></div>
      </div>
      <?php if (!$chartRows): ?>
        <div class="adm-empty"><i class="fas fa-heart-pulse"></i><strong>Aucun état de santé</strong>Ajoutez un premier état pour commencer.</div>
      <?php else: ?>
      <div class="chart" role="img" aria-label="Conseils et bilans par état de santé">
        <?php foreach ($chartRows as $r): $t = $r['a'] + $r['b']; ?>
          <div class="chart-col" title="<?= e($r['name']) ?> : <?= $r['a'] ?> conseil(s), <?= $r['b'] ?> bilan(s)">
            <div class="chart-bar">
              <div class="stack" style="--t: <?= $t ? max(8, round($t / $maxTotal * 100)) : 4 ?>; --a: <?= max(0, $r['a']) ?>; --b: <?= max(0, $r['b']) ?>">
                <?php if ($r['a']): ?><i class="a"></i><?php endif; ?><?php if ($r['b']): ?><i class="b"></i><?php endif; ?>
                <?php if (!$t): ?><i class="a" style="opacity:.25"></i><?php endif; ?>
              </div>
            </div>
            <div class="chart-name"><?= e($r['name']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <aside class="report-side" aria-label="Résumé de l'année">
      <span class="year-chip"><?= date('Y') ?></span>
      <span class="big"><?= (int)$totalBilans ?></span>
      <span class="lbl">Conseils : <b><?= (int)$totalAdvice ?></b></span>
      <?php $wp = $points($bilansPerDay, 200, 70, 10); ?>
      <svg viewBox="0 0 200 70" preserveAspectRatio="none" role="img" aria-label="Bilans par jour"><path d="<?= $smooth($wp) ?>" fill="none" stroke="#e0604f" stroke-width="2.4" stroke-linecap="round" vector-effect="non-scaling-stroke"/></svg>
      <a class="adm-btn adm-btn-primary" href="<?= BASE_URL ?>/admin/advice/create">+ Nouveau conseil</a>
    </aside>
  </section>

</div>
