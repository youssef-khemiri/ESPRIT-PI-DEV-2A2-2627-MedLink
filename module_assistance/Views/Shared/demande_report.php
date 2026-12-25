<?php
$total = count($demandes);
$urg = 0;
$statuses = ['En attente' => 0, 'En cours' => 0, 'Traitée' => 0, 'Refusée' => 0];
$byType = [];
foreach ($demandes as $d) {
    if (($d['priorite'] ?? '') === 'Élevé') $urg++;
    $st = $d['statut'] ?? 'En attente';
    if (isset($statuses[$st])) $statuses[$st]++;
    $tp = $d['type_assistance'] ?? 'Autre';
    $byType[$tp] = ($byType[$tp] ?? 0) + 1;
}
arsort($byType);
$reportMonth = $reportMonth ?? '';
$reportTitle = $reportMonth !== '' ? 'Rapport mensuel — ' . $reportMonth : 'Rapport des demandes d\'assistance';
$excelUrl = BASE_URL . '/index.php?url=admin&action=exportExcel' . ($reportMonth !== '' ? '&month=' . urlencode($reportMonth) : '');
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>MEDLINK · Rapport des demandes d'assistance</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 28px;
      font-family: 'Segoe UI', Arial, sans-serif;
      color: #173B3F;
      background: #F5F1E9;
      font-size: 13px;
    }
    .report-sheet {
      max-width: 1000px;
      margin: 0 auto;
      background: #FFFFFF;
      border: 1px solid rgba(23, 59, 63, 0.11);
      border-radius: 14px;
      padding: 28px 32px;
    }
    .report-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 2px solid #173B3F;
      padding-bottom: 14px;
      margin-bottom: 20px;
      gap: 12px;
      flex-wrap: wrap;
    }
    .report-brand {
      font-size: 20px;
      font-weight: 800;
      color: #173B3F;
    }
    .report-brand span { color: #C58B65; }
    .report-meta { color: #526163; font-size: 12px; text-align: right; }
    .report-kpis {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 10px;
      margin-bottom: 20px;
    }
    .kpi-box {
      background: #F5F1E9;
      border-radius: 8px;
      padding: 10px 12px;
      text-align: center;
    }
    .kpi-box b { display: block; font-size: 18px; color: #173B3F; }
    .kpi-box span { font-size: 11px; color: #526163; }
    table { width: 100%; border-collapse: collapse; }
    th, td {
      text-align: left;
      padding: 9px 10px;
      border-bottom: 1px solid rgba(23, 59, 63, 0.11);
      font-size: 12px;
      vertical-align: top;
    }
    th { background: #173B3F; color: #FFFFFF; font-size: 11px; text-transform: uppercase; }
    .pill {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      background: #F5F1E9;
      color: #173B3F;
    }
    .pill.urg { background: #FFF0F0; color: #963B3B; }
    .toolbar {
      max-width: 1000px;
      margin: 0 auto 14px;
      display: flex;
      gap: 10px;
      justify-content: flex-end;
    }
    .btn {
      border: none;
      border-radius: 8px;
      padding: 10px 16px;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }
    .btn-coral { background: #C58B65; color: #FFFFFF; }
    .btn-dark { background: #173B3F; color: #FFFFFF; }
    @media print {
      body { background: #FFFFFF; padding: 0; }
      .toolbar { display: none !important; }
      .report-sheet { border: none; border-radius: 0; padding: 0; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <button class="btn btn-coral" onclick="window.print()">Enregistrer en PDF / Imprimer</button>
    <a class="btn btn-dark" href="<?= htmlspecialchars($excelUrl) ?>">Exporter Excel (.xls)</a>
    <a class="btn btn-dark" href="<?= BASE_URL ?>/index.php?entity=demande&action=downloadReport">Télécharger CSV</a>
    <a class="btn btn-dark" href="<?= BASE_URL ?>/index.php?url=admin" onclick="if (window.history.length > 1) { history.back(); return false; }">← Retour</a>
  </div>

  <div class="report-sheet">
    <div class="report-top">
      <div style="display:flex;align-items:center;gap:12px;">
        <img src="<?= BASE_URL ?>/Views/assets/img/medlink-logo.png" alt="MEDLINK" style="height:44px;width:auto;object-fit:contain;">
        <div class="report-brand"><?= htmlspecialchars($reportTitle) ?></div>
      </div>
        <div>
          <div class="report-brand">Rapport des demandes d'assistance</div>
          <div style="color:#526163;font-size:12px;margin-top:4px;">Synthèse officielle des dossiers patients et demandes</div>
        </div>
      </div>
      <div class="report-meta">
        Généré le <?= date('d/m/Y à H:i') ?>
      </div>
    </div>

    <div class="report-kpis">
      <div class="kpi-box"><b><?= $total ?></b><span>Total demandes</span></div>
      <div class="kpi-box"><b><?= $urg ?></b><span>Urgences</span></div>
      <div class="kpi-box"><b><?= $statuses['En attente'] ?></b><span>En attente</span></div>
      <div class="kpi-box"><b><?= $statuses['En cours'] ?></b><span>En cours</span></div>
      <div class="kpi-box"><b><?= $statuses['Traitée'] ?></b><span>Traitées</span></div>
    </div>

    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Patient</th>
          <th>Type</th>
          <th>Date</th>
          <th>Localisation</th>
          <th>Priorité</th>
          <th>Statut</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($demandes as $d):
          $repDetails = DemandeAssistance::formatDetails($d);
        ?>
        <tr>
          <td>MED-<?= str_pad((string)$d['iddemande'], 5, '0', STR_PAD_LEFT) ?></td>
          <td><?= htmlspecialchars(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? '')) ?></td>
          <td>
            <strong><?= htmlspecialchars($d['type_assistance']) ?></strong>
            <?php if (!empty($repDetails)): ?>
              <div style="margin-top:4px;font-size:11px;color:#526163;line-height:1.4;">
                <?php foreach ($repDetails as $rd): ?>
                  <div><?= htmlspecialchars($rd['label']) ?> : <b><?= htmlspecialchars($rd['value']) ?></b></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($d['date_demande']) ?></td>
          <td><?= htmlspecialchars($d['localisation']) ?></td>
          <td><span class="pill <?= ($d['priorite'] ?? '') === 'Élevé' ? 'urg' : '' ?>"><?= htmlspecialchars($d['priorite']) ?></span></td>
          <td><?= htmlspecialchars($d['statut']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$demandes): ?>
        <tr><td colspan="7" style="text-align:center;color:#526163;padding:20px;">Aucune demande enregistrée.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
