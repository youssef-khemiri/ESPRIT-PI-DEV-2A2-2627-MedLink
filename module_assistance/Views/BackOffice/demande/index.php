<?php
require __DIR__ . '/../../Shared/header.php';

$totalDemandes = count($demandes);
$totalPatients = isset($patients) ? count($patients) : 0;
$countUrgence = 0;
$countNonUrgence = 0;
$statusCounts = ['En attente' => 0, 'En cours' => 0, 'Traitée' => 0, 'Refusée' => 0];
$typesConfig = DemandeAssistance::typesConfig();
$typesOrder = array_keys($typesConfig);
$typeShort = [];
foreach ($typesConfig as $tKey => $tCfg) {
    $typeShort[$tKey] = $tCfg['short'];
}
$typeStats = [];
foreach ($typesOrder as $t) {
    $typeStats[$t] = ['normal' => 0, 'urgent' => 0];
}

foreach ($demandes as $d) {
    $st = $d['statut'] ?? 'En attente';
    if (isset($statusCounts[$st])) $statusCounts[$st]++;
    $isUrg = ($d['priorite'] ?? '') === 'Élevé';
    if ($isUrg) $countUrgence++; else $countNonUrgence++;
    $tp = $d['type_assistance'] ?? $typesOrder[0];
    if (!isset($typeStats[$tp])) {
        $typeStats[$tp] = ['normal' => 0, 'urgent' => 0];
        $typesOrder[] = $tp;
        $typeShort[$tp] = mb_substr($tp, 0, 10, 'UTF-8');
    }
    if ($isUrg) $typeStats[$tp]['urgent']++; else $typeStats[$tp]['normal']++;
}

$treatedPct = $totalDemandes > 0 ? (int)round(($statusCounts['Traitée'] / $totalDemandes) * 100) : 0;
$donutRadius = 38;
$donutCirc = 2 * M_PI * $donutRadius;
$donutDash = ($treatedPct / 100) * $donutCirc;

$maxTypeCount = 1;
$topTypes = [];
foreach ($typeStats as $tp => $vals) {
    $sum = $vals['normal'] + $vals['urgent'];
    $topTypes[$tp] = $sum;
    $maxTypeCount = max($maxTypeCount, $vals['normal'], $vals['urgent']);
}
arsort($topTypes);

// Évolution mensuelle sur les 6 derniers mois
$monthlyKeys = [];
for ($mi = 5; $mi >= 0; $mi--) {
    $ts = strtotime("-$mi months");
    $k = date('Y-m', $ts);
    $monthlyKeys[$k] = ['label' => date('m/Y', $ts), 'total' => 0, 'traitee' => 0, 'attente' => 0];
}
foreach ($demandes as $d) {
    $ym = substr((string)($d['date_demande'] ?? ''), 0, 7);
    if (isset($monthlyKeys[$ym])) {
        $monthlyKeys[$ym]['total']++;
        if (($d['statut'] ?? '') === 'Traitée') $monthlyKeys[$ym]['traitee']++;
        if (($d['statut'] ?? '') === 'En attente') $monthlyKeys[$ym]['attente']++;
    }
}
$maxMonthly = 1;
foreach ($monthlyKeys as $mv) {
    $maxMonthly = max($maxMonthly, $mv['total']);
}

$avatarPalette = ['#233327', '#52857e', '#3e5844', '#526163', '#304e4a'];
$boBaseUrl = BASE_URL . '/views/BackOffice/assistance.php';
$foBaseUrl = BASE_URL . '/views/FrontOffice/assistance.php';
?>

<!-- Raccourcis rapides (Photos 1 & 2) -->
<section class="bo-quick-links" aria-label="<?= htmlspecialchars(__('bo_quick_links')) ?>">
  <div class="bo-quick-head">
    <i class="fas fa-bolt" aria-hidden="true"></i>
    <span><?= htmlspecialchars(__('bo_quick_links')) ?></span>
  </div>
  <div class="bo-quick-row">
    <a class="bo-quick-item" href="<?= $boBaseUrl ?>?entity=demande">
      <i class="fas fa-clipboard-list" aria-hidden="true"></i>
      <span><?= htmlspecialchars(__('admin_demandes')) ?></span>
    </a>
    <a class="bo-quick-item" href="<?= $boBaseUrl ?>?entity=demande&action=create">
      <i class="fas fa-plus-circle" aria-hidden="true"></i>
      <span><?= htmlspecialchars(__('bo_new_demande')) ?></span>
    </a>
    <a class="bo-quick-item" href="<?= $boBaseUrl ?>?entity=patient">
      <i class="fas fa-users" aria-hidden="true"></i>
      <span><?= htmlspecialchars(__('admin_patients')) ?></span>
    </a>
    <a class="bo-quick-item" href="<?= $boBaseUrl ?>?entity=intervenant">
      <i class="fas fa-ambulance" aria-hidden="true"></i>
      <span><?= htmlspecialchars(__('bo_teams_drivers')) ?></span>
    </a>
    <a class="bo-quick-item" href="<?= $boBaseUrl ?>?entity=calendrier">
      <i class="fas fa-calendar-alt" aria-hidden="true"></i>
      <span><?= htmlspecialchars(__('bo_calendar_rdv')) ?></span>
    </a>
    <a class="bo-quick-item" href="<?= $foBaseUrl ?>">
      <i class="fas fa-globe" aria-hidden="true"></i>
      <span><?= htmlspecialchars(__('bo_view_site')) ?></span>
    </a>
  </div>
</section>

<!-- 4 KPI Tiles (Photos 1 & 2) -->
<section class="bo-kpi-tiles" aria-label="Indicateurs clés">
  <div class="bo-tile ink">
    <div>
      <div class="bo-tile-label"><?= htmlspecialchars(__('bo_demandes')) ?></div>
      <div class="bo-tile-value"><?= $totalDemandes ?></div>
      <div class="bo-tile-sub"><?= $statusCounts['En attente'] ?> <?= htmlspecialchars(__('st_pending')) ?></div>
    </div>
    <i class="fas fa-clipboard-list bo-tile-icon" aria-hidden="true"></i>
  </div>

  <div class="bo-tile teal">
    <div>
      <div class="bo-tile-label"><?= htmlspecialchars(__('bo_patients')) ?></div>
      <div class="bo-tile-value"><?= $totalPatients ?></div>
      <div class="bo-tile-sub"><?= htmlspecialchars(__('bo_pat_total')) ?></div>
    </div>
    <i class="fas fa-users bo-tile-icon" aria-hidden="true"></i>
  </div>

  <div class="bo-tile ink">
    <div>
      <div class="bo-tile-label"><?= htmlspecialchars(__('bo_urgencies')) ?></div>
      <div class="bo-tile-value"><?= $countUrgence ?></div>
      <div class="bo-tile-sub"><?= $countNonUrgence ?> <?= htmlspecialchars(__('bo_non_urgent')) ?></div>
    </div>
    <i class="fas fa-exclamation-triangle bo-tile-icon" aria-hidden="true"></i>
  </div>

  <div class="bo-tile coral">
    <div>
      <div class="bo-tile-label"><?= htmlspecialchars(__('bo_treated')) ?></div>
      <div class="bo-tile-value"><?= $statusCounts['Traitée'] ?></div>
      <div class="bo-tile-sub"><?= $treatedPct ?>% <?= htmlspecialchars(__('bo_global')) ?></div>
    </div>
    <i class="fas fa-check-circle bo-tile-icon" aria-hidden="true"></i>
  </div>
</section>

<div class="vx-grid-top">
  <!-- Carte Bienvenue / Résumé (style Vuexy medal card) -->
  <div class="vx-card vx-welcome-card">
    <div class="vx-welcome-copy">
      <h3><?= htmlspecialchars(__('bo_welcome')) ?></h3>
      <p><?= $statusCounts['En attente'] ?> <?= htmlspecialchars(__('bo_pending_msg')) ?></p>
      <div class="vx-welcome-value"><?= $totalDemandes ?> <span><?= htmlspecialchars(__('bo_folders')) ?></span></div>
      <a class="vx-btn-primary" href="#vx-demandes-table"><?= htmlspecialchars(__('bo_manage_demandes')) ?></a>
    </div>
    <div class="vx-medal-art" aria-hidden="true">
      <svg width="84" height="106" viewBox="0 0 84 106" fill="none">
        <path d="M22 0h16l8 36H30L22 0z" fill="#233327"/>
        <path d="M62 0H46l-8 36h16L62 0z" fill="#324838"/>
        <circle cx="42" cy="64" r="28" fill="#52857e"/>
        <circle cx="42" cy="64" r="21" fill="#FF8D83"/>
        <path d="M42 50l4.1 8.3 9.2 1.3-6.6 6.5 1.5 9.1-8.2-4.3-8.2 4.3 1.5-9.1-6.6-6.5 9.2-1.3L42 50z" fill="#FFF"/>
      </svg>
    </div>
  </div>

  <!-- Carte Statistiques (4 KPI pastel) -->
  <div class="vx-card vx-stats-card">
    <div class="vx-card-head">
      <h3><?= htmlspecialchars(__('bo_stats')) ?></h3>
      <span class="vx-muted"><?= htmlspecialchars(__('bo_live_update')) ?></span>
    </div>
    <div class="vx-stats-row">
      <div class="vx-stat-item">
        <div class="vx-stat-icon vx-soft-purple">▤</div>
        <div>
          <div class="vx-stat-val"><?= $totalDemandes ?></div>
          <div class="vx-stat-lbl"><?= htmlspecialchars(__('bo_demandes')) ?></div>
        </div>
      </div>
      <div class="vx-stat-item">
        <div class="vx-stat-icon vx-soft-cyan">♙</div>
        <div>
          <div class="vx-stat-val"><?= $totalPatients ?></div>
          <div class="vx-stat-lbl"><?= htmlspecialchars(__('bo_patients')) ?></div>
        </div>
      </div>
      <div class="vx-stat-item">
        <div class="vx-stat-icon vx-soft-red">!</div>
        <div>
          <div class="vx-stat-val"><?= $countUrgence ?></div>
          <div class="vx-stat-lbl"><?= htmlspecialchars(__('bo_urgencies')) ?></div>
        </div>
      </div>
      <div class="vx-stat-item">
        <div class="vx-stat-icon vx-soft-green">✓</div>
        <div>
          <div class="vx-stat-val"><?= $statusCounts['Traitée'] ?></div>
          <div class="vx-stat-lbl"><?= htmlspecialchars(__('bo_treated')) ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="vx-grid-mid">
  <div class="vx-mid-left">
    <div class="vx-mini-pair">
      <!-- Mini carte En attente (barres orange) -->
      <div class="vx-card vx-mini-card">
        <div class="vx-mini-lbl"><?= htmlspecialchars(__('st_pending')) ?></div>
        <div class="vx-mini-val"><?= $statusCounts['En attente'] ?></div>
        <svg class="vx-mini-svg" viewBox="0 0 110 42" aria-hidden="true">
          <rect x="6" y="18" width="7" height="20" rx="3.5" fill="#52857e" opacity="0.45"/>
          <rect x="26" y="10" width="7" height="28" rx="3.5" fill="#52857e"/>
          <rect x="46" y="16" width="7" height="22" rx="3.5" fill="#52857e" opacity="0.65"/>
          <rect x="66" y="6" width="7" height="32" rx="3.5" fill="#52857e"/>
          <rect x="86" y="14" width="7" height="24" rx="3.5" fill="#52857e" opacity="0.8"/>
        </svg>
      </div>

      <!-- Mini carte En cours (courbe cyan) -->
      <div class="vx-card vx-mini-card">
        <div class="vx-mini-lbl"><?= htmlspecialchars(__('st_in_progress')) ?></div>
        <div class="vx-mini-val"><?= $statusCounts['En cours'] ?></div>
        <svg class="vx-mini-svg" viewBox="0 0 110 42" fill="none" aria-hidden="true">
          <polyline points="6,32 28,22 48,28 70,12 92,18 104,8" stroke="#233327" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
          <circle cx="28" cy="22" r="3" fill="#FFF" stroke="#233327" stroke-width="2"/>
          <circle cx="70" cy="12" r="3" fill="#FFF" stroke="#233327" stroke-width="2"/>
          <circle cx="104" cy="8" r="3" fill="#FFF" stroke="#233327" stroke-width="2"/>
        </svg>
      </div>
    </div>

    <!-- Carte Taux de traitement (Donut vert style Earnings) -->
    <div class="vx-card vx-donut-card">
      <div class="vx-donut-copy">
        <h3><?= htmlspecialchars(__('bo_treatment_rate')) ?></h3>
        <span class="vx-muted"><?= htmlspecialchars(__('bo_global')) ?></span>
        <div class="vx-donut-num"><?= $statusCounts['Traitée'] ?> / <?= $totalDemandes ?></div>
        <p><?= $statusCounts['Refusée'] ?> <?= htmlspecialchars(__('bo_refused_lbl')) ?> · <?= $statusCounts['En cours'] ?> <?= htmlspecialchars(__('bo_in_progress_lbl')) ?></p>
      </div>
      <div class="vx-donut-chart">
        <svg width="96" height="96" viewBox="0 0 96 96">
          <circle cx="48" cy="48" r="<?= $donutRadius ?>" fill="none" stroke="rgba(35, 51, 39, 0.11)" stroke-width="10"/>
          <circle cx="48" cy="48" r="<?= $donutRadius ?>" fill="none" stroke="#3e5844" stroke-width="10"
                  stroke-dasharray="<?= number_format($donutDash, 2, '.', '') ?> <?= number_format($donutCirc, 2, '.', '') ?>"
                  stroke-linecap="round" transform="rotate(-90 48 48)"/>
        </svg>
        <div class="vx-donut-center">
          <b><?= $treatedPct ?>%</b>
          <small><?= htmlspecialchars(__('bo_treated')) ?></small>
        </div>
      </div>
    </div>
  </div>

  <!-- Carte Rapport par type (style Revenue Report) -->
  <div class="vx-card vx-report-card">
    <div class="vx-report-main">
      <div class="vx-card-head">
        <h3><?= htmlspecialchars(__('bo_report_title')) ?></h3>
        <div class="vx-legend">
          <span><i class="vx-dot-purple"></i> <?= htmlspecialchars(__('bo_non_urgent')) ?></span>
          <span><i class="vx-dot-orange"></i> <?= htmlspecialchars(__('bo_urgent')) ?></span>
        </div>
      </div>
      <div class="vx-bar-chart">
        <?php foreach ($typesOrder as $tp):
          $nVal = $typeStats[$tp]['normal'];
          $uVal = $typeStats[$tp]['urgent'];
          $nH = $nVal > 0 ? max(12, (int)round(($nVal / $maxTypeCount) * 76)) : 4;
          $uH = $uVal > 0 ? max(12, (int)round(($uVal / $maxTypeCount) * 76)) : 4;
        ?>
          <div class="vx-bar-col" title="<?= htmlspecialchars($tp) ?> : <?= $nVal ?> normale(s), <?= $uVal ?> urgente(s)">
            <div class="vx-bars-stack">
              <div class="vx-bar-up" style="height: <?= $nH ?>px"></div>
              <div class="vx-bar-down" style="height: <?= $uH ?>px"></div>
            </div>
            <span class="vx-bar-lbl"><?= $typeShort[$tp] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="vx-report-side">
      <span class="vx-year-pill"><?= date('Y') ?></span>
      <div class="vx-side-big"><?= $totalDemandes ?></div>
      <div class="vx-side-sub"><?= htmlspecialchars(__('bo_urgencies_lbl')) ?> <b><?= $countUrgence ?></b></div>
      <svg class="vx-wave-svg" viewBox="0 0 150 48" fill="none" aria-hidden="true">
        <path d="M4 34 C22 14, 34 38, 52 24 C70 10, 84 34, 102 18 C118 6, 134 28, 146 14" stroke="#52857e" stroke-width="2.3" stroke-linecap="round"/>
      </svg>
      <a class="vx-btn-primary" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=create"><?= htmlspecialchars(__('bo_new_demande')) ?></a>
    </div>
  </div>
</div>

<!-- Statistiques avancées & Exportation des rapports -->
<div class="vx-grid-top" style="margin-bottom:22px;">
  <!-- Types les plus demandés -->
  <div class="vx-card">
    <div class="vx-card-head">
      <h3><?= htmlspecialchars(__('bo_top_types')) ?></h3>
      <span class="vx-muted"><?= $totalDemandes ?> <?= htmlspecialchars(__('bo_demandes_count')) ?></span>
    </div>
    <div style="display:flex;flex-direction:column;gap:10px;margin-top:10px;">
      <?php foreach ($topTypes as $tp => $cnt):
        $pct = $totalDemandes > 0 ? (int)round(($cnt / $totalDemandes) * 100) : 0;
      ?>
        <div>
          <div style="display:flex;justify-content:space-between;font-size:12.5px;font-weight:600;color:#233327;margin-bottom:4px;">
            <span><?= htmlspecialchars(__v($tp)) ?></span>
            <span><?= $cnt ?> (<?= $pct ?>%)</span>
          </div>
          <div style="height:8px;border-radius:999px;background:#f3f2eb;overflow:hidden;">
            <div style="height:100%;width:<?= $pct ?>%;background:#52857e;border-radius:999px;"></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Évolution mensuelle & Exportation des rapports -->
  <div class="vx-card" style="display:flex;flex-direction:column;justify-content:space-between;gap:16px;">
    <div>
      <div class="vx-card-head">
        <h3><?= htmlspecialchars(__('bo_monthly_evo')) ?></h3>
        <span class="vx-muted"><?= htmlspecialchars(__('st_done')) ?> : <?= $statusCounts['Traitée'] ?> · <?= htmlspecialchars(__('st_pending')) ?> : <?= $statusCounts['En attente'] ?></span>
      </div>
      <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:10px;align-items:end;height:118px;padding-top:14px;">
        <?php foreach ($monthlyKeys as $ym => $mv):
          $h = $mv['total'] > 0 ? max(16, (int)round(($mv['total'] / $maxMonthly) * 76)) : 4;
        ?>
          <div style="display:flex;flex-direction:column;align-items:center;gap:5px;" title="<?= $mv['label'] ?> : <?= $mv['total'] ?> demande(s) (<?= $mv['traitee'] ?> traitée(s), <?= $mv['attente'] ?> en attente)">
            <span style="font-size:11px;font-weight:700;color:#233327;"><?= $mv['total'] ?></span>
            <div style="width:22px;height:<?= $h ?>px;border-radius:6px 6px 2px 2px;background:linear-gradient(180deg,#52857e 0%,#233327 100%);"></div>
            <span style="font-size:11px;color:#526163;font-weight:600;"><?= $mv['label'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div style="padding-top:14px;border-top:1px solid rgba(35, 51, 39, 0.11);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
      <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
        <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=exportPdf" target="_blank"><?= htmlspecialchars(__('export_pdf')) ?></a>
        <a class="vx-btn-sm" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=exportExcel"><?= htmlspecialchars(__('bo_export_excel')) ?></a>
      </div>
      <form method="get" action="<?= BASE_URL ?>/views/BackOffice/assistance.php" target="_blank" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <input type="hidden" name="entity" value="demande">
        <input type="hidden" name="action" value="monthlyReport">
        <input type="month" name="month" value="<?= date('Y-m') ?>" class="geo-select" style="padding:5px 10px;" aria-label="Mois">
        <button type="submit" class="vx-btn-sm" style="background:#52857e;color:#fff;border:none;"><?= htmlspecialchars(__('bo_monthly_report_btn')) ?></button>
      </form>
    </div>
  </div>
</div>

<!-- Liste moderne en cartes des demandes -->
<style>
  .bo-cards-shell {
    background: #FFFFFF;
    border: 1px solid rgba(35, 51, 39, 0.10);
    border-radius: 18px;
    padding: 22px;
    box-shadow: 0 8px 28px rgba(35, 51, 39, 0.05);
  }
  .bo-cards-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 14px;
  }
  .bo-cards-title-wrap {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .bo-cards-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: #233327;
    color: #FFFFFF;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
  }
  .bo-active-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    background: #f3f2eb;
    color: #233327;
    font-size: 12px;
    font-weight: 600;
  }
  .bo-cards-tools {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }
  .bo-inline-search {
    border: 1px solid rgba(35, 51, 39, 0.16);
    border-radius: 10px;
    padding: 8px 12px;
    font-size: 13px;
    min-width: 220px;
    background: #faf9f6;
    color: #233327;
    font-family: inherit;
  }
  .bo-cards-filters {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 6px;
    margin-bottom: 18px;
  }
  .bo-cards-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
  }
  @media (max-width: 960px) {
    .bo-cards-grid { grid-template-columns: 1fr; }
  }
  .bo-dem-card {
    background: #FFFFFF;
    border: 1px solid rgba(35, 51, 39, 0.12);
    border-radius: 16px;
    padding: 18px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    cursor: pointer;
    transition: box-shadow .16s ease, border-color .16s ease, transform .16s ease;
  }
  .bo-dem-card:hover {
    border-color: #52857e;
    box-shadow: 0 10px 26px rgba(35, 51, 39, 0.08);
    transform: translateY(-1px);
  }
  .bo-dem-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
  }
  .bo-dem-user {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    min-width: 0;
  }
  .bo-dem-avatar {
    width: 46px;
    height: 46px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 15px;
    color: #FFFFFF;
    flex-shrink: 0;
  }
  .bo-dem-name {
    font-size: 15px;
    font-weight: 700;
    color: #233327;
    line-height: 1.25;
  }
  .bo-dem-sub {
    font-size: 12px;
    color: #526163;
    margin-top: 2px;
  }
  .bo-wf-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-top: 6px;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
  }
  .bo-wf-pill.is-green { background: #ebf1ec; color: #3e5844; }
  .bo-wf-pill.is-amber { background: #f6f4ee; color: #304e4a; }
  .bo-wf-pill.is-neutral { background: #f3f2eb; color: #233327; }
  .bo-dem-type-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
  }
  .bo-dem-type-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 11px;
    border-radius: 8px;
    border: 1px solid rgba(35, 51, 39, 0.14);
    background: #faf9f6;
    font-size: 12.5px;
    font-weight: 600;
    color: #233327;
  }
  .bo-dem-loc-box {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 9px 12px;
    border-radius: 10px;
    border: 1px solid rgba(35, 51, 39, 0.11);
    background: #faf9f6;
    font-size: 12.5px;
    color: #233327;
    line-height: 1.35;
  }
  .bo-dem-foot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-top: 10px;
    border-top: 1px solid rgba(35, 51, 39, 0.08);
    margin-top: auto;
  }
</style>

<div class="bo-cards-shell" id="vx-demandes-table">
  <div class="bo-cards-header">
    <div class="bo-cards-title-wrap">
      <div class="bo-cards-icon" aria-hidden="true">🩺</div>
      <div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <h3 style="margin:0;color:#233327;font-size:18px;"><?= htmlspecialchars(__('bo_table_title')) ?></h3>
          <span class="bo-active-badge">🔔 <?= $totalDemandes ?> <?= htmlspecialchars(__('bo_demandes_count')) ?></span>
        </div>
        <span class="vx-muted" style="font-size:12.5px;"><?= htmlspecialchars(__('bo_table_sub')) ?></span>
      </div>
    </div>

    <div class="bo-cards-tools">
      <input type="search" id="bo-cards-search" class="bo-inline-search" placeholder="🔍 Rechercher par patient, type...">
      <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=exportPdf" target="_blank"><?= htmlspecialchars(__('export_pdf')) ?></a>
      <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=exportExcel"><?= htmlspecialchars(__('bo_excel_short')) ?></a>
      <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=downloadReport"><?= htmlspecialchars(__('bo_csv_report')) ?></a>
    </div>
  </div>

  <div class="bo-cards-filters" id="vx-status-filters">
    <button type="button" class="vx-filter-btn active" data-status="all"><?= htmlspecialchars(__('filter_all')) ?> (<?= $totalDemandes ?>)</button>
    <button type="button" class="vx-filter-btn" data-status="En attente"><?= htmlspecialchars(__('st_pending')) ?> (<?= $statusCounts['En attente'] ?>)</button>
    <button type="button" class="vx-filter-btn" data-status="En cours"><?= htmlspecialchars(__('st_in_progress')) ?> (<?= $statusCounts['En cours'] ?>)</button>
    <button type="button" class="vx-filter-btn" data-status="Traitée"><?= htmlspecialchars(__('st_done')) ?> (<?= $statusCounts['Traitée'] ?>)</button>
    <button type="button" class="vx-filter-btn" data-status="Refusée"><?= htmlspecialchars(__('st_refused')) ?> (<?= $statusCounts['Refusée'] ?>)</button>
  </div>

  <div class="bo-cards-grid" id="vx-table-body">
    <?php foreach ($demandes as $idx => $d):
      $initials = mb_strtoupper(mb_substr($d['prenom'], 0, 1, 'UTF-8') . mb_substr($d['nom'], 0, 1, 'UTF-8'), 'UTF-8');
      $bg = $avatarPalette[$idx % count($avatarPalette)];
      $isUrg = ($d['priorite'] ?? '') === 'Élevé';
      $isMed = ($d['priorite'] ?? '') === 'Moyen';
      $boWf = $syncMap[(int)$d['iddemande']]['workflow_status'] ?? '';
      $wfClass = 'is-neutral';
      $wfIcon = '🤖';
      if (strpos($boWf, 'confirm') !== false || strpos($boWf, 'Coordonnées') !== false || strpos($boWf, 'trouv') !== false) {
          $wfClass = 'is-green';
          $wfIcon = '✓';
      } elseif (strpos($boWf, 'Validation') !== false || strpos($boWf, 'Aucun') !== false) {
          $wfClass = 'is-amber';
          $wfIcon = '⚠';
      }
      $boDyn = DemandeAssistance::formatDetails($d);
      $typeIcon = $typesConfig[$d['type_assistance']]['icon'] ?? '📋';
      $uMsg = $unreadMsgMap[(int)$d['iddemande']] ?? 0;
    ?>
      <article class="bo-dem-card" data-status="<?= htmlspecialchars($d['statut']) ?>" data-id="<?= (int)$d['iddemande'] ?>" data-href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=show&id=<?= (int)$d['iddemande'] ?>">
        <div class="bo-dem-top">
          <div class="bo-dem-user">
            <div class="bo-dem-avatar" style="background-color: <?= $bg ?>;"><?= htmlspecialchars($initials) ?></div>
            <div style="min-width:0;">
              <div class="bo-dem-name"><?= htmlspecialchars(ucwords($d['prenom'] . ' ' . $d['nom'])) ?></div>
              <div class="bo-dem-sub">MED-<?= str_pad((string)$d['iddemande'], 5, '0', STR_PAD_LEFT) ?> · <?= htmlspecialchars($d['date_demande']) ?></div>
              <?php if ($boWf !== ''): ?>
                <span class="bo-wf-pill <?= $wfClass ?>"><?= $wfIcon ?> <?= htmlspecialchars($boWf) ?></span>
              <?php endif; ?>
            </div>
          </div>
          <span class="vx-pill <?= $isUrg ? 'vx-pill-danger' : ($isMed ? 'vx-top-badge' : 'vx-pill-purple') ?>">
            <?= htmlspecialchars(__v($d['priorite'])) ?>
          </span>
        </div>

        <div class="bo-dem-type-row">
          <span class="bo-dem-type-chip"><?= $typeIcon ?> <?= htmlspecialchars(__v($d['type_assistance'])) ?></span>
          <?php if (!empty($boDyn)): ?>
            <details style="font-size:12px;color:#526163;">
              <summary style="cursor:pointer;color:#233327;font-weight:600;"><?= count($boDyn) ?> détails enregistrés</summary>
              <div style="margin-top:6px;padding:8px 10px;border-radius:8px;background:#f3f2eb;display:flex;flex-direction:column;gap:4px;">
                <?php foreach ($boDyn as $dd): ?>
                  <div>
                    <span style="color:#526163;"><?= htmlspecialchars($dd['label']) ?> :</span>
                    <?php if ($dd['type'] === 'file'): ?>
                      <a href="<?= BASE_URL ?>/uploads/demandes/<?= rawurlencode($dd['value']) ?>" target="_blank" style="color:#52857e;font-weight:700;"><?= htmlspecialchars(__('bo_document')) ?></a>
                    <?php else: ?>
                      <strong style="color:#233327;"><?= htmlspecialchars($dd['value']) ?></strong>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </details>
          <?php endif; ?>
        </div>

        <?php if (!empty($d['localisation'])): ?>
          <div class="bo-dem-loc-box">
            <span aria-hidden="true">📍</span>
            <span><?= htmlspecialchars($d['localisation']) ?></span>
          </div>
        <?php endif; ?>

        <div class="bo-dem-foot">
          <form class="vx-status-form" method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=editStatus&id=<?= $d['iddemande'] ?>">
            <select name="statut" class="vx-select">
              <?php foreach (['En attente', 'En cours', 'Traitée', 'Refusée'] as $s): ?>
                <option value="<?= htmlspecialchars($s) ?>" <?= $d['statut'] === $s ? 'selected' : '' ?>><?= htmlspecialchars(__v($s)) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="vx-btn-sm vx-btn-outline" type="submit"><?= htmlspecialchars(__('bo_update_btn')) ?></button>
          </form>

          <div class="actions">
            <a class="vx-btn-sm" style="background:#233327;color:#FFFFFF;" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=show&id=<?= $d['iddemande'] ?>">Détails</a>
            <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=messages&id=<?= $d['iddemande'] ?>">
              💬 <?= htmlspecialchars(__('bo_messages')) ?><?= $uMsg > 0 ? ' (' . $uMsg . ')' : '' ?>
            </a>
            <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=fiche&id=<?= (int)$d['iddemande'] ?>"><?= htmlspecialchars(__('export_pdf')) ?></a>
            <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=delete&id=<?= $d['iddemande'] ?>" onsubmit="return confirm(<?= json_encode(__('confirm_del_demande')) ?>)">
              <button class="vx-btn-sm vx-btn-danger" type="submit"><?= htmlspecialchars(__('btn_delete')) ?></button>
            </form>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$demandes): ?>
      <div style="grid-column:1 / -1;text-align:center;padding:28px;color:#526163;"><?= htmlspecialchars(__('bo_empty_demandes')) ?></div>
    <?php endif; ?>
  </div>
</div>

<?php
$boDemandesGeo = [];
foreach ($demandes as $d) {
    $boDemandesGeo[] = [
        'name' => 'MED-' . str_pad((string)$d['iddemande'], 5, '0', STR_PAD_LEFT) . ' · ' . trim(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? '')),
        'adresse' => (string)($d['localisation'] ?? ''),
        'tel' => (string)($d['type_assistance'] ?? ''),
        'lat' => $d['lat'] ?? null,
        'lon' => $d['lon'] ?? null,
        'url' => $boBaseUrl . '?entity=demande&action=show&id=' . (int)$d['iddemande'],
    ];
}
?>
<div class="geo-panel">
  <div class="geo-panel-head">
    <h3>🗺️ <?= htmlspecialchars(__('geo_all_tunisia_demandes')) ?></h3>
    <span class="geo-panel-sub"><?= htmlspecialchars(__('geo_tunisia_sub')) ?></span>
  </div>
  <div id="bo-demandes-map" class="geo-map-box"></div>
</div>
<script src="<?= BASE_URL ?>/module_assistance/Views/assets/js/tunisia-map.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/tunisia-map.js') ?: 1 ?>"></script>
<script>
if (window.medlinkGeo) {
  window.medlinkGeo.initPatientsMap({
    mapId: 'bo-demandes-map',
    patients: <?= json_encode($boDemandesGeo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
  });
}
</script>

<script>
(function() {
  const searchTop = document.getElementById('vx-table-search');
  const searchCard = document.getElementById('bo-cards-search');
  const filterBtns = document.querySelectorAll('.vx-filter-btn');
  const rows = Array.from(document.querySelectorAll('#vx-table-body .bo-dem-card[data-status]'));
  rows.forEach((row) => {
    row.addEventListener('click', (e) => {
      if (e.target.closest('a, button, input, select, form, details, summary')) return;
      const href = row.getAttribute('data-href');
      if (href) window.location.href = href;
    });
  });
  let activeStatus = 'all';

  function applyFilters() {
    const q = ((searchCard && searchCard.value) || (searchTop && searchTop.value) || '').trim().toLowerCase();
    rows.forEach((row) => {
      const st = row.getAttribute('data-status');
      const matchStatus = activeStatus === 'all' || st === activeStatus;
      const matchSearch = !q || row.textContent.toLowerCase().includes(q);
      row.style.display = (matchStatus && matchSearch) ? '' : 'none';
    });
  }

  filterBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      filterBtns.forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      activeStatus = btn.getAttribute('data-status') || 'all';
      applyFilters();
    });
  });

  if (searchCard) {
    searchCard.addEventListener('input', () => {
      if (searchTop) searchTop.value = searchCard.value;
      applyFilters();
    });
  }
  if (searchTop) {
    searchTop.addEventListener('input', () => {
      if (searchCard) searchCard.value = searchTop.value;
      applyFilters();
    });
  }

  const bellBtn = document.getElementById('vx-pending-bell');
  if (bellBtn) {
    bellBtn.addEventListener('click', (e) => {
      const pendingBtn = document.querySelector('.vx-filter-btn[data-status="En attente"]');
      const tableEl = document.getElementById('vx-demandes-table');
      if (pendingBtn && tableEl) {
        e.preventDefault();
        pendingBtn.click();
        tableEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  }
})();
</script>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
