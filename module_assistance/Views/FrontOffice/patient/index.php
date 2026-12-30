<?php
require __DIR__ . '/../../Shared/header.php';
$assistanceUrl = BASE_URL . '/views/FrontOffice/assistance.php';
$patientCreateUrl = $assistanceUrl . '?entity=patient&action=create';
?>

<div class="module-title">
  <div>
    <span class="eyebrow"><?= htmlspecialchars(__('fo_pat_eyebrow')) ?></span>
    <h1><?= htmlspecialchars(__('fo_pat_title')) ?></h1>
    <p><?= htmlspecialchars(__('fo_pat_sub')) ?></p>
  </div>

  <a class="module-btn module-btn-coral" href="<?= htmlspecialchars($patientCreateUrl) ?>">
    ＋ <?= htmlspecialchars(__('card_patient_btn')) ?>
  </a>
</div>

<?php if ($patients): ?>

<div class="fo-toolbar">
  <span class="module-status neutral">
    <?= count($patients) ?> <?= htmlspecialchars(__('pat_count_label')) ?>
  </span>

  <input
    type="search"
    id="fo-patient-search"
    class="fo-search-input"
    placeholder="<?= htmlspecialchars(__('search_patient_ph')) ?>"
    aria-label="<?= htmlspecialchars(__('admin_search')) ?>"
  >
</div>

<div class="fo-cards-grid" id="fo-patient-cards">
  <?php foreach ($patients as $p): ?>
  <article class="fo-item-card fo-patient-card">

    <div class="fo-patient-top">
      <?php if (!empty($p['photo'])): ?>
        <img
          class="pt-avatar"
          src="<?= BASE_URL ?>/module_assistance/uploads/patients/<?= rawurlencode($p['photo']) ?>"
          alt=""
        >
      <?php else: ?>
        <span class="pt-avatar">
          <?= htmlspecialchars(
            mb_strtoupper(
              mb_substr($p['prenom'], 0, 1, 'UTF-8') .
              mb_substr($p['nom'], 0, 1, 'UTF-8'),
              'UTF-8'
            )
          ) ?>
        </span>
      <?php endif; ?>

      <div>
        <h3><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></h3>
        <span class="fo-patient-id">
          <?= htmlspecialchars(__('lbl_folder')) ?> #<?= (int)$p['idpatient'] ?>
        </span>
      </div>
    </div>

    <div class="fo-item-meta">
      <div>
        <span><?= htmlspecialchars(__('lbl_birth')) ?></span>
        <strong><?= htmlspecialchars($p['date_naissance']) ?></strong>
      </div>

      <div>
        <span><?= htmlspecialchars(__('lbl_phone')) ?></span>
        <strong><?= htmlspecialchars($p['tel']) ?></strong>
      </div>

      <?php if (!empty($p['contact_urgence'])): ?>
        <div>
          <span><?= htmlspecialchars(__('lbl_emergency')) ?></span>
          <strong><?= htmlspecialchars($p['contact_urgence']) ?></strong>
        </div>
      <?php endif; ?>
    </div>

    <div class="fo-item-actions actions">

      <a class="small"
         href="<?= htmlspecialchars($assistanceUrl . '?entity=patient&action=show&id=' . (int)$p['idpatient']) ?>">
        <?= htmlspecialchars(__('btn_view')) ?>
      </a>

      <a class="small"
         href="<?= htmlspecialchars($assistanceUrl . '?entity=patient&action=update&id=' . (int)$p['idpatient']) ?>">
        <?= htmlspecialchars(__('btn_edit')) ?>
      </a>

      <a class="small" href="<?= htmlspecialchars($assistanceUrl . '?entity=patient&action=fiche&id=' . (int)$p['idpatient']) ?>"><?= htmlspecialchars(__('export_pdf')) ?></a>
      <form
        method="post"
        action="<?= htmlspecialchars($assistanceUrl . '?entity=patient&action=delete&id=' . (int)$p['idpatient']) ?>"
        onsubmit="return confirm(<?= htmlspecialchars(json_encode(__('confirm_del_patient')), ENT_QUOTES, 'UTF-8') ?>)"
      >
        <button class="small danger" type="submit">
          <?= htmlspecialchars(__('btn_delete')) ?>
        </button>
      </form>

    </div>
  </article>
  <?php endforeach; ?>
</div>

<script>
(function () {
  const search = document.getElementById('fo-patient-search');
  const cards = Array.from(
    document.querySelectorAll('#fo-patient-cards .fo-item-card')
  );

  if (!search) return;

  search.addEventListener('input', () => {
    const q = search.value.trim().toLowerCase();

    cards.forEach((card) => {
      card.style.display =
        (!q || card.textContent.toLowerCase().includes(q)) ? '' : 'none';
    });
  });
})();
</script>

<?php else: ?>

<div class="module-card fo-empty-card">
  <p><?= htmlspecialchars(__('empty_patients')) ?></p>

  <a class="module-btn module-btn-coral" href="<?= htmlspecialchars($patientCreateUrl) ?>">
    ＋ <?= htmlspecialchars(__('card_patient_btn')) ?>
  </a>
</div>

<?php endif; ?>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>