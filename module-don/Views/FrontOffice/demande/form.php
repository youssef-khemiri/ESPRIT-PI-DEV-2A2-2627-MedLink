<?php
$hero = [
    'sub'   => t('nav_demandes'),
    'title' => 'Publier une demande',
    'desc'  => "Complétez les étapes ci-dessous pour exprimer votre besoin médical. Après l'envoi, elle sera en attente de confirmation.",
];
$d = $demande ?? [];
$selectedCatId = (int)($d['id_cat'] ?? 0);
$autreCatId = 0;
foreach ($categories as $c) {
    if (Categorie::isAutre($c)) {
        $autreCatId = (int)$c['id_cat'];
        break;
    }
}
$isAutreSelected = ($selectedCatId > 0 && $selectedCatId === $autreCatId);
$typesBeneficiaire = [
    'beneficiaire'        => 'Bénéficiaire',
    'particulier'         => 'Particulier',
    'association'         => 'Association / ONG',
    'professionnel_sante' => 'Professionnel de santé',
];
?>

<div class="list-head">
    <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'demande')) ?>">
        <i class="fas fa-arrow-left"></i> Toutes les demandes
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error"><ul>
        <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="medlink-form-layout">
    <form class="medlink-stepped-form" id="demande-create-form" method="post" enctype="multipart/form-data" action="<?= e(url('front', 'demande', 'create')) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="geo_lat" id="geo_lat" value="<?= e($d['geo_lat'] ?? '') ?>">
        <input type="hidden" name="geo_lng" id="geo_lng" value="<?= e($d['geo_lng'] ?? '') ?>">

        <!-- SECTION 1 : Informations générales -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">1</span>
                <div>
                    <h2>Informations générales</h2>
                    <p>Les champs marqués d'une étoile (*) sont obligatoires.</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="titre">Titre de la demande *</label>
                        <input type="text" id="titre" name="titre" maxlength="150"
                               placeholder="Ex: Besoin d'un lit médicalisé à Sousse..."
                               value="<?= e($d['titre'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="id_cat">Catégorie recherchée *</label>
                        <select id="id_cat" name="id_cat" data-autre-id="<?= (int)$autreCatId ?>" required>
                            <option value="">-- Choisir une catégorie --</option>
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
                    <label for="categorie_personnalisee">Préciser la catégorie *</label>
                    <input type="text" id="categorie_personnalisee" name="categorie_personnalisee" maxlength="100"
                           placeholder="Ex: Matériel d'ophtalmologie, Orthopédie..."
                           value="<?= e($d['categorie_personnalisee'] ?? '') ?>"
                           <?= $isAutreSelected ? 'required' : '' ?>>
                </div>
            </div>
        </section>

        <!-- SECTION 2 : Informations sur le besoin -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">2</span>
                <div>
                    <h2>Informations sur le besoin</h2>
                    <p>Décrivez précisément le besoin médical et son niveau de priorité.</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-group">
                    <label for="description">Description détaillée du besoin *</label>
                    <textarea id="description" name="description" rows="4"
                              placeholder="Expliquez la situation, les caractéristiques souhaitées, le délai..."
                              required><?= e($d['description'] ?? '') ?></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="priorite">Niveau de priorité *</label>
                        <select id="priorite" name="priorite" required>
                            <?php foreach (DemandeDon::PRIORITES as $val => $lib): ?>
                                <option value="<?= e($val) ?>" <?= (($d['priorite'] ?? 'moyen') === $val) ? 'selected' : '' ?>>
                                    <?= e(tPriorite($val)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION 3 : Quantité nécessaire -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">3</span>
                <div>
                    <h2>Quantité nécessaire et suivi</h2>
                    <p>Le suivi de satisfaction de votre demande sera calculé automatiquement.</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="quantite_necessaire">Quantité nécessaire *</label>
                        <input type="number" id="quantite_necessaire" name="quantite_necessaire" min="1"
                               value="<?= e($d['quantite_necessaire'] ?? 1) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email_beneficiaire">Email (pour notifications)</label>
                        <input type="email" id="email_beneficiaire" name="email_beneficiaire" maxlength="150"
                               placeholder="ex: nom@exemple.com"
                               value="<?= e($d['email_beneficiaire'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION 4 : Coordonnées et contact -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">4</span>
                <div>
                    <h2>Coordonnées et contact</h2>
                    <p>Vos coordonnées personnelles sont protégées par défaut.</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="nom_contact">Nom *</label>
                        <input type="text" id="nom_contact" name="nom_contact" maxlength="80"
                               value="<?= e($d['nom_contact'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="prenom_contact">Prénom *</label>
                        <input type="text" id="prenom_contact" name="prenom_contact" maxlength="80"
                               value="<?= e($d['prenom_contact'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="telephone">Numéro de téléphone *</label>
                        <input type="tel" id="telephone" name="telephone" maxlength="30"
                               placeholder="+216 XX XXX XXX"
                               value="<?= e($d['telephone'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="type_utilisateur">Type d'utilisateur *</label>
                        <select id="type_utilisateur" name="type_utilisateur" required>
                            <?php foreach ($typesBeneficiaire as $val => $lib): ?>
                                <option value="<?= e($val) ?>" <?= (($d['type_utilisateur'] ?? 'beneficiaire') === $val) ? 'selected' : '' ?>>
                                    <?= e($lib) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <label class="med-check-box">
                    <input type="checkbox" name="afficher_telephone" value="1" <?= !empty($d['afficher_telephone']) ? 'checked' : '' ?>>
                    <span><i class="fas fa-phone-volume"></i> <?= e(t('field_phone_consent')) ?></span>
                </label>
            </div>
        </section>

        <!-- SECTION 5 : Adresse et géolocalisation -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">5</span>
                <div>
                    <h2>Adresse et géolocalisation</h2>
                    <p>Indiquez votre ville pour aider les contributeurs proches de vous.</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="ville">Ville *</label>
                        <input type="text" id="ville" name="ville" maxlength="100"
                               placeholder="Ex: Tunis, Sousse, Sfax..."
                               value="<?= e($d['ville'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="adresse">Adresse ou quartier</label>
                        <input type="text" id="adresse" name="adresse" maxlength="255"
                               placeholder="Quartier, rue ou point de repère"
                               value="<?= e($d['adresse'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="localisation">Localisation *</label>
                    <div class="loc-input-row">
                        <input type="text" id="localisation" name="localisation"
                               placeholder="Ville, quartier ou adresse"
                               value="<?= e($d['localisation'] ?? '') ?>" required>
                        <button type="button" class="btn btn-outline-teal btn-sm" id="btn-geocode"><i class="fas fa-search-location"></i> Voir sur la carte</button>
                        <button type="button" class="btn btn-outline-coral btn-sm" id="btn-gps"><i class="fas fa-crosshairs"></i> Ma position</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Aide carte (optionnel — cliquez sur la carte pour remplir la localisation)</label>
                    <div id="dem-picker-map" class="picker-map"></div>
                </div>
            </div>
        </section>

        <!-- SECTION 6 : Photo facultative -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">6</span>
                <div>
                    <h2>Photo facultative</h2>
                    <p>Ajoutez une image si cela aide à illustrer votre besoin (jpg, png, gif, webp · 2 Mo max).</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div class="form-group">
                    <label for="photo">Choisir une photo</label>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/gif,image/webp">
                    <div id="photo-preview" class="photos-preview"></div>
                </div>
            </div>
        </section>

        <!-- SECTION 7 : Confirmation et publication -->
        <section class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle">7</span>
                <div>
                    <h2>Confirmation et publication</h2>
                    <p>Vérifiez les informations avant d'envoyer votre demande.</p>
                </div>
            </header>

            <div class="medlink-card-body">
                <div id="dem-client-err" class="alert alert-error" hidden></div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-teal">
                        <i class="fas fa-check-circle"></i> Publier ma demande
                    </button>
                    <a class="btn btn-outline-teal" href="<?= e(url('front', 'demande')) ?>">Annuler</a>
                </div>
            </div>
        </section>
    </form>

    <aside class="medlink-info-sidebar">
        <div class="medlink-form-card">
            <header class="medlink-card-head">
                <span class="step-circle"><i class="fas fa-shield-heart"></i></span>
                <div>
                    <h3>Suivi &amp; Confidentialité</h3>
                    <p>Votre demande est soumise à validation avant affichage public.</p>
                </div>
            </header>
            <div class="medlink-card-body">
                <ul class="medlink-info-list">
                    <li><span><i class="far fa-calendar-alt"></i> Date</span><strong><?= e(date('d/m/Y')) ?> (auto)</strong></li>
                    <li><span><i class="fas fa-check-circle"></i> Statut initial</span><span class="status-pill st-dem-en_attente">En attente</span></li>
                    <li><span><i class="fas fa-user-shield"></i> Validation</span><strong>En attente de confirmation</strong></li>
                    <li><span><i class="fas fa-lock"></i> Téléphone</span><strong>Protégé par défaut</strong></li>
                </ul>
            </div>
        </div>
    </aside>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var catSelect  = document.getElementById('id_cat');
    var autreWrap  = document.getElementById('autre-cat-wrap');
    var autreInput = document.getElementById('categorie_personnalisee');
    var form       = document.getElementById('demande-create-form');
    var errBox     = document.getElementById('dem-client-err');

    function syncAutre() {
        if (!catSelect || !autreWrap || !autreInput) return;
        var opt = catSelect.options[catSelect.selectedIndex];
        var isAutre = opt && opt.getAttribute('data-is-autre') === '1';
        autreWrap.hidden = !isAutre;
        autreInput.required = !!isAutre;
    }
    if (catSelect) {
        catSelect.addEventListener('change', syncAutre);
        syncAutre();
    }

    var villeEl = document.getElementById('ville');
    var adrEl   = document.getElementById('adresse');
    var locEl   = document.getElementById('localisation');
    function syncLoc() {
        if (!villeEl || !locEl || locEl.dataset.manual === '1') return;
        var v = villeEl.value.trim();
        var a = adrEl ? adrEl.value.trim() : '';
        if (v) locEl.value = a ? (v + ', ' + a) : v;
    }
    if (locEl) locEl.addEventListener('input', function () { locEl.dataset.manual = locEl.value.trim() ? '1' : '0'; });
    if (villeEl) villeEl.addEventListener('input', syncLoc);
    if (adrEl) adrEl.addEventListener('input', syncLoc);

    if (form) {
        form.addEventListener('submit', function (e) {
            var errs = [];
            if (!(document.getElementById('titre')?.value || '').trim()) errs.push('Le titre de la demande est obligatoire.');
            if (!catSelect || !catSelect.value) errs.push('Veuillez choisir une catégorie.');
            if (autreWrap && !autreWrap.hidden && !(autreInput?.value || '').trim()) errs.push('Veuillez préciser le nom de la catégorie.');
            if ((document.getElementById('description')?.value || '').trim().length < 5) errs.push('La description du besoin doit contenir au moins 5 caractères.');
            if (!(document.getElementById('nom_contact')?.value || '').trim() || !(document.getElementById('prenom_contact')?.value || '').trim()) errs.push('Le nom et le prénom sont obligatoires.');
            if (!/^[0-9+\s().-]{6,25}$/.test((document.getElementById('telephone')?.value || '').trim())) errs.push('Veuillez saisir un numéro de téléphone valide.');
            if (!(villeEl?.value || '').trim() || !(locEl?.value || '').trim()) errs.push('La ville et la localisation sont obligatoires.');
            if (errs.length) {
                e.preventDefault();
                if (errBox) {
                    errBox.innerHTML = '<ul>' + errs.map(function (m) { return '<li>' + m + '</li>'; }).join('') + '</ul>';
                    errBox.hidden = false;
                    errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
    }

    var fileInput = document.getElementById('photo');
    var previewEl = document.getElementById('photo-preview');
    if (fileInput && previewEl) {
        fileInput.addEventListener('change', function () {
            previewEl.innerHTML = '';
            var f = fileInput.files && fileInput.files[0];
            if (!f || !f.type.startsWith('image/')) return;
            var reader = new FileReader();
            reader.onload = function (ev) {
                var img = document.createElement('img');
                img.src = ev.target.result;
                img.alt = f.name;
                previewEl.appendChild(img);
            };
            reader.readAsDataURL(f);
        });
    }

    var mapEl = document.getElementById('dem-picker-map');
    if (!mapEl || typeof L === 'undefined') return;
    var latInput = document.getElementById('geo_lat');
    var lngInput = document.getElementById('geo_lng');
    var map = L.map(mapEl).setView([36.8065, 10.1815], 7);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', { attribution: 'Tiles &copy; Esri' }).addTo(map);
    var marker = null;
    function setPin(lat, lng, zoom) {
        if (marker) marker.setLatLng([lat, lng]);
        else marker = L.marker([lat, lng]).addTo(map);
        if (latInput) latInput.value = lat.toFixed(6);
        if (lngInput) lngInput.value = lng.toFixed(6);
        if (zoom) map.setView([lat, lng], zoom);
    }
    function fillCoords(lat, lng) {
        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + lat + '&lon=' + lng)
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d && d.address && villeEl && !villeEl.value.trim()) {
                    villeEl.value = d.address.city || d.address.town || d.address.village || d.address.state || '';
                }
                if (d && d.display_name && locEl) {
                    locEl.value = d.display_name.split(',').slice(0, 3).join(',').trim();
                    locEl.dataset.manual = '1';
                }
            }).catch(function () {});
    }
    map.on('click', function (e) { setPin(e.latlng.lat, e.latlng.lng); fillCoords(e.latlng.lat, e.latlng.lng); });
    document.getElementById('btn-gps')?.addEventListener('click', function () {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(function (pos) {
            setPin(pos.coords.latitude, pos.coords.longitude, 14);
            fillCoords(pos.coords.latitude, pos.coords.longitude);
        });
    });
    document.getElementById('btn-geocode')?.addEventListener('click', function () {
        var q = (locEl?.value || villeEl?.value || '').trim();
        if (!q) return;
        fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(q))
            .then(function (r) { return r.json(); })
            .then(function (rows) { if (rows && rows.length) setPin(parseFloat(rows[0].lat), parseFloat(rows[0].lon), 12); })
            .catch(function () {});
    });
});
</script>
