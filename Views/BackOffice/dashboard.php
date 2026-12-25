<?php
$pageTitle = 'Tableau de bord – APPLE Santé mentale';
require __DIR__ . '/../Shared/header.php';

$donutRadius = 35;
$donutCirc = 2 * M_PI * $donutRadius;
$donutDash = ($stats['publishRate'] / 100) * $donutCirc;

// Mini barres orange (Tests sur les 5 derniers jours)
$dailyTests = array_slice($stats['dailyTests'] ?? array_fill(0, 5, 0), -5);
$maxDailyTests = max(1, ...$dailyTests);

// Courbe cyan (Bilans publiés / activité sur les 6 derniers jours)
$dailyPublished = array_slice($stats['dailyPublished'] ?? array_fill(0, 6, 0), -6);
$maxDailyPub = max(1, ...$dailyPublished);
$pubPoints = [];
foreach ($dailyPublished as $idx => $val) {
    $x = round(10 + ($idx * (140 / 5)), 1);
    $y = round(48 - (($val / $maxDailyPub) * 34), 1);
    $pubPoints[] = [$x, $y];
}
$pubPolyline = implode(' ', array_map(static fn(array $p): string => $p[0] . ',' . $p[1], $pubPoints));

// Rapport bidirectionnel (Violet vers le haut = Tests reçus, Orange vers le bas = En attente / Brouillons)
$monthly = $stats['monthlyComparison'] ?? [];
$maxMonthly = 1;
foreach ($monthly as $row) {
    $pendingM = max(0, (int)$row['tests'] - (int)$row['published']);
    $maxMonthly = max($maxMonthly, (int)$row['tests'], $pendingM);
}

// Courbe violette annuelle
$wavePoints = [];
$mCount = count($monthly);
if ($mCount > 1) {
    foreach ($monthly as $idx => $row) {
        $x = round(8 + ($idx * (164 / ($mCount - 1))), 1);
        $y = round(46 - (($row['tests'] / $maxMonthly) * 32), 1);
        $wavePoints[] = [$x, $y];
    }
} else {
    $wavePoints = [[8, 40], [172, 40]];
}
$wavePolyline = implode(' ', array_map(static fn(array $p): string => $p[0] . ',' . $p[1], $wavePoints));

$recentTests = array_slice($tests, 0, 5);
$latestTest = $tests[0] ?? null;
?>

<!-- RANGÉE 1 : Carte Bienvenue + Médaille (4 col) + Carte Statistiques (8 col) -->
<section class="vx-grid-12">
  <div class="vx-card vx-col-4 vx-welcome-card">
    <div class="vx-welcome-copy">
      <div>
        <h2 class="vx-card-title">Bienvenue, <?= e(ucfirst((string)($_SESSION['apple_admin_user'] ?? 'Admin'))) ?> !</h2>
        <p class="vx-card-sub">APPLE – Santé mentale</p>
      </div>
      <div class="vx-welcome-count"><?= e($stats['totalTests']) ?> tests</div>
      <div>
        <a class="vx-btn-primary" href="index.php?space=back&page=admin.tests">Voir les tests</a>
      </div>
    </div>
    <div class="vx-welcome-art" aria-hidden="true">
      <svg viewBox="0 0 96 130" width="92" height="122">
        <polygon points="14,0 38,0 52,54 34,54" fill="var(--ml-forest)"/>
        <polygon points="82,0 58,0 44,54 62,54" fill="var(--ml-forest-hover)"/>
        <circle cx="48" cy="76" r="30" fill="var(--ml-terracotta)"/>
        <circle cx="48" cy="76" r="22" fill="var(--ml-champagne)"/>
        <polygon points="48,62 52,71 62,72 55,79 57,89 48,84 39,89 41,79 34,72 44,71" fill="var(--ml-bg)"/>
      </svg>
    </div>
  </div>

  <div class="vx-card vx-col-8 vx-stats-card">
    <div class="vx-stats-head">
      <h2 class="vx-card-title">Statistiques</h2>
      <span class="vx-stats-meta">Données MySQL en direct</span>
    </div>
    <div class="vx-stats-grid">
      <div class="vx-kpi-item">
        <div class="vx-kpi-icon purple">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
        </div>
        <div>
          <strong class="vx-kpi-val"><?= e($stats['totalTests']) ?></strong>
          <span class="vx-kpi-lbl">Tests reçus</span>
        </div>
      </div>

      <div class="vx-kpi-item">
        <div class="vx-kpi-icon cyan">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </div>
        <div>
          <strong class="vx-kpi-val"><?= e($stats['avgScore']) ?>/18</strong>
          <span class="vx-kpi-lbl">Score moyen</span>
        </div>
      </div>

      <div class="vx-kpi-item">
        <div class="vx-kpi-icon red">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
        </div>
        <div>
          <strong class="vx-kpi-val"><?= e($stats['draftCount']) ?></strong>
          <span class="vx-kpi-lbl">Brouillons</span>
        </div>
      </div>

      <div class="vx-kpi-item">
        <div class="vx-kpi-icon green">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
        <div>
          <strong class="vx-kpi-val"><?= e($stats['publishedCount']) ?></strong>
          <span class="vx-kpi-lbl">Bilans publiés</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- RANGÉE 2 : 2 Mini-cartes + Donut (4 col) | Rapport dual-pane (8 col) -->
<section class="vx-grid-12">
  <div class="vx-col-4 vx-stack">
    <div class="vx-mini-pair">
      <div class="vx-card vx-mini-card">
        <p class="vx-mini-label">Cette semaine</p>
        <p class="vx-mini-val"><?= e($stats['testsThisWeek']) ?></p>
        <svg class="vx-mini-svg" width="130" height="56" viewBox="0 0 130 56" aria-label="Tests de la semaine">
          <?php foreach ($dailyTests as $idx => $cnt):
            $h = $cnt > 0 ? max(8, (int)round(($cnt / $maxDailyTests) * 42)) : 6;
            $x = 12 + ($idx * 24);
            $y = 50 - $h;
          ?>
            <rect x="<?= $x ?>" y="6" width="8" height="44" rx="4" fill="var(--ml-bg)"/>
            <rect x="<?= $x ?>" y="<?= $y ?>" width="8" height="<?= $h ?>" rx="4" fill="var(--ml-terracotta)"/>
          <?php endforeach; ?>
        </svg>
      </div>

      <div class="vx-card vx-mini-card">
        <p class="vx-mini-label">Bilans IA</p>
        <p class="vx-mini-val"><?= e($stats['iaCount']) ?></p>
        <svg class="vx-mini-svg" width="160" height="56" viewBox="0 0 160 56" aria-label="Courbe bilans publiés">
          <polyline fill="none" stroke="var(--ml-terracotta)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" points="<?= e($pubPolyline) ?>"/>
          <?php foreach ($pubPoints as $pt): ?>
            <circle cx="<?= e($pt[0]) ?>" cy="<?= e($pt[1]) ?>" r="3.4" fill="var(--ml-white)" stroke="var(--ml-terracotta)" stroke-width="2"/>
          <?php endforeach; ?>
        </svg>
      </div>
    </div>

    <div class="vx-card vx-donut-card">
      <div>
        <h3 class="vx-card-title">Bilans publiés</h3>
        <p class="vx-card-sub">Total disponibles</p>
        <div class="vx-donut-val"><?= e($stats['publishedCount']) ?> / <?= e($stats['totalBilans']) ?></div>
        <p class="vx-donut-note"><strong><?= e($stats['pendingCount']) ?></strong> test(s) en attente</p>
      </div>
      <svg class="vx-donut-svg" width="96" height="96" viewBox="0 0 92 92" aria-label="Pourcentage publié">
        <circle cx="46" cy="46" r="<?= $donutRadius ?>" fill="none" stroke="rgba(40, 199, 111, 0.16)" stroke-width="11"/>
        <circle cx="46" cy="46" r="<?= $donutRadius ?>" fill="none" stroke="#28C76F" stroke-width="11"
                stroke-linecap="round"
                stroke-dasharray="<?= round($donutDash, 2) ?> <?= round($donutCirc, 2) ?>"
                transform="rotate(-90 46 46)"/>
        <text x="46" y="45" text-anchor="middle" font-size="14" font-weight="700" fill="var(--ml-forest)"><?= e($stats['publishRate']) ?>%</text>
        <text x="46" y="58" text-anchor="middle" font-size="9" fill="var(--ml-text-muted)">Publiés</text>
      </svg>
    </div>
  </div>

  <div class="vx-card vx-col-8 vx-report-card">
    <div class="vx-report-left">
      <div class="vx-report-head">
        <h3 class="vx-card-title">Rapport d'activité</h3>
        <div class="vx-legend">
          <span><i class="vx-dot purple"></i> Tests reçus</span>
          <span><i class="vx-dot orange"></i> À traiter</span>
        </div>
      </div>

      <svg class="vx-report-svg" width="460" height="196" viewBox="0 0 460 196" aria-label="Comparatif mensuel">
        <line x1="16" y1="106" x2="444" y2="106" stroke="var(--ml-sage-soft)" stroke-width="1"/>
        <?php foreach ($monthly as $idx => $m):
          $x = 42 + ($idx * 68);
          $hUp = $m['tests'] > 0 ? max(10, (int)round(($m['tests'] / $maxMonthly) * 80)) : 6;
          $pendingM = max(0, (int)$m['tests'] - (int)$m['published']);
          $hDown = $pendingM > 0 ? max(10, (int)round(($pendingM / $maxMonthly) * 58)) : 6;
        ?>
          <rect x="<?= $x ?>" y="<?= 103 - $hUp ?>" width="11" height="<?= $hUp ?>" rx="5.5" fill="var(--ml-forest)"/>
          <rect x="<?= $x ?>" y="109" width="11" height="<?= $hDown ?>" rx="5.5" fill="var(--ml-terracotta)"/>
          <text x="<?= $x + 5.5 ?>" y="186" text-anchor="middle" font-size="11" fill="var(--ml-text-muted)" font-weight="500"><?= e($m['label']) ?></text>
        <?php endforeach; ?>
      </svg>
    </div>

    <div class="vx-report-right">
      <span class="vx-year-badge"><?= e($stats['currentYear']) ?></span>
      <div>
        <div class="vx-report-total"><?= e($stats['testsThisYear']) ?> tests</div>
        <p class="vx-card-sub">Scores ≥ 12 : <?= e($stats['highScoreCount']) ?></p>
      </div>
      <svg class="vx-wave-svg" width="180" height="58" viewBox="0 0 180 58" aria-label="Tendance annuelle">
        <path d="M8,46 Q45,38 88,42 T172,36" fill="none" stroke="var(--ml-sage-soft)" stroke-width="2" stroke-dasharray="4 4"/>
        <polyline fill="none" stroke="var(--ml-forest)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" points="<?= e($wavePolyline) ?>"/>
      </svg>
      <a class="vx-btn-primary" href="index.php?space=back&page=admin.ai">Génération IA</a>
    </div>
  </div>
</section>

<!-- RANGÉE 3 : Tableau (8 col) + Carte Illustration / Suivi (4 col) -->
<section class="vx-grid-12">
  <div class="vx-col-8">
    <div class="vx-table-card">
      <div class="vx-table-scroll">
        <table class="vx-table">
          <thead>
            <tr>
              <th>Questionnaire</th>
              <th>Catégorie</th>
              <th>Date</th>
              <th>Score</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentTests as $t):
              $tid = (int)$t['idtest'];
              $score = (int)$t['etatmental'] + (int)$t['ideenoir'] + (int)$t['estimesoi'] + (int)$t['isolement'] + (int)$t['desepoir'] + (int)$t['souffrance'];
              $bilan = $bilansByTest[$tid] ?? null;
              $badgeCls = $score >= 12 ? 'red' : ($score >= 6 ? 'amber' : 'green');
              $initials = !empty($t['iduser']) ? ('U' . (int)$t['iduser']) : 'PT';
            ?>
              <tr>
                <td>
                  <div class="vx-patient-cell">
                    <div class="vx-patient-initials <?= e($badgeCls) ?>"><?= e(substr($initials, 0, 3)) ?></div>
                    <div>
                      <a class="vx-row-title" href="index.php?space=back&page=admin.test.show&id=<?= e($tid) ?>"><?= e($t['nomtest']) ?></a>
                      <span class="vx-row-sub">Test #<?= e($tid) ?></span>
                    </div>
                  </div>
                </td>
                <td><?= $score >= 12 ? 'Prioritaire' : ($score >= 6 ? 'Modéré' : 'Standard') ?></td>
                <td><?= e(substr((string)$t['date'], 0, 10)) ?></td>
                <td><strong><?= $score ?>/18</strong></td>
                <td>
                  <?php if ($bilan): ?>
                    <a href="index.php?space=back&page=admin.bilan.show&id=<?= e($bilan['idbilan']) ?>" class="vx-pill <?= ($bilan['statut'] ?? '') === 'publie' ? 'vx-pill-green' : 'vx-pill-orange' ?>" style="text-decoration:none;">
                      <?= e($bilan['statut']) ?>
                    </a>
                  <?php else: ?>
                    <a href="index.php?space=back&page=admin.bilan.create&idtest=<?= e($tid) ?>" class="vx-pill vx-pill-ink" style="text-decoration:none;">
                      Créer bilan
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$recentTests): ?>
              <tr><td colspan="5" class="vx-empty">Aucun test enregistré pour le moment.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="vx-card vx-col-4 vx-side-card">
    <div class="vx-side-banner" aria-hidden="true">
      <svg viewBox="0 0 240 120" width="220" height="110">
        <rect x="30" y="94" width="180" height="6" rx="3" fill="var(--ml-sage-soft)"/>
        <rect x="86" y="44" width="66" height="44" rx="5" fill="var(--ml-forest)"/>
        <rect x="92" y="50" width="54" height="30" rx="2" fill="var(--ml-white)"/>
        <circle cx="158" cy="40" r="10" fill="var(--ml-champagne)"/>
        <path d="M142,72 C142,58 174,58 174,72 L174,94 L142,94 Z" fill="var(--ml-terracotta)"/>
        <rect x="44" y="66" width="22" height="28" rx="4" fill="#28C76F" opacity="0.25"/>
      </svg>
    </div>
    <div class="vx-side-body">
      <div class="vx-date-row">
        <div class="vx-date-pill">
          <small><?= date('M') ?></small>
          <strong><?= date('d') ?></strong>
        </div>
        <div>
          <h3 class="vx-card-title">APPLE · Santé mentale</h3>
          <p class="vx-card-sub">Espace de suivi des patients</p>
        </div>
      </div>

      <div class="vx-info-item">
        <div class="vx-info-ico">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div>
          <strong>Dernier questionnaire</strong>
          <span><?= $latestTest ? e($latestTest['date']) : 'Aucun test enregistré' ?></span>
        </div>
      </div>

      <div class="vx-info-item">
        <div class="vx-info-ico">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
        </div>
        <div>
          <strong>Gestion des bilans</strong>
          <span><?= e($stats['publishedCount']) ?> publié(s) · <?= e($stats['draftCount']) ?> brouillon(s)</span>
        </div>
      </div>

      <?php $dailyPositive = NotificationService::getDailyPositive(); ?>
      <form method="post" action="index.php?space=back&page=admin.positive.send" style="margin-top:16px;padding-top:14px;border-top:1px solid var(--ml-border);">
        <?= Security::csrfField() ?>
        <label for="positive_message" style="display:block;font-size:12px;font-weight:700;color:var(--ml-forest);margin-bottom:6px;">
          Notification positive du jour
        </label>
        <input id="positive_message" name="positive_message" type="text" maxlength="240" value="<?= e($dailyPositive['message'] ?? 'Prendre soin de soi commence par un petit pas.') ?>" style="width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid var(--ml-border);border-radius:8px;font-size:12.5px;color:var(--ml-forest);margin-bottom:8px;">
        <button type="submit" class="vx-btn vx-btn-primary" style="width:100%;justify-content:center;padding:8px 12px;font-size:12.5px;">
          Envoyer aux patients
        </button>
      </form>

      <?php $wellnessBreak = NotificationService::getWellnessBreak(); ?>
      <form method="post" action="index.php?space=back&page=admin.wellness.send" style="margin-top:14px;padding-top:14px;border-top:1px solid var(--ml-border);">
        <?= Security::csrfField() ?>
        <label for="wellness_message" style="display:block;font-size:12px;font-weight:700;color:var(--ml-forest);margin-bottom:6px;">
          Notification pause bien-être
        </label>
        <input id="wellness_message" name="wellness_message" type="text" maxlength="260" value="<?= e($wellnessBreak['message'] ?? '') ?>" style="width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid var(--ml-border);border-radius:8px;font-size:12.5px;color:var(--ml-forest);margin-bottom:8px;">
        <button type="submit" class="vx-btn vx-btn-primary" style="width:100%;justify-content:center;padding:8px 12px;font-size:12.5px;">
          Envoyer la pause bien-être
        </button>
      </form>

      <?php $pendingQuestions = array_values(array_filter(NotificationService::getAllQuestions(), static fn(array $q): bool => empty($q['answer']))); ?>
      <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--ml-border);">
        <strong style="display:block;font-size:12px;color:var(--ml-forest);margin-bottom:8px;">
          Questions confidentielles (<?= count($pendingQuestions) ?> en attente)
        </strong>
        <?php if (!$pendingQuestions): ?>
          <p style="margin:0;font-size:12px;color:var(--ml-text-muted);">Aucune question en attente.</p>
        <?php else: ?>
          <?php foreach (array_slice($pendingQuestions, 0, 2) as $pq): ?>
            <form method="post" action="index.php?space=back&page=admin.question.answer" style="background:var(--ml-bg);border-radius:8px;padding:10px;margin-bottom:8px;">
              <?= Security::csrfField() ?>
              <input type="hidden" name="question_id" value="<?= e($pq['id'] ?? '') ?>">
              <p style="margin:0 0 6px;font-size:12px;color:var(--ml-forest);line-height:1.4;"><?= e(mb_substr((string)($pq['question'] ?? ''), 0, 140)) ?></p>
              <input name="answer" type="text" required maxlength="2000" placeholder="Votre réponse privée..." style="width:100%;box-sizing:border-box;padding:6px 8px;border:1px solid var(--ml-border);border-radius:6px;font-size:12px;margin-bottom:6px;">
              <button type="submit" class="vx-btn vx-btn-primary" style="width:100%;justify-content:center;padding:6px 10px;font-size:12px;">Répondre</button>
            </form>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php
  $urgentAlerts = NotificationService::pendingUrgentAlerts();
  $allAlerts = NotificationService::all(20);
?>
</section>
<?php if ($urgentAlerts): ?>
  <div class="vx-card" style="margin-bottom:20px;border-left:4px solid #EA5455;background:#FFF5F5;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;" role="alert">
    <div>
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
        <span class="vx-pill vx-pill-red" style="background:rgba(234,84,85,0.16);color:#EA5455;font-weight:800;">ALERTE URGENTE (<?= count($urgentAlerts) ?>)</span>
        <strong style="color:var(--ml-forest);font-size:14.5px;">Rappel : <?= count($urgentAlerts) ?> alerte(s) urgente(s) en attente de traitement</strong>
      </div>
      <p style="margin:0;font-size:12.5px;color:var(--ml-text);">
        La génération d'un bilan par IA ne remplace jamais une vérification humaine ni une prise en charge professionnelle.
      </p>
    </div>
    <button type="button" id="urgentSoundBtn" class="vx-btn vx-btn-outline" style="border-color:#EA5455;color:#EA5455;font-size:12.5px;">🔔 Son d'alerte</button>
  </div>
  <script>
  (function () {
    const btn = document.getElementById('urgentSoundBtn');
    if (!btn) return;
    btn.addEventListener('click', function () {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      const ctx = new Ctx();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.value = 880;
      gain.gain.value = 0.08;
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      setTimeout(() => { osc.stop(); ctx.close(); }, 250);
    });
  })();
  </script>
<?php endif; ?>

<section class="vx-card" style="margin-top:22px;">
  <div class="vx-card-head" style="padding:18px 22px 10px;">
    <div>
      <h2 class="vx-card-title">Gestion des alertes &amp; historique des priorités</h2>
      <p class="vx-card-sub">Classification : 0–9 Normal · 10–14 Élevé · 15–18 Urgent (seuils techniques à valider par un professionnel de santé)</p>
    </div>
  </div>
  <div class="vx-table-wrap" style="padding:0 22px 18px;">
    <table class="vx-table">
      <thead>
        <tr>
          <th>Test</th>
          <th>Score</th>
          <th>Priorité</th>
          <th>Reçu le</th>
          <th>Statut / Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($allAlerts as $al):
          $prio = $al['priority'] ?? 'normal';
          $prioCls = $prio === 'urgent' ? 'vx-pill-red' : ($prio === 'eleve' ? 'vx-pill-orange' : 'vx-pill-ink');
          $prioLabel = $al['type_label'] ?? ($prio === 'urgent' ? 'Alerte urgente' : ($prio === 'eleve' ? 'Notification prioritaire' : 'Notification standard'));
          $isHandled = ($al['status'] ?? 'en_attente') === 'traitee';
        ?>
          <tr>
            <td>
              <a class="vx-row-title" href="index.php?space=back&page=admin.test.show&id=<?= e($al['idtest'] ?? 0) ?>">
                <?= e($al['test_name'] ?? ('Test #' . ($al['idtest'] ?? ''))) ?>
              </a>
              <?php if (!empty($al['security_alert'])): ?>
                <span class="vx-row-sub" style="color:#EA5455;font-weight:700;">⚠ <?= e($al['security_reason'] ?? 'Alerte sécurité') ?></span>
              <?php endif; ?>
            </td>
            <td><strong><?= isset($al['score']) ? (int)$al['score'] . '/18' : '—' ?></strong></td>
            <td><span class="vx-pill <?= $prioCls ?>"><?= e($prioLabel) ?></span></td>
            <td><?= e($al['date'] ?? '') ?></td>
            <td>
              <?php if ($isHandled): ?>
                <span class="vx-pill vx-pill-green">Traitée</span>
                <span class="vx-row-sub"><?= e($al['handled_at'] ?? '') ?> · <?= e($al['action_note'] ?? '') ?></span>
              <?php else: ?>
                <form method="post" action="index.php?space=back&page=admin.alert.handle" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                  <?= Security::csrfField() ?>
                  <input type="hidden" name="alert_id" value="<?= e($al['id'] ?? '') ?>">
                  <input type="text" name="action_note" placeholder="Action effectuée..." maxlength="240" style="padding:5px 8px;border:1px solid var(--ml-border);border-radius:6px;font-size:12px;">
                  <button type="submit" class="vx-btn vx-btn-primary" style="padding:5px 10px;font-size:12px;">Marquer traitée</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$allAlerts): ?>
          <tr><td colspan="5" class="vx-empty">Aucune alerte enregistrée pour le moment.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php
  $referrals = NotificationService::getSpecialistReferrals();
?>
<section class="vx-card" style="margin-top:22px;">
  <div class="vx-card-head" style="padding:18px 22px 10px;">
    <div>
      <h2 class="vx-card-title">Demandes « Consulter un spécialiste » (Module Rendez-vous · Filtrage IA)</h2>
      <p class="vx-card-sub">Orientez automatiquement le patient vers le spécialiste le plus adapté selon son score.</p>
    </div>
  </div>
  <div class="vx-table-wrap" style="padding:0 22px 18px;">
    <table class="vx-table">
      <thead>
        <tr>
          <th>Bilan</th>
          <th>Score</th>
          <th>Recommandation</th>
          <th>Spécialiste / Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($referrals as $ref): ?>
          <tr>
            <td><strong>Bilan #<?= e((int)($ref['idbilan'] ?? 0)) ?></strong><br><small><?= e($ref['created_at'] ?? '') ?></small></td>
            <td><strong><?= e((int)($ref['score'] ?? 0)) ?>/18</strong></td>
            <td><?= e(mb_substr((string)($ref['recommendation'] ?? ''), 0, 120)) ?></td>
            <td>
              <?php if (($ref['status'] ?? '') === 'psy_envoye' && !empty($ref['psy'])): ?>
                <span class="vx-pill vx-pill-green">Envoyé : <?= e($ref['psy']['name'] ?? '') ?></span>
              <?php else: ?>
                <form method="post" action="index.php?space=back&page=admin.referral.assign">
                  <?= Security::csrfField() ?>
                  <input type="hidden" name="referral_id" value="<?= e($ref['id'] ?? '') ?>">
                  <button type="submit" class="vx-btn vx-btn-primary" style="padding:6px 12px;font-size:12px;">Envoyer psy (Filtrage IA)</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$referrals): ?>
          <tr><td colspan="4" class="vx-empty">Aucune demande de spécialiste pour le moment.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../Shared/footer.php'; ?>
