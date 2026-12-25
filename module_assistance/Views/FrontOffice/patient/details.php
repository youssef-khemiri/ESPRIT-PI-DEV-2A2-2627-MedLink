<?php require __DIR__.'/../../Shared/header.php'; ?>
<div class="module-title">
  <div>
    <span class="eyebrow"><?= htmlspecialchars(__('pat_det_title')) ?></span>
    <h1><?= htmlspecialchars(__('pat_det_title')) ?></h1>
    <p><?= htmlspecialchars(__('pat_det_sub')) ?></p>
  </div>
</div>

<div class="module-panel details">
  <div class="pt-profile-head">
    <?php if (!empty($patient['photo'])): ?>
      <img class="pt-avatar lg" src="<?= BASE_URL ?>/uploads/patients/<?= rawurlencode($patient['photo']) ?>" alt="Photo">
    <?php else: ?>
      <span class="pt-avatar lg"><?= htmlspecialchars(mb_strtoupper(mb_substr($patient['prenom'],0,1,'UTF-8').mb_substr($patient['nom'],0,1,'UTF-8'),'UTF-8')) ?></span>
    <?php endif; ?>
    <h2><?= htmlspecialchars($patient['prenom'].' '.$patient['nom']) ?></h2>
  </div>
  <p><b><?= htmlspecialchars(__('pat_det_fullname')) ?></b> <?= htmlspecialchars($patient['prenom'].' '.$patient['nom']) ?></p>
  <p><b><?= htmlspecialchars(__('pat_dob')) ?></b> <?= htmlspecialchars($patient['date_naissance']) ?></p>
  <p><b><?= htmlspecialchars(__('th_phone')) ?></b> <?= htmlspecialchars($patient['tel']) ?></p>
  <p><b><?= htmlspecialchars(__('th_address')) ?></b> <?= htmlspecialchars($patient['adresse']) ?></p>
  <p><b><?= htmlspecialchars(__('th_emergency')) ?></b> <?= htmlspecialchars($patient['contact_urgence']) ?></p>
  <div style="margin-top:18px;">
    <h3 style="margin:0 0 8px;font-size:15px;color:#173B3F;"><?= htmlspecialchars(__('geo_patient_map_title')) ?></h3>
    <div id="patient-detail-map" class="geo-map-box" style="height:280px;min-height:260px;"></div>
  </div>
  <div class="form-actions" style="margin-top:20px;">
    <a class="module-btn module-btn-coral" href="<?= BASE_URL ?>/index.php?entity=patient&action=update&id=<?= $patient['idpatient'] ?>"><?= htmlspecialchars(__('btn_edit')) ?></a>
    <a class="module-btn module-btn-light" href="<?= BASE_URL ?>/index.php?entity=patient"><?= htmlspecialchars(__('pat_det_back')) ?></a>
  </div>
</div>
<script src="<?= BASE_URL ?>/Views/assets/js/tunisia-map.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/tunisia-map.js') ?: 1 ?>"></script>
<script>
if (window.medlinkGeo) {
  window.medlinkGeo.initReadOnlyMap({
    mapId: 'patient-detail-map',
    lat: <?= json_encode($patient['lat'] ?? null) ?>,
    lon: json_encode($patient['lon'] ?? null) ?>,
    adresse: <?= json_encode($patient['adresse'] ?? '') ?>,
    popupHtml: <?= json_encode('<strong>' . htmlspecialchars($patient['prenom'] . ' ' . $patient['nom']) . '</strong><br>' . htmlspecialchars($patient['adresse'] ?? '')) ?>
  });
}
</script>
<?php require __DIR__.'/../../Shared/footer.php'; ?>
