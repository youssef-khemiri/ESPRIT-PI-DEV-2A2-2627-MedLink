<?php
$isEdit = ($mode === 'edit');
$label  = $isEdit ? t('form_edit_title') : t('form_add_title');
$hero = [
    'sub'   => t('kicker_solidarity'),
    'title' => $label,
    'desc'  => t('form_desc'),
    'crumb' => $label,
];
$formAction = $isEdit
    ? url('front', 'don', 'update', ['id' => (int)($don['id_dons'] ?? 0)])
    : url('front', 'don', 'create');

$existingPhotos = $don['photos'] ?? [];
$hasLegacyOnly  = $isEdit && !$existingPhotos && !empty($don['photo']);
?>
<?php if ($errors): ?>
    <div class="alert alert-error"><ul>
        <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="split-2">
    <div class="coral-panel">
        <h2><?= e($label) ?></h2>
        <div class="white-line"></div>
        <p><?= e(t('form_required_hint')) ?></p>

        <form class="med-form dark-panel-form" method="post" enctype="multipart/form-data"
              action="<?= e($formAction) ?>">
            <?= csrf_field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="id_dons" value="<?= (int)$don['id_dons'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="titre"><?= e(t('field_title')) ?></label>
                <input type="text" id="titre" name="titre" maxlength="150" value="<?= e($don['titre'] ?? '') ?>" required>
            </div>

            <div class="form-row">
                <div>
                    <label for="id_cat"><?= e(t('field_category')) ?></label>
                    <select id="id_cat" name="id_cat" required>
                        <option value=""><?= e(t('field_choose_cat')) ?></option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id_cat'] ?>" <?= ((int)($don['id_cat'] ?? 0) === (int)$c['id_cat']) ? 'selected' : '' ?>>
                                <?= e($c['nom_cat']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="quantite"><?= e(t('field_qty')) ?></label>
                    <input type="number" id="quantite" name="quantite" min="1" value="<?= e($don['quantite'] ?? 1) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label for="etat_produit"><?= e(t('field_etat')) ?></label>
                    <select id="etat_produit" name="etat_produit" required>
                        <?php foreach (Don::ETATS as $val => $lib): ?>
                            <option value="<?= e($val) ?>" <?= (($don['etat_produit'] ?? 'bon_etat') === $val) ? 'selected' : '' ?>>
                                <?= e(tEtat($val)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="email_donateur"><?= e(t('field_email')) ?></label>
                    <input type="email" id="email_donateur" name="email_donateur" maxlength="150"
                           placeholder="<?= e(t('field_email_ph')) ?>"
                           value="<?= e($don['email_donateur'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="urgent-check">
                    <input type="checkbox" name="urgent" value="1" <?= !empty($don['urgent']) ? 'checked' : '' ?>>
                    <span><i class="fas fa-bolt"></i> <?= e(t('field_urgent')) ?></span>
                </label>
            </div>

            <div class="form-group">
                <label for="description"><?= e(t('field_description')) ?></label>
                <input type="text" id="description" name="description" value="<?= e($don['description'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="localisation"><?= e(t('field_localisation')) ?></label>
                <div class="loc-input-row">
                    <input type="text" id="localisation" name="localisation" placeholder="<?= e(t('field_loc_ph')) ?>" value="<?= e($don['localisation'] ?? '') ?>" required>
                    <button type="button" class="btn btn-teal btn-sm" id="btn-geocode"><i class="fas fa-search-location"></i> <?= e(t('btn_show_on_map')) ?></button>
                    <button type="button" class="btn btn-ghost-white btn-sm" id="btn-gps"><i class="fas fa-crosshairs"></i> <?= e(t('btn_my_pos')) ?></button>
                </div>
            </div>

            <div class="form-group">
                <label><?= e(t('map_picker_label')) ?></label>
                <div id="don-picker-map" class="picker-map"></div>
            </div>

            <div class="form-group">
                <label for="photos"><?= e(t('field_photos')) ?></label>
                <input type="file" id="photos" name="photos[]" accept="image/*" multiple>
                <div id="photos-preview" class="photos-preview"></div>
            </div>

            <?php if ($isEdit && ($existingPhotos || $hasLegacyOnly)): ?>
                <div class="existing-gallery">
                    <span class="existing-gallery-title"><?= e(t('existing_photos_title')) ?></span>
                    <div class="existing-gallery-grid">
                        <?php if ($existingPhotos): ?>
                            <?php foreach ($existingPhotos as $gp): ?>
                                <label class="existing-photo-item">
                                    <img src="<?= e(UPLOAD_URL . $gp['fichier']) ?>" alt="Photo">
                                    <span><input type="checkbox" name="delete_photos[]" value="<?= (int)$gp['id_photo'] ?>"> <?= e(t('btn_delete')) ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php elseif ($hasLegacyOnly): ?>
                            <label class="existing-photo-item">
                                <img src="<?= e(UPLOAD_URL . $don['photo']) ?>" alt="Photo">
                                <span><input type="checkbox" name="delete_legacy_photo" value="1"> <?= e(t('btn_delete')) ?></span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn btn-teal"><?= e($isEdit ? t('btn_save') : t('btn_publish')) ?> <i class="fas fa-heart"></i></button>
                <a class="btn btn-ghost-white" href="<?= e(url('front', 'don')) ?>"><?= e(t('btn_cancel')) ?></a>
            </div>
        </form>
    </div>

    <div class="teal-panel">
        <h3><?= e(t('info_title')) ?></h3>
        <div class="coral-line"></div>
        <p><?= e(t('info_desc')) ?></p>
        <ul class="info-list">
            <li>
                <span><i class="far fa-calendar-alt"></i> <?= e(t('info_date')) ?></span>
                <strong>
                    <?php if ($isEdit && !empty($don['date_publication'])): ?>
                        <?= e(date('d/m/Y H:i', strtotime($don['date_publication']))) ?>
                    <?php else: ?>
                        <?= e(date('d/m/Y')) ?> <?= e(t('info_auto')) ?>
                    <?php endif; ?>
                </strong>
            </li>
            <li>
                <span><i class="fas fa-check-circle"></i> <?= e(t('info_status')) ?></span>
                <?php $st = ($isEdit && !empty($don['statut'])) ? $don['statut'] : 'en_attente'; ?>
                <span class="status-pill st-<?= e($st) ?>"><?= e(tStatut($st)) ?></span>
            </li>
            <li><span><i class="fas fa-user-shield"></i> <?= e(t('info_validation')) ?></span><strong><?= e(t('info_by_admin')) ?></strong></li>
            <li><span><i class="fas fa-envelope"></i> <?= e(t('info_tracking')) ?></span><strong><?= e(t('info_tracking_val')) ?></strong></li>
            <li><span><i class="fas fa-map-marked-alt"></i> <?= e(t('info_proximity')) ?></span><strong><?= e(t('info_proximity_val')) ?></strong></li>
        </ul>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var fileInput = document.getElementById('photos');
    var previewEl = document.getElementById('photos-preview');
    if (fileInput && previewEl) {
        fileInput.addEventListener('change', function () {
            previewEl.innerHTML = '';
            Array.prototype.slice.call(fileInput.files || [], 0, 6).forEach(function (file) {
                if (!file.type.startsWith('image/')) return;
                var reader = new FileReader();
                reader.onload = function (ev) {
                    var img = document.createElement('img');
                    img.src = ev.target.result;
                    img.alt = file.name;
                    previewEl.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        });
    }

    var mapEl = document.getElementById('don-picker-map');
    if (!mapEl || typeof L === 'undefined') return;

    var locInput = document.getElementById('localisation');
    var map = L.map(mapEl).setView([36.8065, 10.1815], 7);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    var marker = null;

    function setPin(lat, lng, zoom) {
        if (marker) marker.setLatLng([lat, lng]);
        else marker = L.marker([lat, lng]).addTo(map);
        if (zoom) map.setView([lat, lng], zoom);
    }

    function fillFromCoords(lat, lng) {
        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + lat + '&lon=' + lng)
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d && d.display_name && locInput) {
                    locInput.value = d.display_name.split(',').slice(0, 3).join(',').trim();
                }
            })
            .catch(function () {});
    }

    function locateText(q) {
        if (!q) return;
        fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(q))
            .then(function (r) { return r.json(); })
            .then(function (rows) {
                if (rows && rows.length) {
                    setPin(parseFloat(rows[0].lat), parseFloat(rows[0].lon), 12);
                }
            })
            .catch(function () {});
    }

    if (locInput && locInput.value.trim()) {
        locateText(locInput.value.trim());
    }

    map.on('click', function (e) {
        setPin(e.latlng.lat, e.latlng.lng);
        fillFromCoords(e.latlng.lat, e.latlng.lng);
    });

    var gpsBtn = document.getElementById('btn-gps');
    if (gpsBtn) {
        gpsBtn.addEventListener('click', function () {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition(function (pos) {
                setPin(pos.coords.latitude, pos.coords.longitude, 14);
                fillFromCoords(pos.coords.latitude, pos.coords.longitude);
            });
        });
    }

    var geoBtn = document.getElementById('btn-geocode');
    if (geoBtn) {
        geoBtn.addEventListener('click', function () {
            var q = (locInput.value || '').trim();
            if (q) locateText(q);
        });
    }
});
</script>
