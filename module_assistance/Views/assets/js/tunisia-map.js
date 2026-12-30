(function () {
  const TUNISIA_CITIES = [
    { keys: ['tunis', 'bab bhar', 'lafayette', 'el manar', 'el menzah', 'bardo'], name: 'Tunis, Tunisie', lat: 36.8065, lon: 10.1815 },
    { keys: ['ariana', 'ennasr', 'raoued', 'soukra'], name: 'Ariana, Tunisie', lat: 36.8665, lon: 10.1647 },
    { keys: ['ben arous', 'rades', 'hammam lif', 'ezzahra', 'megrine', 'mornag'], name: 'Ben Arous, Tunisie', lat: 36.7531, lon: 10.2189 },
    { keys: ['manouba', 'la manouba', 'oued ellil', 'tebourba'], name: 'La Manouba, Tunisie', lat: 36.8080, lon: 10.0972 },
    { keys: ['marsa', 'la marsa', 'carthage', 'sidi bou said', 'gammarth', 'kram'], name: 'La Marsa, Tunis, Tunisie', lat: 36.8782, lon: 10.3247 },
    { keys: ['nabeul', 'dar chaabane', 'korba', 'kelibia', 'soliman'], name: 'Nabeul, Tunisie', lat: 36.4561, lon: 10.7376 },
    { keys: ['hammamet', 'yasmine hammamet'], name: 'Hammamet, Nabeul, Tunisie', lat: 36.4000, lon: 10.6167 },
    { keys: ['bizerte', 'menzel bourguiba', 'mateur', 'ras jebel'], name: 'Bizerte, Tunisie', lat: 37.2744, lon: 9.8739 },
    { keys: ['beja', 'medjez el bab', 'testour'], name: 'Béja, Tunisie', lat: 36.7256, lon: 9.1817 },
    { keys: ['jendouba', 'tabarka', 'ain draham', 'bou salem'], name: 'Jendouba, Tunisie', lat: 36.5011, lon: 8.7802 },
    { keys: ['kef', 'le kef', 'tajerouine', 'dahmani'], name: 'Le Kef, Tunisie', lat: 36.1742, lon: 8.7049 },
    { keys: ['siliana', 'makthar', 'bou arada'], name: 'Siliana, Tunisie', lat: 36.0849, lon: 9.3708 },
    { keys: ['zaghouan', 'el fahs'], name: 'Zaghouan, Tunisie', lat: 36.4029, lon: 10.1429 },
    { keys: ['sousse', 'hammam sousse', 'kantaoui', 'msaken', 'kalâa', 'kalaa'], name: 'Sousse, Tunisie', lat: 35.8256, lon: 10.6369 },
    { keys: ['monastir', 'moknine', 'jemmal', 'ksar hellal', 'sahline'], name: 'Monastir, Tunisie', lat: 35.7643, lon: 10.8113 },
    { keys: ['mahdia', 'el jem', 'chebba', 'ksour essef'], name: 'Mahdia, Tunisie', lat: 35.5047, lon: 11.0622 },
    { keys: ['sfax', 'sakiet ezzit', 'sakiet eddaier', 'kerkennah'], name: 'Sfax, Tunisie', lat: 34.7406, lon: 10.7603 },
    { keys: ['kairouan', 'sbikha', 'haffouz'], name: 'Kairouan, Tunisie', lat: 35.6781, lon: 10.0963 },
    { keys: ['kasserine', 'sbeitla', 'feriana', 'thala'], name: 'Kasserine, Tunisie', lat: 35.1676, lon: 8.8365 },
    { keys: ['sidi bouzid', 'regueb', 'meknassy'], name: 'Sidi Bouzid, Tunisie', lat: 35.0382, lon: 9.4849 },
    { keys: ['gabes', 'mareth', 'el hamma'], name: 'Gabès, Tunisie', lat: 33.8815, lon: 10.0982 },
    { keys: ['medenine', 'ben gardane'], name: 'Médenine, Tunisie', lat: 33.3549, lon: 10.5055 },
    { keys: ['djerba', 'houmt souk', 'midoun', 'ajim'], name: 'Djerba, Médenine, Tunisie', lat: 33.8076, lon: 10.8451 },
    { keys: ['zarzis'], name: 'Zarzis, Médenine, Tunisie', lat: 33.5040, lon: 11.1122 },
    { keys: ['tataouine', 'ghomrassen'], name: 'Tataouine, Tunisie', lat: 32.9297, lon: 10.4518 },
    { keys: ['gafsa', 'metlaoui', 'redeyef'], name: 'Gafsa, Tunisie', lat: 34.4250, lon: 8.7842 },
    { keys: ['tozeur', 'nefta', 'degache'], name: 'Tozeur, Tunisie', lat: 33.9197, lon: 8.1335 },
    { keys: ['kebili', 'douz'], name: 'Kébili, Tunisie', lat: 33.7044, lon: 8.9690 }
  ];

  function normalize(str) {
    return String(str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .trim();
  }

  function findLocalCity(query) {
    const q = normalize(query);
    if (!q) return null;
    for (const city of TUNISIA_CITIES) {
      for (const key of city.keys) {
        if (q === key || q.includes(key)) {
          return city;
        }
      }
    }
    return null;
  }

  window.initMedlinkMap = function (cfg) {
    const mapEl = document.getElementById(cfg.mapId);
    const addrInput = document.getElementById(cfg.addressId);
    const latInput = document.getElementById(cfg.latId);
    const lonInput = document.getElementById(cfg.lonId);
    const searchBtn = document.getElementById(cfg.searchBtnId);
    const locateBtn = document.getElementById(cfg.locateBtnId);
    const hintEl = cfg.hintId ? document.getElementById(cfg.hintId) : null;

    if (!mapEl || !addrInput || typeof L === 'undefined') return;

    const map = L.map(mapEl).setView([34.5, 9.8], 7);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
      maxZoom: 19,
      attribution: '© Esri, OpenStreetMap'
    }).addTo(map);

    setTimeout(() => map.invalidateSize(), 150);

    let marker = null;

    function setAddressValue(val) {
      addrInput.value = val;
      addrInput.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function place(lat, lon, zoom) {
      if (marker) map.removeLayer(marker);
      marker = L.marker([lat, lon]).addTo(map);
      if (latInput) latInput.value = Number(lat).toFixed(7);
      if (lonInput) lonInput.value = Number(lon).toFixed(7);
      if (!addrInput.value.trim()) {
        setAddressValue(Number(lat).toFixed(5) + ', ' + Number(lon).toFixed(5));
      }
      if (hintEl) {
        hintEl.textContent = '📍 Position sélectionnée : ' + Number(lat).toFixed(5) + ', ' + Number(lon).toFixed(5);
      }
      map.setView([lat, lon], zoom || 13);
      map.invalidateSize();
    }

    async function reverseGeocode(lat, lon) {
      try {
        const r = await fetch('https://nominatim.openstreetmap.org/reverse?format=json&accept-language=fr&lat=' + lat + '&lon=' + lon);
        const data = await r.json();
        if (data && data.display_name) {
          setAddressValue(data.display_name);
        }
      } catch (e) {}
    }

    map.on('click', (e) => {
      setAddressValue('');
      place(e.latlng.lat, e.latlng.lng, 14);
      reverseGeocode(e.latlng.lat, e.latlng.lng);
    });

    async function search() {
      const q = addrInput.value.trim();
      if (!q) return;

      // 1. Tenter le proxy serveur MEDLINK (Nominatim Tunisie avec User-Agent)
      if (cfg.geocodeUrl) {
        try {
          const r = await fetch(cfg.geocodeUrl + '&q=' + encodeURIComponent(q));
          if (r.ok) {
            const data = await r.json();
            if (data && data.found) {
              setAddressValue(data.display_name);
              place(data.lat, data.lon, 13);
              return;
            }
          }
        } catch (e) {}
      }

      // 2. Fallback dictionnaire intégré des villes tunisiennes
      const local = findLocalCity(q);
      if (local) {
        setAddressValue(local.name);
        place(local.lat, local.lon, 12);
        return;
      }

      // 3. Fallback direct Nominatim navigateur (monde entier)
      try {
        const r2 = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&accept-language=fr&q=' + encodeURIComponent(q));
        const d2 = await r2.json();
        if (Array.isArray(d2) && d2[0]) {
          setAddressValue(d2[0].display_name);
          place(+d2[0].lat, +d2[0].lon, 13);
          return;
        }
      } catch (e) {}

      alert('Lieu introuvable. Essayez une ville ou adresse (ex: Tunis, Paris, Lyon, Sousse...) ou cliquez directement sur la carte.');
    }

    if (searchBtn) searchBtn.addEventListener('click', search);
    addrInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        search();
      }
    });

    if (locateBtn) {
      locateBtn.addEventListener('click', () => {
        navigator.geolocation.getCurrentPosition(
          (p) => {
            setAddressValue('');
            place(p.coords.latitude, p.coords.longitude, 14);
            reverseGeocode(p.coords.latitude, p.coords.longitude);
          },
          (err) => showGeoError(locateBtn, err),
          { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
        );
      });
    }

    if (latInput && lonInput && latInput.value && lonInput.value) {
      place(parseFloat(latInput.value), parseFloat(lonInput.value), 13);
    } else if (addrInput.value.trim()) {
      search();
    }
  };

  // Explique dans la page pourquoi la position n'a pas pu être lue (au lieu d'une alerte).
  function showGeoError(button, err) {
    let box = button.parentNode.parentNode.querySelector('.ml-geo-error');
    if (!box) {
      box = document.createElement('div');
      box.className = 'ml-geo-error';
      box.setAttribute('role', 'alert');
      box.style.cssText = 'margin:8px 0;padding:10px 14px;border-radius:10px;background:#FFF3E8;border:1px solid #4f7f79;color:#1f2b22;font-size:13px;line-height:1.5;';
      button.parentNode.insertAdjacentElement('afterend', box);
    }
    box.textContent = (err && err.code === 1
      ? "La localisation est bloquée par le navigateur. Ouvrez le site dans Chrome ou Edge et autorisez la position (icône à gauche de l'adresse)."
      : 'Position introuvable. Activez la localisation dans les paramètres de Windows puis réessayez.')
      + ' Vous pouvez aussi chercher votre adresse ou cliquer directement sur la carte.';
  }

  const REGION_CENTROIDS = [
    { region: 'Tunis', lat: 36.8065, lon: 10.1815 },
    { region: 'Ariana', lat: 36.8665, lon: 10.1647 },
    { region: 'Ben Arous', lat: 36.7531, lon: 10.2189 },
    { region: 'Manouba', lat: 36.8080, lon: 10.0972 },
    { region: 'Nabeul', lat: 36.4561, lon: 10.7376 },
    { region: 'Bizerte', lat: 37.2744, lon: 9.8739 },
    { region: 'Béja', lat: 36.7256, lon: 9.1817 },
    { region: 'Jendouba', lat: 36.5011, lon: 8.7802 },
    { region: 'Le Kef', lat: 36.1742, lon: 8.7049 },
    { region: 'Siliana', lat: 36.0849, lon: 9.3708 },
    { region: 'Zaghouan', lat: 36.4029, lon: 10.1429 },
    { region: 'Sousse', lat: 35.8256, lon: 10.6369 },
    { region: 'Monastir', lat: 35.7643, lon: 10.8113 },
    { region: 'Mahdia', lat: 35.5047, lon: 11.0622 },
    { region: 'Sfax', lat: 34.7406, lon: 10.7603 },
    { region: 'Kairouan', lat: 35.6781, lon: 10.0963 },
    { region: 'Kasserine', lat: 35.1676, lon: 8.8365 },
    { region: 'Sidi Bouzid', lat: 35.0382, lon: 9.4849 },
    { region: 'Gabès', lat: 33.8815, lon: 10.0982 },
    { region: 'Médenine', lat: 33.3549, lon: 10.5055 },
    { region: 'Tataouine', lat: 32.9297, lon: 10.4518 },
    { region: 'Gafsa', lat: 34.4250, lon: 8.7842 },
    { region: 'Tozeur', lat: 33.9197, lon: 8.1335 },
    { region: 'Kébili', lat: 33.7044, lon: 8.9690 }
  ];

  window.MEDLINK_ASSISTANTS = [
    { id: 'tunis', name: 'Équipe Tunis Centre', region: 'Tunis', lat: 36.8065, lon: 10.1815, phone: '71 190 100' },
    { id: 'ariana', name: 'Équipe Ariana / Nord', region: 'Ariana', lat: 36.8665, lon: 10.1647, phone: '71 190 102' },
    { id: 'benarous', name: 'Équipe Ben Arous / Sud', region: 'Ben Arous', lat: 36.7531, lon: 10.2189, phone: '71 190 104' },
    { id: 'nabeul', name: 'Équipe Nabeul / Cap Bon', region: 'Nabeul', lat: 36.4561, lon: 10.7376, phone: '72 190 200' },
    { id: 'bizerte', name: 'Équipe Bizerte', region: 'Bizerte', lat: 37.2744, lon: 9.8739, phone: '72 190 300' },
    { id: 'sousse', name: 'Équipe Sousse / Sahel', region: 'Sousse', lat: 35.8256, lon: 10.6369, phone: '73 190 400' },
    { id: 'monastir', name: 'Équipe Monastir', region: 'Monastir', lat: 35.7643, lon: 10.8113, phone: '73 190 410' },
    { id: 'sfax', name: 'Équipe Sfax', region: 'Sfax', lat: 34.7406, lon: 10.7603, phone: '74 190 500' },
    { id: 'kairouan', name: 'Équipe Kairouan', region: 'Kairouan', lat: 35.6781, lon: 10.0963, phone: '77 190 600' },
    { id: 'gabes', name: 'Équipe Gabès', region: 'Gabès', lat: 33.8815, lon: 10.0982, phone: '75 190 700' },
    { id: 'gafsa', name: 'Équipe Gafsa', region: 'Gafsa', lat: 34.4250, lon: 8.7842, phone: '76 190 800' },
    { id: 'medenine', name: 'Équipe Médenine / Djerba', region: 'Médenine', lat: 33.3549, lon: 10.5055, phone: '75 190 900' }
  ];

  function haversineKm(lat1, lon1, lat2, lon2) {
    const R = 6371;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
      Math.sin(dLon / 2) * Math.sin(dLon / 2);
    return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
  }

  function detectRegion(text, lat, lon) {
    const city = findLocalCity(text);
    if (city) {
      const parts = city.name.split(',');
      if (parts.length >= 3) return parts[1].trim();
      return parts[0].trim();
    }
    if (Number.isFinite(lat) && Number.isFinite(lon)) {
      let best = null;
      let bestD = Infinity;
      REGION_CENTROIDS.forEach((rc) => {
        const d = haversineKm(lat, lon, rc.lat, rc.lon);
        if (d < bestD) { bestD = d; best = rc.region; }
      });
      if (best && bestD < 120) return best;
    }
    return 'Autre région';
  }

  function resolveCoords(item) {
    const lat = parseFloat(item && item.lat);
    const lon = parseFloat(item && item.lon);
    if (Number.isFinite(lat) && Number.isFinite(lon) && (lat !== 0 || lon !== 0)) {
      return { lat, lon, approx: false };
    }
    const city = findLocalCity((item && (item.localisation || item.adresse)) || '');
    if (city) {
      return { lat: city.lat, lon: city.lon, approx: true };
    }
    return null;
  }

  function nearestAssistant(lat, lon) {
    if (!Number.isFinite(lat) || !Number.isFinite(lon)) return null;
    let best = null;
    let bestDist = Infinity;
    window.MEDLINK_ASSISTANTS.forEach((a) => {
      const d = haversineKm(lat, lon, a.lat, a.lon);
      if (d < bestDist) { bestDist = d; best = a; }
    });
    return best ? { assistant: best, distanceKm: bestDist } : null;
  }

  function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[c]);
  }

  function initReadOnlyMap(cfg) {
    const el = document.getElementById(cfg.mapId);
    if (!el) return;
    if (typeof L === 'undefined') {
      const q = encodeURIComponent(cfg.localisation || 'Tunisie');
      el.innerHTML = '<iframe title="Carte" style="width:100%;height:100%;border:0;border-radius:12px;" src="https://maps.google.com/maps?q=' + q + '&z=14&output=embed"></iframe>';
      return;
    }

    function renderMapWithCoords(coords) {
      el.innerHTML = '';
      const map = L.map(el).setView([coords.lat, coords.lon], 13);
      L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: '© Esri, OpenStreetMap'
      }).addTo(map);

      setTimeout(() => map.invalidateSize(), 150);
      setTimeout(() => map.invalidateSize(), 500);
      window.addEventListener('load', () => map.invalidateSize());

      const marker = L.circleMarker([coords.lat, coords.lon], {
        radius: 10, color: '#1f2b22', weight: 2.5, fillColor: '#4f7f79', fillOpacity: 0.92
      }).addTo(map);
      if (cfg.popupHtml) marker.bindPopup(cfg.popupHtml).openPopup();

      if (cfg.showNearestAssistant) {
        const near = nearestAssistant(coords.lat, coords.lon);
        if (near) {
          L.circleMarker([near.assistant.lat, near.assistant.lon], {
            radius: 8, color: '#ffffff', weight: 2, fillColor: '#1f2b22', fillOpacity: 0.95
          }).addTo(map).bindPopup('<b>' + escapeHtml(near.assistant.name) + '</b><br>Tél : ' + escapeHtml(near.assistant.phone));
          L.polyline([[coords.lat, coords.lon], [near.assistant.lat, near.assistant.lon]], {
            color: '#1f2b22', weight: 2, dashArray: '6, 6', opacity: 0.7
          }).addTo(map);
          const bounds = L.latLngBounds([[coords.lat, coords.lon], [near.assistant.lat, near.assistant.lon]]);
          map.fitBounds(bounds, { padding: [36, 36], maxZoom: 13 });
          if (cfg.infoId) {
            const infoEl = document.getElementById(cfg.infoId);
            if (infoEl) {
              infoEl.innerHTML = '📍 Assistant le plus proche : <strong>' + escapeHtml(near.assistant.name) + '</strong> (' + near.distanceKm.toFixed(1) + ' km · Tél : ' + escapeHtml(near.assistant.phone) + ')';
            }
          }
        }
      }
    }

    const coords = resolveCoords(cfg);
    if (coords) {
      renderMapWithCoords(coords);
      return;
    }

    const queryText = String(cfg.localisation || '').trim();
    if (queryText) {
      fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&accept-language=fr&q=' + encodeURIComponent(queryText))
        .then((r) => r.json())
        .then((data) => {
          if (Array.isArray(data) && data[0]) {
            renderMapWithCoords({ lat: parseFloat(data[0].lat), lon: parseFloat(data[0].lon), approx: false });
          } else {
            el.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#526163;font-size:13px;padding:16px;text-align:center;">Position GPS non renseignée pour cette fiche.</div>';
          }
        })
        .catch(() => {
          el.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#526163;font-size:13px;padding:16px;text-align:center;">Position GPS non renseignée pour cette fiche.</div>';
        });
      return;
    }

    el.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#526163;font-size:13px;padding:16px;text-align:center;">Position GPS non renseignée pour cette fiche.</div>';
  }

  function initPatientsMap(cfg) {
    const el = document.getElementById(cfg.mapId);
    if (!el || typeof L === 'undefined') return;
    const map = L.map(el).setView([34.0, 9.5], 6);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
      maxZoom: 19,
      attribution: '© Esri, OpenStreetMap'
    }).addTo(map);
    setTimeout(() => map.invalidateSize(), 150);
    setTimeout(() => map.invalidateSize(), 450);

    const pts = [];
    (cfg.patients || []).forEach((p) => {
      const c = resolveCoords(p);
      if (!c) return;
      pts.push([c.lat, c.lon]);
      const region = detectRegion(p.adresse, c.lat, c.lon);
      const html =
        '<div style="min-width:170px;font-family:Inter,sans-serif;">' +
        '<strong style="color:#1f2b22;font-size:14px;">' + escapeHtml(p.name) + '</strong>' +
        '<div style="font-size:12px;color:#526163;margin:4px 0;">📍 ' + escapeHtml(p.adresse) + ' (' + escapeHtml(region) + ')</div>' +
        '<div style="font-size:12px;color:#1f2b22;">📞 ' + escapeHtml(p.tel) + '</div>' +
        (p.url ? '<a href="' + escapeHtml(p.url) + '" style="display:inline-block;margin-top:6px;color:#4f7f79;font-weight:700;font-size:12px;">Voir la fiche →</a>' : '') +
        '</div>';
      L.circleMarker([c.lat, c.lon], {
        radius: 8, color: '#ffffff', weight: 2, fillColor: '#4f7f79', fillOpacity: 0.92
      }).addTo(map).bindPopup(html);
    });

    if (pts.length > 0) {
      map.fitBounds(L.latLngBounds(pts), { padding: [32, 32], maxZoom: 12 });
    }
  }

  function initDemandesGeoExplorer(cfg) {
    const mapEl = document.getElementById(cfg.mapId);
    const regionsEl = document.getElementById(cfg.regionsId);
    const assistantSel = document.getElementById(cfg.assistantSelectId);
    const radiusSel = document.getElementById(cfg.radiusSelectId);
    const gpsBtn = document.getElementById(cfg.gpsBtnId);
    const summaryEl = document.getElementById(cfg.summaryId);
    if (!mapEl || typeof L === 'undefined') return;

    const map = L.map(mapEl).setView([35.2, 9.8], 6);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
      maxZoom: 19,
      attribution: '© Esri, OpenStreetMap'
    }).addTo(map);
    setTimeout(() => map.invalidateSize(), 150);

    const layerGroup = L.layerGroup().addTo(map);
    const items = (cfg.demandes || []).map((d) => {
      const coords = resolveCoords(d);
      const region = detectRegion(d.localisation, coords ? coords.lat : NaN, coords ? coords.lon : NaN);
      return Object.assign({}, d, { coords, region });
    });

    // Compter les demandes par région
    const regionCounts = {};
    items.forEach((it) => {
      regionCounts[it.region] = (regionCounts[it.region] || 0) + 1;
    });

    let activeRegion = 'all';
    let customGps = null; // { lat, lon, name }

    if (assistantSel) {
      assistantSel.innerHTML = '<option value="">— Choisir un assistant / équipe —</option>' +
        window.MEDLINK_ASSISTANTS.map((a) =>
          '<option value="' + escapeHtml(a.id) + '">' + escapeHtml(a.name) + ' (' + escapeHtml(a.region) + ')</option>'
        ).join('');
    }

    if (regionsEl) {
      const sortedRegions = Object.keys(regionCounts).sort((a, b) => regionCounts[b] - regionCounts[a]);
      regionsEl.innerHTML = '<button type="button" class="geo-region-chip active" data-region="all">Toutes les régions (' + items.length + ')</button>' +
        sortedRegions.map((r) =>
          '<button type="button" class="geo-region-chip" data-region="' + escapeHtml(r) + '">' + escapeHtml(r) + ' (' + regionCounts[r] + ')</button>'
        ).join('');

      regionsEl.querySelectorAll('.geo-region-chip').forEach((btn) => {
        btn.addEventListener('click', () => {
          regionsEl.querySelectorAll('.geo-region-chip').forEach((b) => b.classList.remove('active'));
          btn.classList.add('active');
          activeRegion = btn.getAttribute('data-region') || 'all';
          render();
        });
      });
    }

    function getActiveAssistant() {
      if (customGps) return customGps;
      const id = assistantSel ? assistantSel.value : '';
      if (!id) return null;
      return window.MEDLINK_ASSISTANTS.find((a) => a.id === id) || null;
    }

    function prioColor(prio) {
      if (prio === 'Élevé') return '#DC2626';
      if (prio === 'Moyen') return '#D97706';
      return '#16805E';
    }

    function render() {
      layerGroup.clearLayers();
      const assistant = getActiveAssistant();
      const radiusKm = radiusSel && radiusSel.value !== 'all' ? parseFloat(radiusSel.value) : null;
      const distancesById = {};
      const boundsPts = [];
      let visibleCount = 0;

      if (assistant) {
        const aMarker = L.circleMarker([assistant.lat, assistant.lon], {
          radius: 10, color: '#ffffff', weight: 3, fillColor: '#1f2b22', fillOpacity: 1
        }).addTo(layerGroup);
        aMarker.bindPopup('<strong>🛡️ ' + escapeHtml(assistant.name) + '</strong>' + (assistant.phone ? '<br>📞 ' + escapeHtml(assistant.phone) : ''));
        boundsPts.push([assistant.lat, assistant.lon]);

        if (radiusKm && Number.isFinite(radiusKm)) {
          L.circle([assistant.lat, assistant.lon], {
            radius: radiusKm * 1000,
            color: '#1f2b22',
            weight: 1.5,
            dashArray: '6, 6',
            fillColor: '#4f7f79',
            fillOpacity: 0.08
          }).addTo(layerGroup);
        }
      }

      const matchingIds = new Set();
      items.forEach((it) => {
        const okRegion = activeRegion === 'all' || it.region === activeRegion;
        let dist = null;
        if (assistant && it.coords) {
          dist = haversineKm(assistant.lat, assistant.lon, it.coords.lat, it.coords.lon);
          distancesById[it.id] = dist;
        }
        const okRadius = !assistant || !radiusKm || (dist !== null && dist <= radiusKm);

        if (okRegion && okRadius) {
          matchingIds.add(String(it.id));
          visibleCount++;
          if (it.coords) {
            boundsPts.push([it.coords.lat, it.coords.lon]);
            const col = prioColor(it.priorite);
            const popup =
              '<div style="min-width:190px;font-family:Inter,sans-serif;">' +
              '<div style="font-weight:700;color:#1f2b22;font-size:13.5px;">' + escapeHtml(it.patient) + '</div>' +
              '<div style="font-size:12px;color:#526163;">' + escapeHtml(it.type) + ' · <b>' + escapeHtml(it.priorite) + '</b></div>' +
              '<div style="font-size:12px;color:#1f2b22;margin-top:4px;">📍 ' + escapeHtml(it.region) + ' — ' + escapeHtml(it.localisation) + '</div>' +
              (dist !== null ? '<div style="font-size:12px;color:#4f7f79;font-weight:700;margin-top:3px;">📏 ' + dist.toFixed(1) + ' km de l\'assistant</div>' : '') +
              (it.url ? '<a href="' + escapeHtml(it.url) + '" style="display:inline-block;margin-top:6px;color:#4f7f79;font-weight:700;font-size:12px;">Voir la demande →</a>' : '') +
              '</div>';
            L.circleMarker([it.coords.lat, it.coords.lon], {
              radius: 8, color: '#ffffff', weight: 2, fillColor: col, fillOpacity: 0.92
            }).addTo(layerGroup).bindPopup(popup);
          }
        }
      });

      if (boundsPts.length > 0) {
        map.fitBounds(L.latLngBounds(boundsPts), { padding: [34, 34], maxZoom: 12 });
      }

      if (summaryEl) {
        let msg = visibleCount + ' demande(s) affichée(s)';
        if (activeRegion !== 'all') msg += ' · Région : ' + activeRegion;
        if (assistant) msg += ' · Assistant : ' + assistant.name + (radiusKm ? ' (≤ ' + radiusKm + ' km)' : '');
        summaryEl.textContent = msg;
      }

      if (typeof cfg.onFilterChange === 'function') {
        cfg.onFilterChange({
          region: activeRegion,
          assistant: assistant,
          radiusKm: radiusKm,
          matchingIds: matchingIds,
          distancesById: distancesById,
          regionsById: items.reduce((acc, it) => { acc[it.id] = it.region; return acc; }, {})
        });
      }
    }

    if (assistantSel) {
      assistantSel.addEventListener('change', () => {
        customGps = null;
        render();
      });
    }
    if (radiusSel) {
      radiusSel.addEventListener('change', render);
    }
    if (gpsBtn && navigator.geolocation) {
      gpsBtn.addEventListener('click', () => {
        navigator.geolocation.getCurrentPosition(
          (pos) => {
            customGps = {
              id: 'gps',
              name: 'Ma position (Assistant)',
              region: 'GPS',
              lat: pos.coords.latitude,
              lon: pos.coords.longitude
            };
            if (assistantSel) assistantSel.value = '';
            render();
          },
          (err) => showGeoError(gpsBtn, err),
          { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
        );
      });
    }

    render();
  }

  window.medlinkGeo = {
    haversineKm,
    detectRegion,
    resolveCoords,
    nearestAssistant,
    initReadOnlyMap,
    initPatientsMap,
    initDemandesGeoExplorer
  };
})();
