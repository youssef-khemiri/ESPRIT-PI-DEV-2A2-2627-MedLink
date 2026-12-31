<?php
$isEdit  = ($mode === 'edit');
$pubType = (($don['type_publication'] ?? 'offre') === 'demande') ? 'demande' : 'offre';
$label   = $isEdit
    ? t('form_edit_title')
    : ($pubType === 'demande' ? 'Publier une demande de don' : 'Publier un don');
$hero = [
    'sub'   => $pubType === 'demande' ? t('nav_demandes') : t('nav_dons'),
    'title' => $label,
    'desc'  => $pubType === 'demande'
        ? "Complétez les étapes ci-dessous pour publier votre besoin. Après l'envoi, elle sera en attente de confirmation."
        : "Complétez les étapes ci-dessous pour publier votre don. Après l'envoi, il sera en attente de confirmation.",
];
$formAction = $isEdit
    ? url('front', 'don', 'update', ['id' => (int)($don['id_dons'] ?? 0)])
    : url('front', 'don', 'create');

$existingPhotos = $don['photos'] ?? [];
$hasLegacyOnly  = $isEdit && !$existingPhotos && !empty($don['photo']);
$activeTab      = $activeTab ?? ($isEdit ? 'mine' : 'add');

$selectedCatId = (int)($don['id_cat'] ?? 0);
$autreCatId    = 0;
foreach ($categories as $c) {
    if (Categorie::isAutre($c)) {
        $autreCatId = (int)$c['id_cat'];
        break;
    }
}
$isAutreSelected = ($selectedCatId > 0 && $selectedCatId === $autreCatId);
?>

<div class="list-head">
    <a class="btn btn-outline-teal btn-sm" href="<?= e($pubType === 'demande' ? url('front', 'demande') : url('front', 'don')) ?>">
        <i class="fas fa-arrow-left"></i> <?= e($pubType === 'demande' ? 'Toutes les demandes' : t('tab_all_dons')) ?>
    </a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-error"><ul>
        <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="medlink-form-layout">
    <form class="medlink-stepped-form" id="unified-don-form" method="post" enctype="multipart/form-data" action="<?= e($formAction) ?>" novalidate>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <input type="hidden" name="id_dons" value="<?= (int)$don['id_dons'] ?>">
        <?php endif; ?>
        <input type="hidden" name="geo_lat" id="geo_lat" value="<?= e($don['geo_lat'] ?? '') ?>">
        <input type="hidden" name="geo_lng" id="geo_lng" value="<?= e($don['geo_lng'] ?? '') ?>">

        <!-- SECTION 1 : Informations générales -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">1</span>
                <div>
                    <h2><?= e(t('step_1_title')) ?></h2>
                    <p><?= e(t('form_required_hint')) ?></p>
                </div>
            </header>

            <div class="medlink-card-body">
                <input type="hidden" name="type_publication" value="<?= e($pubType) ?>">

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="titre"><?= e(t('field_title')) ?></label>
                        <input type="text" id="titre" name="titre" maxlength="150"
                               placeholder="Ex: Fauteuil roulant pliable, Concentrateur O2..."
                               value="<?= e($don['titre'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="id_cat"><?= e(t('field_category')) ?></label>
                        <select id="id_cat" name="id_cat" data-autre-id="<?= (int)$autreCatId ?>" required>
                            <option value=""><?= e(t('field_choose_cat')) ?></option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id_cat'] ?>"
                                        data-is-autre="<?= Categorie::isAutre($c) ? '1' : '0' ?>"
                                        <?= ($selectedCatId === (int)$c['id_cat']) ? 'selected' : '' ?>>
                                    <?= e($c['nom_cat']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group" id="autre-cat-wrap" <?= $isAutreSelected ? '' : 'hidden' ?>>
                    <label for="categorie_personnalisee"><?= e(t('field_cat_other')) ?></label>
                    <input type="text" id="categorie_personnalisee" name="categorie_personnalisee" maxlength="100"
                           placeholder="<?= e(t('field_cat_other_ph')) ?>"
                           value="<?= e($don['categorie_personnalisee'] ?? '') ?>"
                           <?= $isAutreSelected ? 'required' : '' ?>>
                </div>
            </div>
        </section>

        <!-- SECTION 2 : Informations sur le don ou le besoin -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">2</span>
                <div>
                    <h2><?= e($pubType === 'demande' ? 'Informations sur le besoin' : 'Informations sur le don') ?></h2>
                    <p id="step2-subtitle">
                        <?= e($pubType === 'demande' ? 'Précisez votre besoin médical et son degré de priorité.' : 'Décrivez l\'état du matériel ou des produits médicaux proposés.') ?>
                    </p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-group">
                    <label for="description"><?= e(t('field_description')) ?></label>
                    <textarea id="description" name="description" rows="4"
                              placeholder="Décrivez précisément l'article, ses dimensions, son usage médical, les accessoires inclus..."
                              required><?= e($don['description'] ?? '') ?></textarea>
                </div>

                <div class="form-grid-2" data-only-type="offre" <?= $pubType === 'offre' ? '' : 'hidden' ?>>
                    <div class="form-group">
                        <label for="etat_produit"><?= e(t('field_etat')) ?></label>
                        <select id="etat_produit" name="etat_produit">
                            <?php foreach (Don::ETATS as $val => $lib): ?>
                                <option value="<?= e($val) ?>" <?= (($don['etat_produit'] ?? 'bon_etat') === $val) ? 'selected' : '' ?>>
                                    <?= e(tEtat($val)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <label class="med-check-box">
                            <input type="checkbox" name="urgent" value="1" <?= !empty($don['urgent']) ? 'checked' : '' ?>>
                            <span><i class="fas fa-bolt"></i> <?= e(t('field_urgent')) ?></span>
                        </label>
                    </div>
                </div>

                <div class="form-grid-2" data-only-type="demande" <?= $pubType === 'demande' ? '' : 'hidden' ?>>
                    <div class="form-group">
                        <label for="priorite"><?= e(t('field_priority')) ?></label>
                        <select id="priorite" name="priorite">
                            <?php foreach (DemandeDon::PRIORITES as $val => $lib): ?>
                                <option value="<?= e($val) ?>" <?= (($don['priorite'] ?? 'moyen') === $val) ? 'selected' : '' ?>>
                                    <?= e(tPriorite($val)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION 3 : Quantité et disponibilité -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">3</span>
                <div>
                    <h2><?= e(t('step_3_title')) ?></h2>
                    <p>Les réservations et distributions partielles seront calculées automatiquement à partir de cette quantité.</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-grid-2">
                    <div class="form-group" data-only-type="offre" <?= $pubType === 'offre' ? '' : 'hidden' ?>>
                        <label for="quantite"><?= e(t('field_qty')) ?></label>
                        <input type="number" id="quantite" name="quantite" min="1" value="<?= e($don['quantite_initiale'] ?? $don['quantite'] ?? 1) ?>" required>
                    </div>
                    <div class="form-group" data-only-type="demande" <?= $pubType === 'demande' ? '' : 'hidden' ?>>
                        <label for="quantite_necessaire"><?= e(t('field_qty_needed')) ?></label>
                        <input type="number" id="quantite_necessaire" name="quantite_necessaire" min="1" value="<?= e($don['quantite_necessaire'] ?? 1) ?>">
                    </div>
                    <div class="form-group">
                        <label for="email_donateur"><?= e(t('field_email')) ?></label>
                        <input type="email" id="email_donateur" name="email_donateur" maxlength="150"
                               placeholder="<?= e(t('field_email_ph')) ?>"
                               value="<?= e($don['email_donateur'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION 4 : Coordonnées et contact -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">4</span>
                <div>
                    <h2><?= e(t('step_4_title')) ?></h2>
                    <p>Vos coordonnées ne sont jamais rendues publiques sans votre consentement explicite.</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="nom_contact"><?= e(t('field_lastname')) ?></label>
                        <input type="text" id="nom_contact" name="nom_contact" maxlength="80"
                               value="<?= e($don['nom_contact'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="prenom_contact"><?= e(t('field_firstname')) ?></label>
                        <input type="text" id="prenom_contact" name="prenom_contact" maxlength="80"
                               value="<?= e($don['prenom_contact'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="telephone"><?= e(t('field_phone')) ?></label>
                        <input type="tel" id="telephone" name="telephone" maxlength="30"
                               placeholder="+216 XX XXX XXX"
                               value="<?= e($don['telephone'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="type_utilisateur"><?= e(t('field_user_type')) ?></label>
                        <select id="type_utilisateur" name="type_utilisateur" required>
                            <?php
                            $typesDonateur = [
                                'donateur'            => 'Donateur',
                                'particulier'         => 'Particulier',
                                'association'         => 'Association / ONG',
                                'professionnel_sante' => 'Professionnel de santé',
                            ];
                            foreach ($typesDonateur as $val => $lib): ?>
                                <option value="<?= e($val) ?>" <?= (($don['type_utilisateur'] ?? 'donateur') === $val) ? 'selected' : '' ?>>
                                    <?= e($lib) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <label class="med-check-box">
                    <input type="checkbox" name="afficher_telephone" value="1" <?= !empty($don['afficher_telephone']) ? 'checked' : '' ?>>
                    <span><i class="fas fa-phone-volume"></i> <?= e(t('field_phone_consent')) ?></span>
                </label>
            </div>
        </section>

        <!-- SECTION 5 : Adresse et géolocalisation -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">5</span>
                <div>
                    <h2><?= e(t('step_5_title')) ?></h2>
                    <p>Permet d'afficher la publication sur la carte de proximité sans révéler votre adresse exacte si vous indiquez uniquement le quartier ou la ville.</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="ville"><?= e(t('field_city')) ?></label>
                        <input type="text" id="ville" name="ville" maxlength="100"
                               placeholder="Ex: Tunis, Sousse, Sfax..."
                               value="<?= e($don['ville'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="adresse"><?= e(t('field_address')) ?></label>
                        <input type="text" id="adresse" name="adresse" maxlength="255"
                               placeholder="Quartier, rue ou point de repère"
                               value="<?= e($don['adresse'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="localisation"><?= e(t('field_localisation')) ?></label>
                    <div class="loc-input-row">
                        <input type="text" id="localisation" name="localisation"
                               placeholder="<?= e(t('field_loc_ph')) ?>"
                               value="<?= e($don['localisation'] ?? '') ?>" required>
                        <button type="button" class="btn btn-outline-teal btn-sm" id="btn-geocode"><i class="fas fa-search-location"></i> <?= e(t('btn_show_on_map')) ?></button>
                        <button type="button" class="btn btn-outline-coral btn-sm" id="btn-gps"><i class="fas fa-crosshairs"></i> <?= e(t('btn_my_pos')) ?></button>
                    </div>
                </div>

                <div class="form-group">
                    <label><?= e(t('map_picker_label')) ?></label>
                    <div id="don-picker-map" class="picker-map"></div>
                </div>
            </div>
        </section>

        <!-- SECTION 6 : Photos -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">6</span>
                <div>
                    <h2><?= e(t('step_6_title')) ?></h2>
                    <p id="photos-hint">Ajoutez des photos claires pour faciliter la vérification et l'attribution (facultatif pour une demande).</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-group">
                    <label for="photos"><?= e(t('field_photos')) ?></label>
                    <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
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
            </div>
        </section>

        <!-- SECTION 7 : Confirmation et publication -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">7</span>
                <div>
                    <h2><?= e(t('step_7_title')) ?></h2>
                    <p>Vérifiez vos informations avant d'envoyer votre publication.</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div id="client-validation-msg" class="alert alert-error" hidden></div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-teal">
                        <i class="fas fa-check-circle"></i> <?= e($isEdit ? t('btn_save') : t('btn_publish')) ?>
                    </button>
                    <a class="btn btn-outline-teal" href="<?= e(url('front', 'don')) ?>"><?= e(t('btn_cancel')) ?></a>
                </div>
            </div>
        </section>
    </form>

    <!-- Panneau latéral d'informations (charte MEDLink blanche + bordures sable) -->
    <aside class="medlink-info-sidebar">
        <div class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle"><i class="fas fa-shield-heart"></i></span>
                <div>
                    <h3><?= e(t('info_title')) ?></h3>
                    <p><?= e(t('info_desc')) ?></p>
                </div>
            </header>
            <div class="medlink-card-body">
                <ul class="medlink-info-list">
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
                    <li><span><i class="fas fa-clock-rotate-left"></i> <?= e(t('info_tracking')) ?></span><strong><?= e(t('info_tracking_val')) ?></strong></li>
                    <li><span><i class="fas fa-lock"></i> <?= e(t('info_proximity')) ?></span><strong><?= e(t('info_proximity_val')) ?></strong></li>
                </ul>
            </div>
        </div>
    </aside>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form       = document.getElementById('unified-don-form');
    var catSelect  = document.getElementById('id_cat');
    var autreWrap  = document.getElementById('autre-cat-wrap');
    var autreInput = document.getElementById('categorie_personnalisee');
    var errBox     = document.getElementById('client-validation-msg');

    // Dynamique Offre / Demande
    function syncPublicationType() {
        var checked = document.querySelector('input[name="type_publication"]:checked');
        var type = checked ? checked.value : '<?= e($pubType) ?>';
        document.querySelectorAll('.pub-type-option').forEach(function (lbl) {
            var r = lbl.querySelector('input[type="radio"]');
            lbl.classList.toggle('is-selected', r && r.checked);
        });
        document.querySelectorAll('[data-only-type]').forEach(function (el) {
            var match = el.getAttribute('data-only-type') === type;
            el.hidden = !match;
        });
        var qOffre = document.getElementById('quantite');
        var qDem   = document.getElementById('quantite_necessaire');
        if (qOffre) qOffre.required = (type === 'offre');
        if (qDem)   qDem.required   = (type === 'demande');
    }

    document.querySelectorAll('input[name="type_publication"]').forEach(function (r) {
        r.addEventListener('change', syncPublicationType);
    });
    syncPublicationType();

    // Dynamique catégorie "Autre"
    function syncAutreCategory() {
        if (!catSelect || !autreWrap || !autreInput) return;
        var opt = catSelect.options[catSelect.selectedIndex];
        var isAutre = opt && opt.getAttribute('data-is-autre') === '1';
        autreWrap.hidden = !isAutre;
        autreInput.required = !!isAutre;
    }
    if (catSelect) {
        catSelect.addEventListener('change', syncAutreCategory);
        syncAutreCategory();
    }

    // Auto-synchronisation ville + adresse -> localisation si vide
    var villeEl = document.getElementById('ville');
    var adrEl   = document.getElementById('adresse');
    var locEl   = document.getElementById('localisation');
    function syncLocalisation() {
        if (!villeEl || !locEl) return;
        if (locEl.dataset.manual === '1') return;
        var v = villeEl.value.trim();
        var a = adrEl ? adrEl.value.trim() : '';
        if (v) locEl.value = a ? (v + ', ' + a) : v;
    }
    if (locEl) {
        locEl.addEventListener('input', function () { locEl.dataset.manual = locEl.value.trim() ? '1' : '0'; });
    }
    if (villeEl) villeEl.addEventListener('input', syncLocalisation);
    if (adrEl)   adrEl.addEventListener('input', syncLocalisation);

    // Validation Front Office avant soumission
    if (form) {
        form.addEventListener('submit', function (e) {
            var errs = [];
            var titre = (document.getElementById('titre')?.value || '').trim();
            var desc  = (document.getElementById('description')?.value || '').trim();
            var tel   = (document.getElementById('telephone')?.value || '').trim();
            var nom   = (document.getElementById('nom_contact')?.value || '').trim();
            var pre   = (document.getElementById('prenom_contact')?.value || '').trim();
            var ville = (villeEl?.value || '').trim();
            var loc   = (locEl?.value || '').trim();

            if (!titre) errs.push('Le titre est obligatoire.');
            if (!catSelect || !catSelect.value) errs.push('Veuillez choisir une catégorie.');
            if (autreWrap && !autreWrap.hidden && !(autreInput?.value || '').trim()) {
                errs.push('Veuillez préciser le nom de la catégorie « Autre ».');
            }
            if (desc.length < 5) errs.push('La description détaillée doit contenir au moins 5 caractères.');
            if (!nom || !pre) errs.push('Le nom et le prénom sont obligatoires.');
            if (!/^[0-9+\s().-]{6,25}$/.test(tel)) errs.push('Veuillez saisir un numéro de téléphone valide.');
            if (!ville || !loc) errs.push('La ville et la localisation sont obligatoires.');

            if (errs.length) {
                e.preventDefault();
                if (errBox) {
                    errBox.innerHTML = '<ul>' + errs.map(function (m) { return '<li>' + m + '</li>'; }).join('') + '</ul>';
                    errBox.hidden = false;
                    errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } else if (errBox) {
                errBox.hidden = true;
            }
        });
    }

    // Aperçu des photos sélectionnées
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

    // Carte Leaflet de géolocalisation
    var mapEl = document.getElementById('don-picker-map');
    if (!mapEl || typeof L === 'undefined') return;

    var latInput = document.getElementById('geo_lat');
    var lngInput = document.getElementById('geo_lng');
    var initLat  = parseFloat(latInput && latInput.value ? latInput.value : '36.8065') || 36.8065;
    var initLng  = parseFloat(lngInput && lngInput.value ? lngInput.value : '10.1815') || 10.1815;
    var map      = L.map(mapEl).setView([initLat, initLng], (latInput && latInput.value) ? 12 : 7);

    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', { attribution: 'Tiles &copy; Esri' }).addTo(map);
    var marker = (latInput && latInput.value) ? L.marker([initLat, initLng]).addTo(map) : null;

    function setPin(lat, lng, zoom) {
        if (marker) marker.setLatLng([lat, lng]);
        else marker = L.marker([lat, lng]).addTo(map);
        if (latInput) latInput.value = lat.toFixed(6);
        if (lngInput) lngInput.value = lng.toFixed(6);
        if (zoom) map.setView([lat, lng], zoom);
    }

    function fillFromCoords(lat, lng) {
        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + lat + '&lon=' + lng)
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d && d.address) {
                    var city = d.address.city || d.address.town || d.address.village || d.address.state || '';
                    if (city && villeEl && !villeEl.value.trim()) villeEl.value = city;
                }
                if (d && d.display_name && locEl) {
                    locEl.value = d.display_name.split(',').slice(0, 3).join(',').trim();
                    locEl.dataset.manual = '1';
                }
            })
            .catch(function () {});
    }

    function locateText(q) {
        if (!q) return;
        fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(q))
            .then(function (r) { return r.json(); })
            .then(function (rows) {
                if (rows && rows.length) setPin(parseFloat(rows[0].lat), parseFloat(rows[0].lon), 12);
            })
            .catch(function () {});
    }

    if (locEl && locEl.value.trim() && !(latInput && latInput.value)) {
        locateText(locEl.value.trim());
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
            var q = (locEl.value || villeEl.value || '').trim();
            if (q) locateText(q);
        });
    }
});
</script>
