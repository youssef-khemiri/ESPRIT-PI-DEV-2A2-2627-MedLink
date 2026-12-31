<?php
require __DIR__ . '/../../Shared/header.php';

$totalPatients = count($patients);
$totalDemandes = isset($demandes) ? count($demandes) : 0;
$linkedPatients = [];
if (isset($demandes)) {
    foreach ($demandes as $d) {
        $linkedPatients[(int)$d['idpatient']] = true;
    }
}
$avatarPalette = ['#233327', '#52857e', '#3e5844', '#526163', '#304e4a'];
?>

<div class="vx-grid-top">
  <div class="vx-card vx-welcome-card">
    <div class="vx-welcome-copy">
      <h3><?= htmlspecialchars(__('bo_pat_title')) ?></h3>
      <p><?= htmlspecialchars(__('bo_pat_sub')) ?></p>
      <div class="vx-welcome-value"><?= $totalPatients ?> <span><?= htmlspecialchars(__('bo_pat_unit')) ?></span></div>
      <a class="vx-btn-primary" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=patient&action=create">＋ <?= htmlspecialchars(__('card_patient_btn')) ?></a>
    </div>
    <div class="vx-medal-art" aria-hidden="true">
      <svg width="78" height="78" viewBox="0 0 80 80" fill="none">
        <circle cx="40" cy="40" r="36" fill="#52857e" opacity="0.14"/>
        <circle cx="40" cy="30" r="12" fill="#233327"/>
        <path d="M18 62c2.5-11 11.5-16 22-16s19.5 5 22 16" fill="#233327"/>
      </svg>
    </div>
  </div>

  <div class="vx-card vx-stats-card">
    <div class="vx-card-head">
      <h3><?= htmlspecialchars(__('bo_pat_overview')) ?></h3>
      <span class="vx-muted"><?= htmlspecialchars(__('bo_live_update')) ?></span>
    </div>
    <div class="vx-stats-row">
      <div class="vx-stat-item">
        <div class="vx-stat-icon vx-soft-purple">♙</div>
        <div>
          <div class="vx-stat-val"><?= $totalPatients ?></div>
          <div class="vx-stat-lbl"><?= htmlspecialchars(__('bo_pat_total')) ?></div>
        </div>
      </div>
      <div class="vx-stat-item">
        <div class="vx-stat-icon vx-soft-cyan">▤</div>
        <div>
          <div class="vx-stat-val"><?= count($linkedPatients) ?></div>
          <div class="vx-stat-lbl"><?= htmlspecialchars(__('bo_pat_with_dem')) ?></div>
        </div>
      </div>
      <div class="vx-stat-item">
        <div class="vx-stat-icon vx-soft-green">✓</div>
        <div>
          <div class="vx-stat-val"><?= $totalDemandes ?></div>
          <div class="vx-stat-lbl"><?= htmlspecialchars(__('bo_pat_linked_dem')) ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="vx-card vx-table-card">
  <div class="vx-table-head">
    <div>
      <h3><?= htmlspecialchars(__('bo_pat_list')) ?></h3>
      <span class="vx-muted"><?= htmlspecialchars(__('bo_pat_del_warn')) ?></span>
    </div>
    <a class="vx-btn-primary" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande"><?= htmlspecialchars(__('bo_see_demandes')) ?></a>
  </div>

  <div class="vx-table-wrap">
    <table class="vx-table">
      <thead>
        <tr>
          <th><?= htmlspecialchars(__('th_patient')) ?></th>
          <th><?= htmlspecialchars(__('th_phone')) ?></th>
          <th><?= htmlspecialchars(__('th_emergency')) ?></th>
          <th><?= htmlspecialchars(__('th_address')) ?></th>
          <th><?= htmlspecialchars(__('th_action')) ?></th>
        </tr>
      </thead>
      <tbody id="vx-table-body">
        <?php foreach ($patients as $idx => $p):
          $initials = mb_strtoupper(mb_substr($p['prenom'], 0, 1, 'UTF-8') . mb_substr($p['nom'], 0, 1, 'UTF-8'), 'UTF-8');
          $bg = $avatarPalette[$idx % count($avatarPalette)];
        ?>
        <tr data-row="patient">
          <td>
            <div class="vx-cell-user">
              <?php if (!empty($p['photo'])): ?>
                <img class="vx-row-avatar" src="<?= BASE_URL ?>/uploads/patients/<?= rawurlencode($p['photo']) ?>" alt="">
              <?php else: ?>
                <div class="vx-row-avatar" style="background-color: <?= $bg ?>1f; color: <?= $bg ?>"><?= htmlspecialchars($initials) ?></div>
              <?php endif; ?>
              <div>
                <div class="vx-row-name"><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></div>
                <div class="vx-row-sub">#<?= (int)$p['idpatient'] ?> · <?= htmlspecialchars(__('bo_born_on')) ?> <?= htmlspecialchars($p['date_naissance']) ?></div>
              </div>
            </div>
          </td>
          <td><span class="vx-pill vx-pill-purple"><?= htmlspecialchars($p['tel']) ?></span></td>
          <td><span class="vx-pill vx-pill-danger"><?= htmlspecialchars($p['contact_urgence']) ?></span></td>
          <td><?= htmlspecialchars($p['adresse']) ?></td>
          <td>
            <div class="actions">
              <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=patient&action=update&id=<?= $p['idpatient'] ?>"><?= htmlspecialchars(__('btn_edit')) ?></a>
              <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=patient&action=fiche&id=<?= (int)$p['idpatient'] ?>"><?= htmlspecialchars(__('export_pdf')) ?></a>
              <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=patient&action=delete&id=<?= $p['idpatient'] ?>" onsubmit="return confirm(<?= json_encode(__('confirm_del_patient')) ?>)">
                <button class="vx-btn-sm vx-btn-danger" type="submit"><?= htmlspecialchars(__('btn_delete')) ?></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$patients): ?>
        <tr><td colspan="5" class="empty"><?= htmlspecialchars(__('bo_empty_patients')) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$boPatientsGeo = [];
$boPatBase = BASE_URL . '/views/BackOffice/assistance.php';
foreach ($patients as $p) {
    $boPatientsGeo[] = [
        'name' => trim(($p['prenom'] ?? '') . ' ' . ($p['nom'] ?? '')),
        'adresse' => (string)($p['adresse'] ?? ''),
        'tel' => (string)($p['telephone'] ?? ''),
        'lat' => $p['lat'] ?? null,
        'lon' => $p['lon'] ?? null,
        'url' => $boPatBase . '?entity=patient&action=update&id=' . (int)$p['idpatient'],
    ];
}
?>
<div class="geo-panel">
  <div class="geo-panel-head">
    <h3>🗺️ <?= htmlspecialchars(__('geo_all_tunisia_patients')) ?></h3>
    <span class="geo-panel-sub"><?= htmlspecialchars(__('geo_tunisia_sub')) ?></span>
  </div>
  <div id="bo-patients-map" class="geo-map-box"></div>
</div>
<script src="<?= BASE_URL ?>/module_assistance/Views/assets/js/tunisia-map.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/tunisia-map.js') ?: 1 ?>"></script>
<script>
if (window.medlinkGeo) {
  window.medlinkGeo.initPatientsMap({
    mapId: 'bo-patients-map',
    patients: <?= json_encode($boPatientsGeo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
  });
}
</script>

<script>
(function() {
  const searchInput = document.getElementById('vx-table-search');
  const rows = Array.from(document.querySelectorAll('#vx-table-body tr[data-row]'));
  if (!searchInput) return;
  searchInput.addEventListener('input', () => {
    const q = searchInput.value.trim().toLowerCase();
    rows.forEach((row) => {
      row.style.display = (!q || row.textContent.toLowerCase().includes(q)) ? '' : 'none';
    });
  });
})();
</script>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
