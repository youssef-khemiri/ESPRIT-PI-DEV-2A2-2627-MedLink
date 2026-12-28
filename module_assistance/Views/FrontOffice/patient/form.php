
<?php
require __DIR__ . '/../../Shared/header.php';

$mapJsVer = @filemtime(__DIR__ . '/../../assets/js/tunisia-map.js') ?: 1;

$initials = $patient
    ? mb_strtoupper(
        mb_substr($patient['prenom'], 0, 1, 'UTF-8') .
        mb_substr($patient['nom'], 0, 1, 'UTF-8'),
        'UTF-8'
    )
    : '＋';

$assetsUrl = BASE_URL . '/module_assistance/Views/assets';
$assistanceUrl = BASE_URL . '/views/FrontOffice/assistance.php';

$photoUrl = !empty($patient['photo'])
    ? BASE_URL . '/module_assistance/uploads/patients/' . rawurlencode($patient['photo'])
    : '';
?>

<div class="module-title">
  <div>
    <span class="eyebrow"><?= htmlspecialchars(__('pat_form_eyebrow')) ?></span>
    <h1><?= htmlspecialchars($patient ? __('pat_form_edit_title') : __('pat_form_create_title')) ?></h1>
    <p><?= htmlspecialchars(__('pat_form_sub')) ?></p>
  </div>
</div>

<form method="post" enctype="multipart/form-data" class="aesthetic-form" onsubmit="return checkPhones(this)">
  <div class="form-hero">
    <div class="form-hero-ico">♙</div>
    <div>
      <h2><?= htmlspecialchars($patient ? ($patient['prenom'].' '.$patient['nom']) : __('pat_hero_new')) ?></h2>
      <p><?= htmlspecialchars(__('pat_hero_sub')) ?></p>
    </div>
  </div>

  <section class="form-section">
    <h3 class="form-section-title"><span class="step">1</span> <?= htmlspecialchars(__('pat_step_1')) ?></h3>
    <div class="avatar-uploader">
      <div class="avatar-preview" id="avatarPreview">
        <?php if ($photoUrl): ?>
          <img src="<?= htmlspecialchars($photoUrl) ?>" alt="Photo">
        <?php else: ?>
          <span id="avatarInitials"><?= htmlspecialchars($initials) ?></span>
        <?php endif; ?>
      </div>

      <div class="avatar-actions">
        <label class="module-btn module-btn-light" for="photoInput" style="cursor:pointer;">
          <?= htmlspecialchars(__('pat_choose_photo')) ?>
        </label>
        <input type="file" id="photoInput" name="photo" accept="image/jpeg,image/png,image/webp">
        <small class="hint" style="margin:0;"><?= htmlspecialchars(__('pat_photo_hint')) ?></small>

        <?php if ($photoUrl): ?>
          <label class="avatar-remove">
            <input type="checkbox" name="remove_photo" value="1" id="removePhoto">
            <?= htmlspecialchars(__('pat_remove_photo')) ?>
          </label>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section class="form-section">
    <h3 class="form-section-title"><span class="step">2</span> <?= htmlspecialchars(__('pat_step_2')) ?></h3>
    <div class="form-grid">
      <label class="field has-ico">
        <span class="field-label"><?= htmlspecialchars(__('pat_nom')) ?> <em>*</em></span>
        <span class="ico">👤</span>
        <input name="nom" required placeholder="Ben Salah" value="<?= htmlspecialchars($patient['nom'] ?? '') ?>">
      </label>

      <label class="field has-ico">
        <span class="field-label"><?= htmlspecialchars(__('pat_prenom')) ?> <em>*</em></span>
        <span class="ico">👤</span>
        <input name="prenom" required placeholder="Amine" value="<?= htmlspecialchars($patient['prenom'] ?? '') ?>">
      </label>

      <label class="field has-ico wide">
        <span class="field-label"><?= htmlspecialchars(__('pat_dob')) ?> <em>*</em></span>
        <span class="ico">🎂</span>
        <input type="date" name="date_naissance" required value="<?= htmlspecialchars($patient['date_naissance'] ?? '') ?>">
      </label>
    </div>
  </section>

  <section class="form-section">
    <h3 class="form-section-title"><span class="step">3</span> <?= htmlspecialchars(__('pat_step_3')) ?></h3>
    <div class="form-grid">
      <label class="field has-ico">
        <span class="field-label"><?= htmlspecialchars(__('pat_tel_lbl')) ?> <em>*</em></span>
        <span class="ico">📞</span>
        <input name="tel" type="tel" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" minlength="8" required placeholder="12345678" value="<?= htmlspecialchars($patient['tel'] ?? '') ?>">
      </label>

      <label class="field has-ico">
        <span class="field-label"><?= htmlspecialchars(__('pat_urg_lbl')) ?> <em>*</em></span>
        <span class="ico">🚨</span>
        <input name="contact_urgence" type="tel" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" minlength="8" required placeholder="87654321" value="<?= htmlspecialchars($patient['contact_urgence'] ?? '') ?>">
      </label>
    </div>
  </section>

  <section class="form-section">
    <h3 class="form-section-title"><span class="step">4</span> <?= htmlspecialchars(__('pat_step_4')) ?></h3>

    <input type="hidden" name="lat" id="patient_lat" value="<?= htmlspecialchars((string)($patient['lat'] ?? '')) ?>">
    <input type="hidden" name="lon" id="patient_lon" value="<?= htmlspecialchars((string)($patient['lon'] ?? '')) ?>">

    <div class="map-search">
      <input
        id="patient_address"
        name="adresse"
        required
        placeholder="<?= htmlspecialchars(__('map_search_ph')) ?>"
        value="<?= htmlspecialchars($patient['adresse'] ?? '') ?>"
        style="border:1.5px solid #E3E7E8;border-radius:12px;padding:13px 14px;background:#FBFBF9;"
      >

      <button class="module-btn module-btn-coral" type="button" id="patientSearchMap">
        <?= htmlspecialchars(__('btn_search')) ?>
      </button>

      <button class="module-btn module-btn-light" type="button" id="patientLocate">
        <?= htmlspecialchars(__('btn_my_pos')) ?>
      </button>
    </div>

    <div id="patient-map" style="height:320px;min-height:320px;margin-top:12px;border-radius:14px;border:1px solid #D8DFE0;background:#e7eef0;z-index:1;"></div>

    <small class="hint" id="patient-coords-hint">
      <?= htmlspecialchars(__('map_hint')) ?>
    </small>
  </section>

  <div class="form-actions">
    <a class="module-btn module-btn-light" href="<?= htmlspecialchars($assistanceUrl . '?entity=patient') ?>">
      <?= htmlspecialchars(__('btn_cancel')) ?>
    </a>

    <button class="module-btn module-btn-coral" type="submit">
      <?= htmlspecialchars(__('btn_save')) ?>
    </button>
  </div>
</form>

<script src="<?= htmlspecialchars($assetsUrl . '/js/tunisia-map.js') ?>?v=<?= (int)$mapJsVer ?>"></script>

<script>
function checkPhones(f) {
  for (const x of ['tel', 'contact_urgence']) {
    if (!/^\d{8}$/.test(f[x].value)) {
      alert('Numéro: 8 chiffres exacts, sans lettres.');
      f[x].focus();
      return false;
    }
  }

  const ph = f.photo.files[0];

  if (ph && ph.size > 3 * 1024 * 1024) {
    alert('La photo ne doit pas dépasser 3 Mo.');
    return false;
  }

  return true;
}

// Aperçu instantané de la photo de profil
(function() {
  const input = document.getElementById('photoInput');
  const box = document.getElementById('avatarPreview');
  const rm = document.getElementById('removePhoto');

  if (!input || !box) return;

  input.addEventListener('change', function() {
    const f = input.files[0];
    if (!f) return;

    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) {
      alert('Format non supporté (JPG, PNG, WEBP).');
      input.value = '';
      return;
    }

    if (f.size > 3 * 1024 * 1024) {
      alert('La photo ne doit pas dépasser 3 Mo.');
      input.value = '';
      return;
    }

    const reader = new FileReader();

    reader.onload = e => {
      box.innerHTML = '';

      const img = document.createElement('img');
      img.src = e.target.result;
      img.alt = 'Aperçu';

      box.appendChild(img);

      if (rm) rm.checked = false;
    };

    reader.readAsDataURL(f);
  });
})();

if (typeof initMedlinkMap === 'function') {
  initMedlinkMap({
    mapId: 'patient-map',
    addressId: 'patient_address',
    latId: 'patient_lat',
    lonId: 'patient_lon',
    searchBtnId: 'patientSearchMap',
    locateBtnId: 'patientLocate',
    hintId: 'patient-coords-hint',
    geocodeUrl: <?= json_encode($assistanceUrl . '?entity=demande&action=geocode') ?>
  });
}
</script>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
