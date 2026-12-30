/* Carte « Où acheter ces ingrédients ? » : supermarchés et marchés proches d'une adresse saisie ou de la position du visiteur.
   - Carte : Leaflet (chargé seulement quand la carte approche de l'écran) + fond OpenStreetMap.
   - Magasins : API Overpass (données OpenStreetMap). Adresse -> coordonnées : Nominatim.
   Aucune clé API. Tout le texte venant des services est inséré avec textContent (jamais innerHTML). */
(function () {
  var mapEl = document.getElementById('fo-markets-map');
  if (!mapEl) return;

  var LEAFLET = 'https://unpkg.com/leaflet@1.9.4/dist/';
  var LEAFLET_CSS_SRI = 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=';
  var LEAFLET_JS_SRI = 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=';
  // Serveurs Overpass publics interrogés en même temps : on garde la première réponse (ils sont parfois lents).
  var OVERPASS = ['https://maps.mail.ru/osm/tools/overpass/api/interpreter', 'https://overpass-api.de/api/interpreter'];
  var NOMINATIM = 'https://nominatim.openstreetmap.org/search';
  var DEFAULT = { lat: 36.8065, lon: 10.1815, label: 'Tunis' }; // centre de Tunis
  var MAX_RESULTS = 40;

  // Enseignes reconnues : nom affiché + textes cherchés dans les noms OpenStreetMap (sans accents, français et arabe).
  var BRANDS = {
    carrefour: { label: 'Carrefour', match: ['carrefour', 'كارفور'] },
    aziza: { label: 'Aziza', match: ['aziza', 'azaza', 'عزيزة'] },
    monoprix: { label: 'Monoprix', match: ['monoprix', 'مونوبري'] },
    'magasin general': { label: 'Magasin Général', match: ['magasin general', ' mg ', 'المغازة العامة'] },
    geant: { label: 'Géant', match: ['geant', 'جيان'] }
  };
  var KINDS = { supermarket: 'Supermarché', convenience: 'Supérette', greengrocer: 'Primeur', marketplace: 'Marché' };

  var form = document.getElementById('fo-markets-form');
  var input = document.getElementById('fo-markets-q');
  var locateBtn = document.getElementById('fo-markets-locate');
  var areaBtn = document.getElementById('fo-markets-area');
  var statusEl = document.getElementById('fo-markets-status');
  var listEl = document.getElementById('fo-markets-list');
  var filtersEl = document.getElementById('fo-markets-filters');

  var map, shopsLayer, userMarker;
  var shops = [];          // résultats de la dernière recherche
  var brandFilter = '';
  var origin = null;       // point de référence pour les distances
  var controller = null;   // pour annuler une recherche en cours
  var statusLabel = '', lastRadius = 0;
  var userSearched = false; // le visiteur a saisi une adresse ou demandé sa position

  /* ---------- Outils ---------- */

  function setStatus(text, isError) {
    statusEl.textContent = text;
    statusEl.classList.toggle('is-error', !!isError);
  }

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined && text !== null) n.textContent = text;
    return n;
  }

  function norm(s) {
    return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  }

  function distance(a, b) { // en mètres (formule de haversine)
    var R = 6371000, rad = Math.PI / 180;
    var dLat = (b.lat - a.lat) * rad, dLon = (b.lon - a.lon) * rad;
    var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(a.lat * rad) * Math.cos(b.lat * rad) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
    return 2 * R * Math.asin(Math.sqrt(h));
  }

  function formatDistance(m) {
    return m < 1000 ? Math.round(m / 10) * 10 + ' m' : (m / 1000).toFixed(1).replace('.', ',') + ' km';
  }

  function loadLeaflet() {
    if (window.L) return Promise.resolve();
    return new Promise(function (resolve, reject) {
      var css = document.createElement('link');
      css.rel = 'stylesheet';
      css.href = LEAFLET + 'leaflet.css';
      css.integrity = LEAFLET_CSS_SRI;
      css.crossOrigin = 'anonymous';
      document.head.appendChild(css);

      var js = document.createElement('script');
      js.src = LEAFLET + 'leaflet.js';
      js.integrity = LEAFLET_JS_SRI;
      js.crossOrigin = 'anonymous';
      js.onload = function () { resolve(); };
      js.onerror = function () { reject(new Error('leaflet')); };
      document.head.appendChild(js);
    });
  }

  /* ---------- Carte ---------- */

  function initMap() {
    map = L.map(mapEl, { scrollWheelZoom: false, zoomControl: true }).setView([DEFAULT.lat, DEFAULT.lon], 13);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);
    shopsLayer = L.layerGroup().addTo(map);

    // La molette ne zoome qu'après un clic sur la carte (sinon elle bloquerait le défilement de la page).
    map.on('click', function () { map.scrollWheelZoom.enable(); });
    mapEl.addEventListener('mouseleave', function () { map.scrollWheelZoom.disable(); });

    // Bouton « Rechercher dans cette zone » seulement quand le visiteur déplace ou zoome la carte lui-même
    // (glisser, molette, double-clic, boutons +/-, pincement), jamais après un déplacement fait par le script.
    var userZoomAt = 0;
    function markUserZoom() { userZoomAt = Date.now(); }
    mapEl.addEventListener('wheel', markUserZoom, { passive: true });
    mapEl.addEventListener('dblclick', markUserZoom);
    mapEl.addEventListener('touchstart', function (e) { if (e.touches.length > 1) markUserZoom(); }, { passive: true });
    mapEl.addEventListener('click', function (e) { if (e.target.closest('.leaflet-control-zoom')) markUserZoom(); }, true);
    function showArea() { if (origin) areaBtn.hidden = false; }
    map.on('dragend', showArea);
    map.on('zoomend', function () { if (Date.now() - userZoomAt < 1500) showArea(); });

    // La carte est dans un bloc animé : on recalcule sa taille quand elle change.
    if ('ResizeObserver' in window) new ResizeObserver(function () { map.invalidateSize(); }).observe(mapEl);
    setTimeout(function () { map.invalidateSize(); }, 1200);
  }

  function shopIcon(shop) {
    var cls = 'fo-mk' + (shop.brand ? ' fo-mk-brand' : '') + (shop.kind === 'marketplace' || shop.kind === 'greengrocer' ? ' fo-mk-market' : '');
    var icon = shop.kind === 'marketplace' || shop.kind === 'greengrocer' ? 'fa-store' : 'fa-cart-shopping';
    return L.divIcon({ className: cls, html: '<span><i class="fas ' + icon + '"></i></span>', iconSize: [34, 34], iconAnchor: [17, 34], popupAnchor: [0, -30] });
  }

  function setUserMarker(lat, lon, label) {
    if (userMarker) map.removeLayer(userMarker);
    userMarker = L.circleMarker([lat, lon], { radius: 9, color: '#fff', weight: 3, fillColor: '#2f7bf6', fillOpacity: 1 }).addTo(map);
    userMarker.bindTooltip(label || 'Votre position');
  }

  /* ---------- Recherche des magasins (Overpass) ---------- */

  function overpassQuery(lat, lon, radius) {
    var around = '(around:' + radius + ',' + lat.toFixed(5) + ',' + lon.toFixed(5) + ')';
    return '[out:json][timeout:25];(' +
      'nwr["shop"~"^(supermarket|convenience|greengrocer)$"]' + around + ';' +
      'nwr["amenity"="marketplace"]' + around + ';' +
      'nwr["shop"="marketplace"]' + around + ';' +
      ');out center tags 300;';
  }

  // Interroge tous les serveurs en parallèle ; la première réponse valide gagne et les autres sont annulées.
  function fetchOverpass(query, signal) {
    return new Promise(function (resolve, reject) {
      var left = OVERPASS.length, done = false;
      var ctrls = OVERPASS.map(function () { return 'AbortController' in window ? new AbortController() : null; });
      function abortAll(except) { ctrls.forEach(function (c, j) { if (c && j !== except) c.abort(); }); }
      if (signal) signal.addEventListener('abort', function () {
        done = true;
        abortAll(-1);
        var e = new Error('aborted'); e.name = 'AbortError'; reject(e);
      });
      OVERPASS.forEach(function (url, i) {
        fetch(url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: 'data=' + encodeURIComponent(query),
          signal: ctrls[i] ? ctrls[i].signal : undefined
        }).then(function (res) {
          if (!res.ok) throw new Error('HTTP ' + res.status);
          return res.json(); // une réponse non JSON (serveur surchargé) compte comme un échec
        }).then(function (data) {
          // Overpass répond parfois 200 avec une erreur (délai dépassé, accès refusé) : c'est un échec.
          if (!data || data.error || (data.remark && !(data.elements || []).length)) throw new Error('overpass');
          if (done) return;
          done = true;
          abortAll(i);
          resolve(data);
        }).catch(function () {
          if (--left === 0 && !done) reject(new Error('overpass'));
        });
      });
    });
  }

  function toShop(e) {
    var t = e.tags || {};
    var lat = e.lat !== undefined ? e.lat : e.center && e.center.lat;
    var lon = e.lon !== undefined ? e.lon : e.center && e.center.lon;
    var name = t['name:fr'] || t.name || t.brand || '';
    if (!name || lat === undefined || lon === undefined) return null; // on ignore les lieux sans nom

    var kind = t.amenity === 'marketplace' || t.shop === 'marketplace' ? 'marketplace' : t.shop;
    var key = ' ' + norm([t.name, t['name:fr'], t['name:en'], t['name:ar'], t.brand, t['brand:fr']].filter(Boolean).join(' ')) + ' ';
    var brand = '';
    Object.keys(BRANDS).forEach(function (b) {
      if (!brand && BRANDS[b].match.some(function (m) { return key.indexOf(m) !== -1; })) brand = b;
    });
    // Nom écrit seulement en arabe d'une enseigne connue : on affiche l'enseigne, et le nom d'origine en dessous.
    var localName = '';
    if (brand && !/[a-z]/i.test(name)) { localName = name; name = BRANDS[brand].label; }
    if (name === name.toLowerCase()) name = name.charAt(0).toUpperCase() + name.slice(1); // « carrefour » -> « Carrefour »

    var street = [t['addr:housenumber'], t['addr:street']].filter(Boolean).join(' ');
    var address = [street, t['addr:city'] || t['addr:suburb']].filter(Boolean).join(', ');

    return {
      id: e.type + e.id,
      name: name,
      localName: localName,
      brand: brand,
      kind: kind,
      kindLabel: KINDS[kind] || 'Magasin',
      lat: lat,
      lon: lon,
      address: address,
      hours: t.opening_hours || '',
      phone: t.phone || t['contact:phone'] || ''
    };
  }

  function searchAround(lat, lon, label) {
    if (controller) controller.abort();
    controller = 'AbortController' in window ? new AbortController() : null;
    var signal = controller ? controller.signal : undefined;

    origin = { lat: lat, lon: lon };
    areaBtn.hidden = true;
    setStatus('Recherche des magasins autour de ' + label + '… (quelques secondes)');
    listEl.textContent = '';
    listEl.setAttribute('aria-busy', 'true');

    function run(radius) {
      var cacheKey = 'nutrition_markets_' + lat.toFixed(3) + ',' + lon.toFixed(3) + ',' + radius;
      var cached = null;
      try { cached = JSON.parse(sessionStorage.getItem(cacheKey) || 'null'); } catch (e) {}
      var query = overpassQuery(lat, lon, radius);
      // Les serveurs publics renvoient parfois une erreur passagère (502/504) : une seconde tentative après 3 s.
      var fetched = cached ? null : fetchOverpass(query, signal).catch(function (err) {
        if (err && err.name === 'AbortError') throw err;
        setStatus('Serveur occupé, nouvelle tentative…');
        return new Promise(function (r) { setTimeout(r, 3000); }).then(function () {
          if (signal && signal.aborted) { var e = new Error('aborted'); e.name = 'AbortError'; throw e; }
          return fetchOverpass(query, signal);
        });
      });
      var source = cached ? Promise.resolve(cached) : fetched.then(function (data) {
        var seen = {};
        var found = (data.elements || []).map(toShop).filter(function (s) {
          if (!s || seen[s.id]) return false;
          seen[s.id] = true;
          return true;
        });
        // Les serveurs publics sont lents : on garde le résultat pour la durée de la visite.
        try { sessionStorage.setItem(cacheKey, JSON.stringify(found)); } catch (e) {}
        return found;
      });
      return source.then(function (found) {
        // Rien autour (zone peu dense) : on élargit une fois la zone, en gardant ce qu'on a si cela échoue.
        if (found.length < 3 && radius < 12000) {
          return run(12000).catch(function (err) {
            if (err && err.name === 'AbortError') throw err;
            return { shops: found, radius: radius };
          });
        }
        return { shops: found, radius: radius };
      });
    }

    run(5000).then(function (r) {
      shops = r.shops.map(function (s) { s.dist = distance(origin, s); return s; })
        .sort(function (a, b) { return a.dist - b.dist; });
      render(label, r.radius);
    }).catch(function (err) {
      if (err && err.name === 'AbortError') return;
      shops = [];
      render(label, 0);
      setStatus('Le service des magasins (OpenStreetMap) ne répond pas pour le moment. Réessayez dans quelques secondes.', true);
    }).then(function () { listEl.removeAttribute('aria-busy'); });
  }

  /* ---------- Affichage ---------- */

  function visibleShops() {
    return shops.filter(function (s) {
      if (!brandFilter) return true;
      if (brandFilter === '@market') return s.kind === 'marketplace' || s.kind === 'greengrocer';
      return s.brand === brandFilter;
    }).slice(0, MAX_RESULTS);
  }

  function popupContent(s) {
    var box = el('div', 'fo-mk-pop');
    box.appendChild(el('strong', null, s.name));
    if (s.localName) { var ln = el('span', null, s.localName); ln.dir = 'auto'; box.appendChild(ln); }
    box.appendChild(el('span', null, s.kindLabel + (origin ? ' · ' + formatDistance(s.dist) : '')));
    if (s.address) box.appendChild(el('span', null, s.address));
    if (s.hours) box.appendChild(el('span', null, s.hours));
    box.appendChild(directionsLink(s));
    return box;
  }

  function directionsLink(s) {
    var a = el('a', 'fo-markets-go', 'Itinéraire');
    a.href = 'https://www.google.com/maps/dir/?api=1&destination=' + s.lat + ',' + s.lon;
    a.target = '_blank';
    a.rel = 'noopener noreferrer';
    return a;
  }

  function selectShop(s, fromMarker) {
    Array.prototype.forEach.call(listEl.children, function (li) {
      var on = li.dataset.id === s.id;
      li.classList.toggle('is-active', on);
      // Faire défiler uniquement la liste (jamais la page).
      if (on && fromMarker) listEl.scrollTop = li.offsetTop - listEl.offsetTop - 8;
    });
    if (!fromMarker) {
      map.flyTo([s.lat, s.lon], Math.max(map.getZoom(), 16), { duration: .6 });
      if (s.marker) s.marker.openPopup();
    }
  }

  function render(label, radius) {
    statusLabel = label;   // mémorisés pour réafficher la liste quand on change de filtre
    lastRadius = radius;
    shopsLayer.clearLayers();
    listEl.textContent = '';
    var items = visibleShops();

    if (!shops.length) {
      setStatus('Aucun supermarché ni marché trouvé autour de ' + label + '. Essayez une autre adresse.');
    } else if (!items.length) {
      setStatus('Aucun magasin de cette enseigne autour de ' + label + '. Choisissez « Tous » pour voir les autres.');
    } else {
      setStatus(items.length + ' magasin' + (items.length > 1 ? 's' : '') + ' près de ' + label + (radius ? ' (rayon de ' + radius / 1000 + ' km)' : '') + '.');
    }

    var bounds = [[origin.lat, origin.lon]];
    items.forEach(function (s) {
      s.marker = L.marker([s.lat, s.lon], { icon: shopIcon(s), title: s.name, riseOnHover: true })
        .bindPopup(popupContent(s))
        .on('click', function () { selectShop(s, true); })
        .addTo(shopsLayer);
      bounds.push([s.lat, s.lon]);

      var li = el('li', 'fo-markets-item' + (s.brand ? ' is-brand' : ''));
      li.dataset.id = s.id;
      li.tabIndex = 0;
      var info = el('div', 'fo-markets-info');
      info.appendChild(el('strong', null, s.name));
      if (s.localName) { var ln = el('span', null, s.localName); ln.dir = 'auto'; info.appendChild(ln); }
      info.appendChild(el('span', 'fo-markets-kind', s.kindLabel + ' · ' + formatDistance(s.dist)));
      if (s.address) info.appendChild(el('span', null, s.address));
      if (s.hours) {
        var h = el('span', 'fo-markets-hours');
        h.appendChild(el('i', 'far fa-clock'));
        h.appendChild(document.createTextNode(' ' + s.hours));
        info.appendChild(h);
      }
      if (s.phone) {
        var tel = el('a', 'fo-markets-tel', s.phone);
        tel.href = 'tel:' + s.phone.replace(/[^\d+]/g, '');
        info.appendChild(tel);
      }
      li.appendChild(info);
      li.appendChild(directionsLink(s));
      li.addEventListener('click', function (e) { if (e.target.tagName !== 'A') selectShop(s, false); });
      li.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectShop(s, false); } });
      listEl.appendChild(li);
    });

    if (bounds.length > 1) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
    else map.setView([origin.lat, origin.lon], 14);
  }

  /* ---------- Adresse saisie / géolocalisation ---------- */

  function geocode(q) {
    function ask(country) {
      var url = NOMINATIM + '?format=jsonv2&limit=5&accept-language=fr' + (country ? '&countrycodes=tn' : '') + '&q=' + encodeURIComponent(q);
      return fetch(url, { headers: { Accept: 'application/json' } }).then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      });
    }
    // D'abord en Tunisie, puis partout si rien n'est trouvé.
    return ask(true).then(function (res) { return res.length ? res : ask(false); }).then(function (res) {
      if (!res.length) return null;
      // « Ariana » renvoie d'abord le gouvernorat, dont le centre est en pleine campagne : on préfère la ville ou la rue.
      var wide = ['country', 'state', 'region', 'province', 'county'];
      var best = res.filter(function (p) { return wide.indexOf(p.addresstype) === -1; })[0] || res[0];
      return { lat: parseFloat(best.lat), lon: parseFloat(best.lon), label: best.display_name.split(',').slice(0, 2).join(',') };
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var q = input.value.trim();
    if (q.length < 2) { setStatus('Saisissez une adresse ou une ville.', true); input.focus(); return; }
    userSearched = true;
    setStatus('Recherche de « ' + q + ' »…');
    // La recherche attend la carte si elle n'est pas encore chargée (au lieu d'être ignorée).
    ensureMap().then(function () { return geocode(q); }).then(function (place) {
      if (!place) { setStatus('Adresse introuvable : vérifiez l\'orthographe ou ajoutez la ville.', true); return; }
      setUserMarker(place.lat, place.lon, place.label);
      searchAround(place.lat, place.lon, place.label);
    }).catch(function () {
      setStatus('La recherche d\'adresse ne répond pas pour le moment. Réessayez ou utilisez « Me localiser ».', true);
    });
  });

  locateBtn.addEventListener('click', function () {
    if (!navigator.geolocation) { setStatus('Votre navigateur ne permet pas la localisation. Saisissez une adresse.', true); return; }
    setStatus('Localisation en cours… (autorisez l\'accès à votre position)');
    locateBtn.disabled = true;
    userSearched = true;
    navigator.geolocation.getCurrentPosition(function (pos) {
      locateBtn.disabled = false;
      var lat = pos.coords.latitude, lon = pos.coords.longitude;
      ensureMap().then(function () {
        setUserMarker(lat, lon, 'Votre position');
        searchAround(lat, lon, 'votre position');
      });
    }, function (err) {
      locateBtn.disabled = false;
      setStatus(err.code === 1
        ? 'Localisation refusée. Autorisez-la dans votre navigateur ou saisissez une adresse.'
        : 'Impossible de vous localiser pour le moment. Saisissez une adresse.', true);
    }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
  });

  areaBtn.addEventListener('click', function () {
    var c = map.getCenter();
    searchAround(c.lat, c.lng, 'cette zone');
  });

  filtersEl.addEventListener('click', function (e) {
    var btn = e.target.closest('button[data-brand]');
    if (!btn) return;
    brandFilter = btn.dataset.brand;
    Array.prototype.forEach.call(filtersEl.children, function (b) {
      b.classList.toggle('is-active', b === btn);
      b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
    });
    if (map && origin) render(statusLabel || 'vous', lastRadius);
  });

  /* ---------- Démarrage : quand la carte approche de l'écran ---------- */

  var mapReady = null;
  function ensureMap() {
    if (!mapReady) {
      mapReady = loadLeaflet().then(initMap);
      mapReady.catch(function () {
        setStatus('La carte n\'a pas pu être chargée (connexion Internet nécessaire).', true);
      });
    }
    return mapReady;
  }

  function start() {
    ensureMap().then(function () {
      // Premier affichage autour de Tunis, sauf si le visiteur a déjà lancé sa propre recherche.
      if (!userSearched) searchAround(DEFAULT.lat, DEFAULT.lon, DEFAULT.label);
    }, function () {});
  }

  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      if (entries.some(function (en) { return en.isIntersecting; })) { io.disconnect(); start(); }
    }, { rootMargin: '400px 0px' });
    io.observe(mapEl);
  } else {
    start();
  }
})();
