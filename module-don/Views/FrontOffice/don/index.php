<?php
$hero = [
    'sub'   => t('kicker_solidarity'),
    'title' => t('hero_don_title'),
    'desc'  => t('hero_don_desc'),
    'crumb' => t('hero_don_title'),
];

$filters    = $filters ?? [];
$hasFilter  = $hasFilter ?? false;
$categories = $categories ?? [];

$mapPoints = [];
foreach ($dons as $d) {
    $cover = $d['photos'][0]['fichier'] ?? ($d['photo'] ?? null);
    $mapPoints[] = [
        'id'           => (int)$d['id_dons'],
        'titre'        => $d['titre'],
        'categorie'    => $d['nom_cat'],
        'etat'         => tEtat($d['etat_produit'] ?? 'bon_etat'),
        'statut'       => tStatut($d['statut']),
        'urgent'       => !empty($d['urgent']),
        'localisation' => $d['localisation'],
        'quantite'     => (int)$d['quantite'],
        'photo'        => $cover ? (UPLOAD_URL . $cover) : null,
    ];
}
$overview = $overview ?? false;
$mesDons  = $mesDons ?? [];
// Section suivie par la barre latérale : « Mes dons » quand la liste est filtrée sur les dons de l'utilisateur
$listSection = !empty($filters['mine']) ? 'mine' : 'don';
?>
<section class="dons-section" id="section-dons" data-sb-section="<?= e($listSection) ?>">
<div class="list-head">
    <div>
        <h2><?= e(!empty($filters['mine']) ? t('my_dons') : t('list_don_heading')) ?></h2>
        <div class="coral-line"></div>
    </div>
    <div class="card-actions">
        <button type="button" class="btn btn-outline-teal" id="toggle-map-btn"><i class="fas fa-map-marked-alt"></i> <?= e(t('btn_map')) ?> (<?= count($mapPoints) ?>)</button>
        <?php if (current_user()): ?>
            <?php if (!empty($filters['mine'])): ?>
                <a class="btn btn-outline-teal" href="<?= e(url('front', 'don')) ?>"><i class="fas fa-list"></i> <?= e(t('all_dons')) ?></a>
            <?php elseif ($overview): /* page Dons complète : on descend à la section « Mes dons » (la barre latérale suit) */ ?>
                <a class="btn btn-outline-teal" href="#section-mes-dons" data-scroll-to="section-mes-dons"><i class="fas fa-user"></i> <?= e(t('my_dons')) ?></a>
            <?php else: ?>
                <a class="btn btn-outline-teal" href="<?= e(url('front', 'don', 'index', ['mine' => 1])) ?>"><i class="fas fa-user"></i> <?= e(t('my_dons')) ?></a>
            <?php endif; ?>
        <?php endif; ?>
        <a class="btn btn-teal" href="<?= e(url('front', 'don', 'create')) ?>"><i class="fas fa-plus"></i> <?= e(t('btn_add_don')) ?></a>
    </div>
</div>

<!-- Barre de recherche, filtres et proximité -->
<form class="filter-bar" method="get" action="<?= e(BASE_URL . '/public/') ?>" id="filter-form">
    <!-- Un formulaire GET ignore la query string de son action : la route est donc passée en champs cachés -->
    <input type="hidden" name="page" value="don">
    <input type="hidden" name="action" value="index">
    <?php if (!empty($filters['mine'])): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
    <div class="filter-grid">
        <div class="filter-field">
            <label for="f-q"><?= e(t('filter_kw_label')) ?></label>
            <input type="text" id="f-q" name="q" placeholder="<?= e(t('filter_kw_ph')) ?>" value="<?= e($filters['q'] ?? '') ?>">
        </div>
        <div class="filter-field">
            <label for="f-cat"><?= e(t('filter_cat_label')) ?></label>
            <select id="f-cat" name="id_cat">
                <option value=""><?= e(t('filter_all')) ?></option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id_cat'] ?>" <?= ((int)($filters['id_cat'] ?? 0) === (int)$c['id_cat']) ? 'selected' : '' ?>>
                        <?= e($c['nom_cat']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="f-etat"><?= e(t('filter_etat_label')) ?></label>
            <select id="f-etat" name="etat">
                <option value=""><?= e(t('filter_all_etats')) ?></option>
                <?php foreach (Don::ETATS as $val => $lib): ?>
                    <option value="<?= e($val) ?>" <?= (($filters['etat'] ?? '') === $val) ? 'selected' : '' ?>><?= e(tEtat($val)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="f-radius"><?= e(t('filter_prox_label')) ?></label>
            <select id="f-radius">
                <option value=""><?= e(t('filter_no_limit')) ?></option>
                <?php foreach ([5, 10, 25, 50, 100] as $km): ?>
                    <option value="<?= $km ?>"><?= e(t('filter_less_than', ['km' => $km])) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="filter-bottom">
        <label class="filter-urgent-toggle">
            <input type="checkbox" name="urgent" value="1" <?= !empty($filters['urgent']) ? 'checked' : '' ?>>
            <span><i class="fas fa-bolt"></i> <?= e(t('filter_urgent_only')) ?></span>
        </label>

        <div class="filter-actions">
            <button type="button" class="btn btn-outline-teal btn-sm" id="btn-near-me">
                <i class="fas fa-crosshairs"></i> <?= e(t('btn_near_me')) ?>
            </button>
            <span class="geo-status" id="geo-status"></span>
            <button type="submit" class="btn btn-teal btn-sm"><i class="fas fa-search"></i> <?= e(t('btn_filter')) ?></button>
            <?php if ($hasFilter): ?>
                <a class="btn btn-outline-coral btn-sm" href="<?= e(url('front', 'don')) ?>"><?= e(t('btn_reset')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</form>

<!-- Carte OpenStreetMap / Leaflet -->
<section class="map-panel" id="map-panel">
    <div class="map-panel-head">
        <div>
            <strong><i class="fas fa-map-pin"></i> <?= e(t('map_title')) ?></strong>
            <span class="map-hint"><?= e(t('map_hint')) ?></span>
        </div>
        <div class="map-legend">
            <span><i class="dot-urgent"></i> <?= e(t('legend_urgent')) ?></span>
            <span><i class="dot-normal"></i> <?= e(t('legend_standard')) ?></span>
        </div>
    </div>
    <div id="dons-map" class="dons-map"></div>
</section>

<?php if (!$dons): ?>
    <div class="empty-state">
        <i class="fas fa-box-open"></i>
        <?= e($hasFilter ? t('empty_filter') : t('empty_dons')) ?>
    </div>
<?php else: ?>
<div class="grid-3" id="dons-grid">
    <?php foreach ($dons as $d): ?>
    <?php include __DIR__ . '/_card.php'; ?>
    <?php endforeach; ?>
</div>
<div class="empty-state" id="proximity-empty" hidden>
    <i class="fas fa-map-marker-alt"></i>
    <?= e(t('empty_proximity')) ?>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var points    = <?= json_encode($mapPoints, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    var mapPanel  = document.getElementById('map-panel');
    var toggleBtn = document.getElementById('toggle-map-btn');
    var mapEl     = document.getElementById('dons-map');
    var radSelect = document.getElementById('f-radius');
    var nearBtn   = document.getElementById('btn-near-me');
    var geoStatus = document.getElementById('geo-status');
    var proxEmpty = document.getElementById('proximity-empty');

    var TXT = {
        urgentTag:   <?= json_encode('[' . strtoupper(t('urgent_badge')) . '] ', JSON_UNESCAPED_UNICODE) ?>,
        qtyPrefix:   <?= json_encode(' · ' . t('quantity') . ' ', JSON_UNESCAPED_UNICODE) ?>,
        clickHint:   <?= json_encode(t('geo_click_hint'), JSON_UNESCAPED_UNICODE) ?>,
        centerSet:   <?= json_encode(t('geo_center_set'), JSON_UNESCAPED_UNICODE) ?>,
        searching:   <?= json_encode(t('geo_searching'), JSON_UNESCAPED_UNICODE) ?>,
        activeTpl:   <?= json_encode(t('geo_active'), JSON_UNESCAPED_UNICODE) ?>,
        denied:      <?= json_encode(t('geo_denied'), JSON_UNESCAPED_UNICODE) ?>
    };

    var KNOWN_CITIES = {
        'tunis': [36.8065, 10.1815], 'ariana': [36.8665, 10.1647], 'ben arous': [36.7531, 10.2189],
        'manouba': [36.8080, 10.0972], 'la marsa': [36.8782, 10.3247], 'marsa': [36.8782, 10.3247],
        'carthage': [36.8529, 10.3233], 'lac': [36.8375, 10.2422], 'ennasr': [36.8617, 10.1583],
        'rades': [36.7681, 10.2753], 'ezzahra': [36.7439, 10.3083], 'hammam lif': [36.7287, 10.3275],
        'nabeul': [36.4561, 10.7376], 'hammamet': [36.4000, 10.6167], 'kelibia': [36.8476, 11.0939],
        'bizerte': [37.2744, 9.8739], 'beja': [36.7256, 9.1817], 'jendouba': [36.5011, 8.7802],
        'kef': [36.1742, 8.7049], 'siliana': [36.0849, 9.3708], 'zaghouan': [36.4029, 10.1429],
        'sousse': [35.8256, 10.6369], 'monastir': [35.7643, 10.8113], 'mahdia': [35.5047, 11.0622],
        'msaken': [35.7292, 10.5808], 'moknine': [35.6297, 10.9008], 'jemmel': [35.6223, 10.7570],
        'ksar hellal': [35.6477, 10.8905], 'sfax': [34.7406, 10.7603], 'kairouan': [35.6781, 10.0963],
        'kasserine': [35.1676, 8.8365], 'sidi bouzid': [35.0382, 9.4849], 'gabes': [33.8815, 10.0982],
        'medenine': [33.3549, 10.5055], 'djerba': [33.8076, 10.8451], 'zarzis': [33.5040, 11.1122],
        'tataouine': [32.9297, 10.4518], 'gafsa': [34.4250, 8.7842], 'tozeur': [33.9197, 8.1335],
        'kebili': [33.7044, 8.9690]
    };

    var CACHE_KEY = 'medlink_geo_cache_v1';
    var geoCache = {};
    try { geoCache = JSON.parse(localStorage.getItem(CACHE_KEY) || '{}') || {}; } catch (e) {}

    function saveCache() {
        try { localStorage.setItem(CACHE_KEY, JSON.stringify(geoCache)); } catch (e) {}
    }

    function normalizeText(s) {
        return String(s || '').toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();
    }

    function haversineKm(lat1, lon1, lat2, lon2) {
        var R = 6371;
        var dLat = (lat2 - lat1) * Math.PI / 180;
        var dLon = (lon2 - lon1) * Math.PI / 180;
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
              + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180)
              * Math.sin(dLon / 2) * Math.sin(dLon / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function resolveCoords(loc) {
        var norm = normalizeText(loc);
        if (!norm) return Promise.resolve(null);
        if (geoCache[norm]) return Promise.resolve(geoCache[norm]);

        for (var city in KNOWN_CITIES) {
            if (norm.indexOf(city) !== -1) {
                return Promise.resolve(KNOWN_CITIES[city]);
            }
        }

        return fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(loc))
            .then(function (r) { return r.json(); })
            .then(function (rows) {
                if (rows && rows.length) {
                    var coords = [parseFloat(rows[0].lat), parseFloat(rows[0].lon)];
                    geoCache[norm] = coords;
                    saveCache();
                    return coords;
                }
                return null;
            })
            .catch(function () { return null; });
    }

    var map = null;
    var searchCircle = null;
    var searchMarker = null;
    var centerPoint = null;
    var resolvedById = {};

    function applyProximityFilter() {
        var cards = document.querySelectorAll('#dons-grid [data-don-id]');
        var radius = parseFloat(radSelect ? radSelect.value : '');
        var active = centerPoint && !isNaN(radius) && radius > 0;
        var visibleCount = 0;

        cards.forEach(function (card) {
            var id = parseInt(card.getAttribute('data-don-id'), 10);
            var distEl = card.querySelector('.dist-pill');
            var coords = resolvedById[id];

            if (!active) {
                card.style.display = '';
                if (distEl) distEl.hidden = true;
                visibleCount++;
                return;
            }

            if (coords) {
                var km = haversineKm(centerPoint[0], centerPoint[1], coords[0], coords[1]);
                if (km <= radius) {
                    card.style.display = '';
                    if (distEl) {
                        distEl.textContent = km.toFixed(1).replace('.', ',') + ' km';
                        distEl.hidden = false;
                    }
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                    if (distEl) distEl.hidden = true;
                }
            } else {
                card.style.display = 'none';
                if (distEl) distEl.hidden = true;
            }
        });

        if (proxEmpty) {
            proxEmpty.hidden = !(active && visibleCount === 0);
        }

        if (map) {
            if (searchMarker) { map.removeLayer(searchMarker); searchMarker = null; }
            if (searchCircle) { map.removeLayer(searchCircle); searchCircle = null; }
            if (centerPoint) {
                searchMarker = L.marker(centerPoint).addTo(map).bindPopup(TXT.centerSet);
                if (!isNaN(radius) && radius > 0) {
                    searchCircle = L.circle(centerPoint, {
                        radius: radius * 1000,
                        color: '#FF5A4E',
                        fillColor: '#FF5A4E',
                        fillOpacity: 0.08,
                        weight: 1.5
                    }).addTo(map);
                    map.fitBounds(searchCircle.getBounds(), { padding: [20, 20] });
                }
            }
        }
    }

    function initMap() {
        if (map || !mapEl || typeof L === 'undefined') return;

        map = L.map(mapEl).setView([35.8, 10.18], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        var bounds = [];
        var usedOffsets = {};

        Promise.all(points.map(function (pt) {
            return resolveCoords(pt.localisation).then(function (coords) {
                if (!coords) return;
                resolvedById[pt.id] = coords;

                var key = coords[0].toFixed(3) + ',' + coords[1].toFixed(3);
                var count = usedOffsets[key] || 0;
                usedOffsets[key] = count + 1;
                var lat = coords[0] + (count * 0.004 * Math.cos(count));
                var lng = coords[1] + (count * 0.004 * Math.sin(count));

                var marker = L.circleMarker([lat, lng], {
                    radius: pt.urgent ? 10 : 8,
                    color: '#ffffff',
                    weight: 2,
                    fillColor: pt.urgent ? '#FF5A4E' : '#141B2D',
                    fillOpacity: 0.92
                }).addTo(map);

                var wrap = document.createElement('div');
                wrap.className = 'map-popup';
                if (pt.photo) {
                    var im = document.createElement('img');
                    im.src = pt.photo;
                    im.alt = pt.titre;
                    wrap.appendChild(im);
                }
                var title = document.createElement('strong');
                title.textContent = (pt.urgent ? TXT.urgentTag : '') + pt.titre;
                wrap.appendChild(title);

                var meta = document.createElement('div');
                meta.className = 'map-popup-meta';
                meta.textContent = pt.categorie + ' · ' + pt.etat + TXT.qtyPrefix + pt.quantite;
                wrap.appendChild(meta);

                var loc = document.createElement('div');
                loc.className = 'map-popup-loc';
                loc.textContent = pt.localisation;
                wrap.appendChild(loc);

                var st = document.createElement('span');
                st.className = 'map-popup-statut';
                st.textContent = pt.statut;
                wrap.appendChild(st);

                marker.bindPopup(wrap);
                bounds.push([lat, lng]);
            });
        })).then(function () {
            if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [30, 30], maxZoom: 12 });
            } else if (bounds.length === 1) {
                map.setView(bounds[0], 11);
            }
            applyProximityFilter();
        });

        map.on('click', function (e) {
            centerPoint = [e.latlng.lat, e.latlng.lng];
            if (radSelect && !radSelect.value) radSelect.value = '25';
            if (geoStatus) geoStatus.textContent = TXT.centerSet;
            applyProximityFilter();
        });
    }

    initMap();

    if (toggleBtn && mapPanel) {
        toggleBtn.addEventListener('click', function () {
            mapPanel.classList.toggle('is-collapsed');
            if (!mapPanel.classList.contains('is-collapsed') && map) {
                setTimeout(function () { map.invalidateSize(); }, 150);
            }
        });
    }

    if (radSelect) {
        radSelect.addEventListener('change', function () {
            if (!radSelect.value) {
                centerPoint = null;
                if (geoStatus) geoStatus.textContent = '';
            } else if (!centerPoint && geoStatus) {
                geoStatus.textContent = TXT.clickHint;
            }
            applyProximityFilter();
        });
    }

    if (nearBtn) {
        nearBtn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert(TXT.denied);
                return;
            }
            if (geoStatus) geoStatus.textContent = TXT.searching;
            navigator.geolocation.getCurrentPosition(function (pos) {
                centerPoint = [pos.coords.latitude, pos.coords.longitude];
                if (radSelect && !radSelect.value) radSelect.value = '25';
                if (geoStatus) geoStatus.textContent = TXT.activeTpl.replace('{km}', radSelect.value);
                applyProximityFilter();
            }, function () {
                if (geoStatus) geoStatus.textContent = TXT.denied;
            });
        });
    }
});
</script>
</section>

<?php if ($overview): ?>
<!-- Page Dons complète : les autres pages du module à la suite (chacune s'ouvre aussi seule depuis la barre latérale) -->
<section class="dons-section" id="section-categories" data-sb-section="categorie">
    <div class="list-head">
        <div>
            <h2><?= e(t('cat_title')) ?></h2>
            <div class="coral-line"></div>
        </div>
        <div class="card-actions">
            <a class="btn btn-outline-teal" href="<?= e(url('front', 'categorie')) ?>"><i class="fas fa-up-right-from-square"></i> <?= e(t('open_page')) ?></a>
        </div>
    </div>
    <?php include __DIR__ . '/../categorie/_grid.php'; ?>
</section>

<?php if (current_user()): ?>
<section class="dons-section" id="section-mes-dons" data-sb-section="mine">
    <div class="list-head">
        <div>
            <h2><?= e(t('my_dons')) ?></h2>
            <div class="coral-line"></div>
        </div>
        <div class="card-actions">
            <a class="btn btn-outline-teal" href="<?= e(url('front', 'don', 'index', ['mine' => 1])) ?>"><i class="fas fa-up-right-from-square"></i> <?= e(t('open_page')) ?></a>
            <a class="btn btn-teal" href="<?= e(url('front', 'don', 'create')) ?>"><i class="fas fa-plus"></i> <?= e(t('btn_add_don')) ?></a>
        </div>
    </div>
    <?php if (!$mesDons): ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <?= e(t('my_dons_empty')) ?>
        </div>
    <?php else: ?>
    <div class="grid-3">
        <?php foreach ($mesDons as $d): ?>
        <?php include __DIR__ . '/_card.php'; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php endif; ?>

<script>
// Boutons internes de la page Dons : défilement doux jusqu'à la section visée
document.querySelectorAll('[data-scroll-to]').forEach(function (a) {
    a.addEventListener('click', function (e) {
        var target = document.getElementById(a.getAttribute('data-scroll-to'));
        if (!target) return;
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        if (history.replaceState) history.replaceState(null, '', '#' + target.id);
    });
});
</script>
