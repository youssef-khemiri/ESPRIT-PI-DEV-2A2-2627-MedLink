
<?php
require __DIR__ . '/../../Shared/header.php';

$assistanceUrl = BASE_URL . '/views/FrontOffice/assistance.php';
?>

<div class="module-title">
  <div>
    <span class="eyebrow"><?= htmlspecialchars(__('fo_dem_eyebrow')) ?></span>
    <h1><?= htmlspecialchars(__('fo_dem_title')) ?></h1>
    <p><?= htmlspecialchars(__('fo_dem_sub')) ?></p>
  </div>

  <div class="hero-actions">
    <a class="module-btn module-btn-light"
       href="<?= htmlspecialchars($assistanceUrl . '?entity=demande&action=exportPdf') ?>"
       target="_blank">
      <?= htmlspecialchars(__('export_pdf')) ?>
    </a>

    <a class="module-btn"
       href="<?= htmlspecialchars($assistanceUrl . '?entity=demande&action=downloadReport') ?>">
      <?= htmlspecialchars(__('download_report')) ?>
    </a>

    <a class="module-btn module-btn-coral"
       href="<?= htmlspecialchars($assistanceUrl . '?entity=demande&action=create') ?>">
      ＋ <?= htmlspecialchars(__('card_demande_btn')) ?>
    </a>
  </div>
</div>

<?php if ($demandes): ?>

<div class="fo-toolbar">
  <div class="fo-filter-pills" id="fo-demande-filters">
    <button type="button" class="fo-filter-pill active" data-status="all">
      <?= htmlspecialchars(__('filter_all')) ?> (<?= count($demandes) ?>)
    </button>

    <button type="button" class="fo-filter-pill" data-status="En attente">
      <?= htmlspecialchars(__('st_pending')) ?>
    </button>

    <button type="button" class="fo-filter-pill" data-status="En cours">
      <?= htmlspecialchars(__('st_in_progress')) ?>
    </button>

    <button type="button" class="fo-filter-pill" data-status="Traitée">
      <?= htmlspecialchars(__('st_done')) ?>
    </button>

    <button type="button" class="fo-filter-pill" data-status="Refusée">
      <?= htmlspecialchars(__('st_refused')) ?>
    </button>
  </div>

  <input
    type="search"
    id="fo-demande-search"
    class="fo-search-input"
    placeholder="<?= htmlspecialchars(__('search_demande_ph')) ?>"
    aria-label="<?= htmlspecialchars(__('admin_search')) ?>"
  >
</div>

<div class="fo-cards-grid" id="fo-demande-cards">

  <?php foreach ($demandes as $d):

    $st = $d['statut'] ?? 'En attente';

    $stClass = $st === 'Traitée'
      ? 'success'
      : ($st === 'Refusée' ? 'alert' : 'pending');

    $prio = $d['priorite'] ?? 'Faible';

    $prioClass = $prio === 'Élevé'
      ? 'alert'
      : ($prio === 'Moyen' ? 'pending' : 'neutral');

    $trackingCode = 'MED-' . str_pad(
      (string)$d['iddemande'],
      5,
      '0',
      STR_PAD_LEFT
    );
  ?>

  <article
    class="fo-item-card"
    data-status="<?= htmlspecialchars($st) ?>"
    data-id="<?= (int)$d['iddemande'] ?>"
  >

    <div class="fo-item-top">
      <span class="module-status neutral">
        <?= htmlspecialchars($trackingCode) ?>
      </span>

      <span class="module-status <?= htmlspecialchars($stClass) ?>">
        <?= htmlspecialchars(__v($st)) ?>
      </span>
    </div>

    <div class="fo-item-head">
      <h3><?= htmlspecialchars(__v($d['type_assistance'])) ?></h3>

      <span class="module-status <?= htmlspecialchars($prioClass) ?>">
        <?= htmlspecialchars(__v($prio)) ?>
      </span>
    </div>

    <div class="fo-item-meta">

      <div>
        <span><?= htmlspecialchars(__('lbl_patient')) ?></span>
        <strong><?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']) ?></strong>
      </div>

      <div>
        <span><?= htmlspecialchars(__('lbl_date')) ?></span>
        <strong><?= htmlspecialchars($d['date_demande']) ?></strong>
      </div>

      <?php if (!empty($d['localisation'])): ?>
        <div>
          <span><?= htmlspecialchars(__('lbl_location')) ?></span>
          <strong><?= htmlspecialchars($d['localisation']) ?></strong>
        </div>
      <?php endif; ?>

      <?php
        $cardDetails = DemandeAssistance::formatDetails($d);
      ?>

      <?php if (!empty($cardDetails)): ?>
        <div>
          <span>Détails</span>
          <strong><?= count($cardDetails) ?> champ(s) renseigné(s)</strong>
        </div>
      <?php endif; ?>

      <?php
        $wf = $syncMap[(int)$d['iddemande']]['workflow_status'] ?? '';
      ?>

      <?php if ($wf !== ''): ?>
        <div>
          <span>Orientation IA</span>
          <strong><?= htmlspecialchars($wf) ?></strong>
        </div>
      <?php endif; ?>

    </div>

    <div class="fo-item-actions actions">

      <a class="small"
         href="<?= htmlspecialchars($assistanceUrl . '?entity=demande&action=show&id=' . (int)$d['iddemande']) ?>">
        <?= htmlspecialchars(__('btn_details')) ?>
      </a>

      <a class="small"
         href="<?= htmlspecialchars($assistanceUrl . '?entity=demande&action=update&id=' . (int)$d['iddemande']) ?>">
        <?= htmlspecialchars(__('btn_edit')) ?>
      </a>

      <form
        method="post"
        action="<?= htmlspecialchars($assistanceUrl . '?entity=demande&action=delete&id=' . (int)$d['iddemande']) ?>"
        onsubmit="return confirm(<?= htmlspecialchars(json_encode(__('confirm_del_demande')), ENT_QUOTES, 'UTF-8') ?>)"
      >
        <button class="small danger" type="submit">
          <?= htmlspecialchars(__('btn_delete')) ?>
        </button>
      </form>

    </div>

  </article>

  <?php endforeach; ?>

</div>

<?php
$foDemandesGeo = [];
foreach ($demandes as $d) {
    $foDemandesGeo[] = [
        'name' => trim(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? '')),
        'adresse' => (string)($d['localisation'] ?? ''),
        'tel' => (string)($d['type_assistance'] ?? ''),
        'lat' => $d['lat'] ?? null,
        'lon' => $d['lon'] ?? null,
        'url' => $assistanceUrl . '?entity=demande&action=show&id=' . (int)$d['iddemande'],
    ];
}
?>
<section class="geo-panel" style="margin-top:22px;">
  <div class="geo-panel-head">
    <h3>🗺️ <?= htmlspecialchars(__('geo_all_tunisia_demandes')) ?></h3>
    <span class="geo-panel-sub"><?= htmlspecialchars(__('geo_tunisia_sub')) ?></span>
  </div>
  <div id="fo-demandes-map" class="geo-map-box"></div>
</section>
<script src="<?= BASE_URL ?>/module_assistance/Views/assets/js/tunisia-map.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/tunisia-map.js') ?: 1 ?>"></script>
<script>
if (window.medlinkGeo) {
  window.medlinkGeo.initPatientsMap({
    mapId: 'fo-demandes-map',
    patients: <?= json_encode($foDemandesGeo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
  });
}
</script>

<script>
(function () {
  const pills = document.querySelectorAll('#fo-demande-filters .fo-filter-pill');
  const search = document.getElementById('fo-demande-search');
  const cards = Array.from(document.querySelectorAll('#fo-demande-cards .fo-item-card'));

  let activeStatus = 'all';

  function apply() {
    const q = (search ? search.value : '').trim().toLowerCase();

    cards.forEach((card) => {
      const st = card.getAttribute('data-status') || '';

      const okSt = activeStatus === 'all' || st === activeStatus;
      const okQ = !q || card.textContent.toLowerCase().includes(q);

      card.style.display = (okSt && okQ) ? '' : 'none';
    });
  }

  pills.forEach((btn) => {
    btn.addEventListener('click', () => {
      pills.forEach((p) => p.classList.remove('active'));

      btn.classList.add('active');

      activeStatus = btn.getAttribute('data-status') || 'all';

      apply();
    });
  });

  if (search) {
    search.addEventListener('input', apply);
  }
})();
</script>

<?php else: ?>

<div class="module-card fo-empty-card">
  <p><?= htmlspecialchars(__('empty_demandes')) ?></p>

  <a class="module-btn module-btn-coral"
     href="<?= htmlspecialchars($assistanceUrl . '?entity=demande&action=create') ?>">
    <?= htmlspecialchars(__('btn_first_demande')) ?>
  </a>
</div>

<?php endif; ?>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
