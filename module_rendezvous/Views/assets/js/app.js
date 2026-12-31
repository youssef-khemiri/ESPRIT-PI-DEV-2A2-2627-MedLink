/**
 * Scripts JS — MEDLINK Module Rendez-vous
 * - Intro Hero Carousel (style Marzouk)
 * - Carte réelle Leaflet (Front Office & Back Office Picker)
 * - Calendrier interactif FullCalendar (Front Office & Back Office)
 * - Sélecteur intelligent de créneaux horaires
 * - Validation stricte (téléphone tunisien 8 chiffres)
 * - Graphiques Chart.js Back Office
 * - Chatbot Gemini IA + Réclamations intégrées
 */

document.addEventListener('DOMContentLoaded', () => {
    initHeaderControls();
    initCustomDatePicker();
    initHeroCarousel();
    initConsultationForm();
    initBackOfficeValidation();
    initAutoWhatsappOpen();
    initCabinetsMap();
    initDetailMap();
    initBackOfficeMapPicker();
    initCalendars();
    initBackOfficeCharts();
    initChatbotAndReclamations();
});

function initCustomDatePicker() {
    const hiddenInput = document.getElementById('date_rdv');
    const displayInput = document.getElementById('date_rdv_display');
    const openBtn = document.getElementById('openDateModalBtn');
    if (!hiddenInput || !displayInput) return;

    const monthsFr = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    const todayStr = hiddenInput.getAttribute('min') || new Date().toISOString().split('T')[0];

    const backdrop = document.createElement('div');
    backdrop.className = 'med-cal-backdrop';
    backdrop.innerHTML = `
        <div class="med-cal-modal" role="dialog" aria-modal="true" aria-label="Choisir une date">
            <div class="med-cal-head">
                <div>
                    <h3>Choisir une date</h3>
                    <div class="med-cal-selects">
                        <select id="medCalMonth"></select>
                        <select id="medCalYear"></select>
                    </div>
                </div>
                <div class="med-cal-badge" id="medCalBadge">01</div>
            </div>
            <div class="med-cal-weekdays">
                <span>DIM</span><span>LUN</span><span>MAR</span><span>MER</span><span>JEU</span><span>VEN</span><span>SAM</span>
            </div>
            <div class="med-cal-grid" id="medCalGrid"></div>
            <button type="button" class="med-cal-confirm" id="medCalConfirm">Confirmer</button>
        </div>
    `;
    document.body.appendChild(backdrop);

    const monthSel = backdrop.querySelector('#medCalMonth');
    const yearSel = backdrop.querySelector('#medCalYear');
    const grid = backdrop.querySelector('#medCalGrid');
    const badge = backdrop.querySelector('#medCalBadge');
    const confirmBtn = backdrop.querySelector('#medCalConfirm');

    monthsFr.forEach((m, i) => {
        const opt = document.createElement('option');
        opt.value = String(i);
        opt.textContent = m;
        monthSel.appendChild(opt);
    });

    const curYear = new Date().getFullYear();
    for (let y = curYear; y <= curYear + 3; y++) {
        const opt = document.createElement('option');
        opt.value = String(y);
        opt.textContent = String(y);
        yearSel.appendChild(opt);
    }

    let selectedStr = hiddenInput.value || todayStr;
    let viewYear = parseInt(selectedStr.split('-')[0], 10);
    let viewMonth = parseInt(selectedStr.split('-')[1], 10) - 1;

    function render() {
        monthSel.value = String(viewMonth);
        yearSel.value = String(viewYear);
        const selDay = selectedStr.split('-')[2] || '01';
        badge.textContent = selDay;

        grid.innerHTML = '';
        const firstDay = new Date(viewYear, viewMonth, 1).getDay();
        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

        for (let i = 0; i < firstDay; i++) {
            grid.appendChild(document.createElement('span'));
        }

        for (let d = 1; d <= daysInMonth; d++) {
            const mm = String(viewMonth + 1).padStart(2, '0');
            const dd = String(d).padStart(2, '0');
            const iso = `${viewYear}-${mm}-${dd}`;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'med-cal-day';
            if (new Date(viewYear, viewMonth, d).getDay() === 0) btn.classList.add('sunday');
            if (iso === selectedStr) btn.classList.add('selected');
            btn.textContent = dd;
            if (iso < todayStr) btn.disabled = true;
            btn.addEventListener('click', () => {
                selectedStr = iso;
                render();
            });
            grid.appendChild(btn);
        }
    }

    function openModal() {
        selectedStr = hiddenInput.value || todayStr;
        viewYear = parseInt(selectedStr.split('-')[0], 10);
        viewMonth = parseInt(selectedStr.split('-')[1], 10) - 1;
        render();
        backdrop.classList.add('open');
    }

    displayInput.addEventListener('click', openModal);
    openBtn?.addEventListener('click', openModal);
    backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) backdrop.classList.remove('open');
    });
    monthSel.addEventListener('change', () => {
        viewMonth = parseInt(monthSel.value, 10);
        render();
    });
    yearSel.addEventListener('change', () => {
        viewYear = parseInt(yearSel.value, 10);
        render();
    });
    confirmBtn.addEventListener('click', () => {
        hiddenInput.value = selectedStr;
        const [y, m, d] = selectedStr.split('-');
        displayInput.value = `${d}/${m}/${y}`;
        backdrop.classList.remove('open');
        hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
    });
}

function initAutoWhatsappOpen() {
    const card = document.getElementById('autoWhatsappDispatch');
    if (!card) return;
    const waUrl = card.dataset.waUrl;
    if (waUrl) {
        setTimeout(() => {
            window.open(waUrl, '_blank', 'noopener');
        }, 700);
    }
}

function initHeaderControls() {
    const drop = document.getElementById('modulesDropdown');
    const dropBtn = drop?.querySelector('.fo-dropdown-btn');
    if (drop && dropBtn) {
        dropBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = drop.classList.toggle('open');
            dropBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', () => {
            drop.classList.remove('open');
            dropBtn.setAttribute('aria-expanded', 'false');
        });
    }

    const seniorBtn = document.getElementById('seniorToggleBtn');
    if (seniorBtn) {
        seniorBtn.addEventListener('click', () => {
            const active = document.body.classList.toggle('senior-mode');
            seniorBtn.classList.toggle('active', active);
        });
    }

    document.querySelectorAll('.lang-switch .lang-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.lang-switch .lang-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            const lang = btn.dataset.lang || 'fr';
            document.documentElement.lang = lang;
            document.documentElement.dir = (lang === 'ar') ? 'rtl' : 'ltr';
        });
    });
}

/* =========================================================
   1. CARROUSEL INTRO HERO
   ========================================================= */
function initHeroCarousel() {
    const carousel = document.getElementById('heroCarousel');
    if (!carousel) return;

    const slides = Array.from(carousel.querySelectorAll('.hero-slide'));
    const dots = Array.from(document.querySelectorAll('#heroDots .hero-dot'));
    const captionEl = document.getElementById('heroSlideCaption');
    const prevBtn = document.getElementById('heroPrevBtn');
    const nextBtn = document.getElementById('heroNextBtn');
    const pauseBtn = document.getElementById('heroPauseBtn');
    if (!slides.length) return;

    let current = 0;
    let paused = false;

    function showSlide(idx) {
        current = (idx + slides.length) % slides.length;
        slides.forEach((s, i) => s.classList.toggle('active', i === current));
        dots.forEach((d, i) => d.classList.toggle('active', i === current));
        if (captionEl && slides[current].dataset.caption) {
            captionEl.innerHTML = '<i class="fa-solid fa-camera"></i> ' + slides[current].dataset.caption;
        }
    }

    prevBtn?.addEventListener('click', () => showSlide(current - 1));
    nextBtn?.addEventListener('click', () => showSlide(current + 1));
    dots.forEach((dot) => {
        dot.addEventListener('click', () => showSlide(parseInt(dot.dataset.index || '0', 10)));
    });

    pauseBtn?.addEventListener('click', () => {
        paused = !paused;
        pauseBtn.innerHTML = paused ? '<i class="fa-solid fa-play"></i>' : '<i class="fa-solid fa-pause"></i>';
    });

    setInterval(() => {
        if (!paused) showSlide(current + 1);
    }, 4200);
}

/* =========================================================
   2. FORMULAIRE RDV, CHIPS, CRÉNEAUX & VALIDATION TUNISIENNE
   ========================================================= */
function initConsultationForm() {
    const typeRadios = document.querySelectorAll('input[name="praticien_type"]');
    const medGroup = document.getElementById('medecinSelectGroup');
    const roleGroup = document.getElementById('roleSelectGroup');
    const medSelect = document.getElementById('medecin_id');
    const roleSelect = document.getElementById('role_medical_id');
    const consultForm = document.getElementById('consultationForm');
    const dateInput = document.getElementById('date_rdv');
    const heureInput = document.getElementById('heure_rdv');
    const slotContainer = document.getElementById('smartSlotPicker');

    function updateSelectedCard() {
        const card = document.getElementById('selectedPraticienCard');
        if (!card) return;
        const checked = document.querySelector('input[name="praticien_type"]:checked');
        const sel = (checked && checked.value === 'role') ? roleSelect : medSelect;
        if (!sel || !sel.options[sel.selectedIndex] || !sel.value) {
            card.style.display = 'none';
            return;
        }
        const opt = sel.options[sel.selectedIndex];
        document.getElementById('selPratName').textContent = opt.dataset.name || opt.textContent;
        document.getElementById('selPratMeta').textContent = opt.dataset.meta || '';
        document.getElementById('selPratHoraires').textContent = opt.dataset.horaires || '';
        document.getElementById('selPratZone').textContent = opt.dataset.zone || '';
        document.getElementById('selPratTarif').textContent = opt.dataset.tarif ? ('Tarif : ' + opt.dataset.tarif) : '';
        card.style.display = 'flex';
    }

    function syncChips(sel) {
        if (!sel) return;
        const list = document.querySelector(`.praticien-quick-list[data-target="${sel.id}"]`);
        if (!list) return;
        list.querySelectorAll('.praticien-chip').forEach((chip) => {
            chip.classList.toggle('active', chip.dataset.id === sel.value);
        });
    }

    async function loadSmartSlots() {
        if (!slotContainer || !dateInput) return;
        const checked = document.querySelector('input[name="praticien_type"]:checked');
        const isRole = checked && checked.value === 'role';
        const medId = !isRole && medSelect ? medSelect.value : '';
        const roleId = isRole && roleSelect ? roleSelect.value : '';
        const dateVal = dateInput.value;

        if (!dateVal || (!medId && !roleId)) {
            slotContainer.innerHTML = '<small style="color:#5B657A;">Sélectionnez un praticien disponible et une date pour afficher les créneaux.</small>';
            return;
        }

        const excludeId = consultForm?.dataset.excludeId || '';
        const qs = new URLSearchParams({
            space: 'front',
            controller: 'consultation',
            action: 'slots_ajax',
            date_rdv: dateVal,
            medecin_id: medId,
            role_medical_id: roleId,
            exclude_id: excludeId
        });

        try {
            const res = await fetch('index.php?' + qs.toString());
            const data = await res.json();
            const booked = data.booked || [];
            const start = data.start || '08:30';
            const end = data.end || '17:30';

            const slots = buildTimeSlots(start, end, 30);
            if (!slots.length) {
                slotContainer.innerHTML = '<small style="color:#5B657A;">Aucun créneau configuré.</small>';
                return;
            }

            slotContainer.innerHTML = '';
            slots.forEach((t) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                const isBooked = booked.includes(t);
                btn.className = 'slot-pill' + (isBooked ? ' booked' : '') + (heureInput && heureInput.value === t ? ' selected' : '');
                btn.textContent = t + (isBooked ? ' (Occupé)' : '');
                btn.disabled = isBooked;
                if (!isBooked) {
                    btn.addEventListener('click', () => {
                        if (heureInput) heureInput.value = t;
                        slotContainer.querySelectorAll('.slot-pill').forEach((p) => p.classList.remove('selected'));
                        btn.classList.add('selected');
                    });
                }
                slotContainer.appendChild(btn);
            });
        } catch (err) {
            slotContainer.innerHTML = '';
        }
    }

    function syncTypeVisibility() {
        const checked = document.querySelector('input[name="praticien_type"]:checked');
        if (!checked || !medGroup || !roleGroup) return;
        medGroup.style.display = checked.value === 'medecin' ? 'block' : 'none';
        roleGroup.style.display = checked.value === 'role' ? 'block' : 'none';
        updateSelectedCard();
        loadSmartSlots();
    }

    document.querySelectorAll('.praticien-quick-list').forEach((list) => {
        const sel = document.getElementById(list.dataset.target);
        if (!sel) return;
        list.querySelectorAll('.praticien-chip').forEach((chip) => {
            chip.addEventListener('click', () => {
                sel.value = chip.dataset.id;
                syncChips(sel);
                updateSelectedCard();
                loadSmartSlots();
            });
        });
    });

    medSelect?.addEventListener('change', () => { syncChips(medSelect); updateSelectedCard(); loadSmartSlots(); });
    roleSelect?.addEventListener('change', () => { syncChips(roleSelect); updateSelectedCard(); loadSmartSlots(); });
    dateInput?.addEventListener('change', loadSmartSlots);
    heureInput?.addEventListener('change', loadSmartSlots);
    typeRadios.forEach((r) => r.addEventListener('change', syncTypeVisibility));
    syncTypeVisibility();

    if (consultForm) {
        consultForm.addEventListener('submit', (e) => {
            clearErrors(consultForm);
            let valid = true;

            const type = consultForm.querySelector('input[name="praticien_type"]:checked')?.value || 'medecin';
            const medId = medSelect?.value || '';
            const roleId = roleSelect?.value || '';
            const nom = consultForm.querySelector('#patient_nom')?.value.trim() || '';
            const telRaw = (consultForm.querySelector('#patient_telephone')?.value || '').replace(/[^0-9]/g, '');
            const email = consultForm.querySelector('#patient_email')?.value.trim() || '';
            const loc = consultForm.querySelector('#patient_localisation')?.value.trim() || '';
            const dateRdv = dateInput?.value || '';
            const heureRdv = heureInput?.value || '';
            const motif = consultForm.querySelector('#motif')?.value.trim() || '';

            if (type === 'medecin' && !medId) {
                showFieldError('medecin_id', 'Veuillez sélectionner un médecin disponible.');
                valid = false;
            }
            if (type === 'role' && !roleId) {
                showFieldError('role_medical_id', 'Veuillez sélectionner un rôle médical disponible.');
                valid = false;
            }
            if (nom.length < 3) {
                showFieldError('patient_nom', 'Le nom complet doit contenir au moins 3 caractères.');
                valid = false;
            }
            if (!/^\d{8}$/.test(telRaw)) {
                showFieldError('patient_telephone', 'Numéro tunisien invalide : saisissez exactement 8 chiffres (ex : 20123456).');
                valid = false;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showFieldError('patient_email', 'Adresse e-mail invalide (ex : nom@domaine.tn).');
                valid = false;
            }
            if (loc.length < 2) {
                showFieldError('patient_localisation', 'Indiquez votre ville ou zone géographique.');
                valid = false;
            }
            const todayStr = new Date().toISOString().split('T')[0];
            if (!dateRdv || dateRdv < todayStr) {
                showFieldError('date_rdv', "La date doit être égale ou postérieure à aujourd'hui.");
                valid = false;
            }
            if (!heureRdv || heureRdv < '08:00' || heureRdv > '20:00') {
                showFieldError('heure_rdv', 'Horaire accepté : entre 08:00 et 20:00.');
                valid = false;
            }
            if (motif.length < 5) {
                showFieldError('motif', 'Décrivez votre motif en au moins 5 caractères.');
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    }
}

function buildTimeSlots(startHHMM, endHHMM, stepMinutes) {
    const [sh, sm] = startHHMM.split(':').map(Number);
    const [eh, em] = endHHMM.split(':').map(Number);
    if (isNaN(sh) || isNaN(eh)) return [];
    let cur = sh * 60 + (sm || 0);
    const end = eh * 60 + (em || 0);
    const out = [];
    while (cur <= end) {
        const hh = String(Math.floor(cur / 60)).padStart(2, '0');
        const mm = String(cur % 60).padStart(2, '0');
        out.push(`${hh}:${mm}`);
        cur += stepMinutes;
    }
    return out;
}

/* =========================================================
   3. VALIDATION BACK OFFICE (8 CHIFFRES TUNISIENS)
   ========================================================= */
function initBackOfficeValidation() {
    document.querySelectorAll('.js-validate-praticien').forEach((form) => {
        form.addEventListener('submit', (e) => {
            clearErrors(form);
            let valid = true;

            const nomEl = form.querySelector('[name="nom"]');
            const prenomEl = form.querySelector('[name="prenom"]');
            const telEl = form.querySelector('[name="telephone"]');
            const emailEl = form.querySelector('[name="email"]');
            const tarifEl = form.querySelector('[name="tarif"]');

            const nom = nomEl?.value.trim() || '';
            const prenom = prenomEl?.value.trim() || '';
            const tel = (telEl?.value || '').replace(/[^0-9]/g, '');
            const email = emailEl?.value.trim() || '';
            const tarif = parseFloat(tarifEl?.value || '0');

            if (nom.length < 2 || prenom.length < 2) {
                showElementError(nomEl, 'Nom et prénom requis (minimum 2 caractères).');
                valid = false;
            }
            if (!/^\d{8}$/.test(tel)) {
                showElementError(telEl, 'Le numéro tunisien doit contenir exactement 8 chiffres (ex : 22334455).');
                valid = false;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showElementError(emailEl, 'Adresse e-mail invalide.');
                valid = false;
            }
            if (isNaN(tarif) || tarif <= 0) {
                showElementError(tarifEl, 'Le tarif doit être supérieur à 0 DT.');
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    });
}

/* =========================================================
   4. CARTE RÉELLE LEAFLET (FRONT OFFICE + DETAILS + BACK OFFICE)
   ========================================================= */
function initCabinetsMap() {
    const mapEl = document.getElementById('cabinetsMap');
    if (!mapEl || typeof L === 'undefined') return;

    let markersData = [];
    try {
        markersData = JSON.parse(mapEl.dataset.markers || '[]');
    } catch (e) {
        markersData = [];
    }

    const map = L.map(mapEl).setView([36.8065, 10.1815], 7);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri'
    }).addTo(map);

    const bounds = [];
    markersData.forEach((m) => {
        if (!m.lat || !m.lng) return;
        const color = m.dispo ? (m.kind === 'medecin' ? '#3f6660' : '#16805E') : '#5B657A';
        const marker = L.circleMarker([m.lat, m.lng], {
            radius: 10,
            fillColor: color,
            color: '#0f110d',
            weight: 2,
            opacity: 1,
            fillOpacity: 0.92,
            bubblingMouseEvents: false
        }).addTo(map);

        const popupHtml = `
            <div style="font-family:'DM Sans',sans-serif;min-width:200px;">
                <strong style="color:#0f110d;font-size:14px;">${escapeHtml(m.name)}</strong><br>
                <span style="color:#3f6660;font-weight:700;font-size:11px;">${escapeHtml(m.meta)}</span><br>
                <div style="font-size:12px;margin:5px 0;color:#5B657A;">
                    <i class="fa-solid fa-location-dot"></i> ${escapeHtml(m.zone)} — ${escapeHtml(m.adresse)}<br>
                    <i class="fa-regular fa-clock"></i> ${escapeHtml(m.horaires)}<br>
                    <i class="fa-brands fa-whatsapp"></i> ${escapeHtml(m.tel)} · <strong>${escapeHtml(m.tarif)}</strong>
                </div>
                <div style="display:flex;gap:6px;margin-top:8px;">
                    <a href="${m.detailUrl}" style="background:#F4F1EA;color:#0f110d;padding:5px 9px;border-radius:6px;font-size:11px;font-weight:700;">Fiche</a>
                    ${m.dispo ? `<a href="${m.bookUrl}" style="background:#3f6660;color:#fff;padding:5px 9px;border-radius:6px;font-size:11px;font-weight:700;">Prendre RDV</a>` : ''}
                    <a href="https://www.google.com/maps/search/?api=1&query=${m.lat},${m.lng}" target="_blank" rel="noopener" style="background:#0f110d;color:#fff;padding:5px 9px;border-radius:6px;font-size:11px;font-weight:700;">Itinéraire</a>
                </div>
            </div>`;
        marker.bindPopup(popupHtml);
        bounds.push([m.lat, m.lng]);
    });

    if (bounds.length) {
        map.fitBounds(bounds, { padding: [36, 36], maxZoom: 13 });
    }

    // Position du patient : GPS, adresse saisie, clic sur la carte ou marqueur déplacé.
    const locateBtn = document.getElementById('btnLocateMe');
    const geoInfo = document.getElementById('geoStatusInfo');
    const addressForm = document.getElementById('geoAddressForm');
    const addressInput = document.getElementById('geoAddressInput');
    let userMarker = null;
    let accuracyCircle = null;

    const say = (html) => { if (geoInfo) geoInfo.innerHTML = html; };

    function setUserPosition(lat, lng, label, accuracy) {
        if (!userMarker) {
            userMarker = L.marker([lat, lng], { draggable: true, zIndexOffset: 1000 }).addTo(map);
            userMarker.on('dragend', () => {
                const p = userMarker.getLatLng();
                setUserPosition(p.lat, p.lng, 'Position ajustée');
            });
        }
        userMarker.setLatLng([lat, lng]).bindPopup('<strong>Vous êtes ici</strong>').openPopup();
        if (accuracyCircle) { map.removeLayer(accuracyCircle); accuracyCircle = null; }
        if (accuracy > 100) {
            accuracyCircle = L.circle([lat, lng], { radius: accuracy, color: '#1f2b22', weight: 1, fillOpacity: 0.08, interactive: false }).addTo(map);
        }
        map.setView([lat, lng], Math.max(map.getZoom(), 12));

        const nearest = markersData
            .filter((m) => m.lat && m.lng)
            .map((m) => ({ m, km: haversineKm(lat, lng, m.lat, m.lng) }))
            .sort((x, y) => x.km - y.km)
            .slice(0, 3)
            .map(({ m, km }) => `<a href="${m.detailUrl}"><strong>${escapeHtml(m.name)}</strong></a> (${escapeHtml(m.meta)}, ${escapeHtml(m.zone)}) — ${km.toFixed(1)} km`);
        const precision = accuracy > 1000 ? ` Précision approximative (${(accuracy / 1000).toFixed(0)} km) : déplacez le marqueur si besoin.` : '';
        say(`<i class="fa-solid fa-check-circle" style="color:#16805E;"></i> ${label}.${precision}<br>Les plus proches : ${nearest.join(' · ') || 'aucun praticien sur la carte'}`);
    }

    locateBtn?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            say('Votre navigateur ne permet pas la géolocalisation. Saisissez votre adresse ou cliquez sur la carte.');
            return;
        }
        say('Recherche de votre position...');
        navigator.geolocation.getCurrentPosition(
            (pos) => setUserPosition(pos.coords.latitude, pos.coords.longitude, 'Position détectée', pos.coords.accuracy),
            (err) => {
                const why = err.code === 1
                    ? "L'accès à la position est refusé : autorisez-le dans le navigateur (icône à gauche de l'adresse)"
                    : 'Votre position est introuvable : vérifiez que la localisation de Windows est activée';
                say(`${why}. Vous pouvez aussi saisir votre adresse ou cliquer sur la carte.`);
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
        );
    });

    addressForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const query = addressInput.value.trim();
        if (!query) return;
        say('Recherche de l\'adresse...');
        try {
            const res = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=tn&q=' + encodeURIComponent(query));
            const found = await res.json();
            if (!found.length) {
                say('Adresse introuvable en Tunisie. Essayez la ville seule, ou cliquez sur la carte.');
                return;
            }
            setUserPosition(parseFloat(found[0].lat), parseFloat(found[0].lon), 'Adresse trouvée');
        } catch (error) {
            say('La recherche d\'adresse est indisponible. Cliquez sur la carte pour placer votre position.');
        }
    });

    // Un clic qui ferme une bulle ne déplace pas la position.
    let popupWasOpen = false;
    map.on('preclick', () => { popupWasOpen = !!(map._popup && map._popup.isOpen()); });
    map.on('click', (e) => {
        if (!popupWasOpen) setUserPosition(e.latlng.lat, e.latlng.lng, 'Position choisie sur la carte');
    });
}

function initDetailMap() {
    const el = document.getElementById('detailMap');
    if (!el || typeof L === 'undefined') return;
    const lat = parseFloat(el.dataset.lat || '36.8065');
    const lng = parseFloat(el.dataset.lng || '10.1815');
    const map = L.map(el).setView([lat, lng], 14);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri'
    }).addTo(map);
    L.marker([lat, lng]).addTo(map)
        .bindPopup(`<strong>${escapeHtml(el.dataset.title || '')}</strong><br>${escapeHtml(el.dataset.addr || '')}`)
        .openPopup();
}

function initBackOfficeMapPicker() {
    const el = document.getElementById('boMapPicker');
    if (!el || typeof L === 'undefined') return;
    const latIn = document.getElementById('boLatInput');
    const lngIn = document.getElementById('boLngInput');
    const locIn = document.getElementById('boLocInput');
    const addrIn = document.getElementById('boAddrInput');
    const geoBtn = document.getElementById('boGeocodeBtn');

    const initLat = parseFloat(el.dataset.lat || '36.8065');
    const initLng = parseFloat(el.dataset.lng || '10.1815');
    const map = L.map(el).setView([initLat, initLng], 12);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri'
    }).addTo(map);

    let marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);

    function setCoords(lat, lng) {
        marker.setLatLng([lat, lng]);
        if (latIn) latIn.value = lat.toFixed(6);
        if (lngIn) lngIn.value = lng.toFixed(6);
    }

    map.on('click', (e) => setCoords(e.latlng.lat, e.latlng.lng));
    marker.on('dragend', () => {
        const p = marker.getLatLng();
        setCoords(p.lat, p.lng);
    });

    geoBtn?.addEventListener('click', async () => {
        const q = [addrIn?.value.trim(), locIn?.value.trim(), 'Tunisia'].filter(Boolean).join(', ');
        if (!q) return;
        try {
            const res = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(q));
            const arr = await res.json();
            if (arr && arr.length) {
                const lat = parseFloat(arr[0].lat);
                const lng = parseFloat(arr[0].lon);
                setCoords(lat, lng);
                map.setView([lat, lng], 14);
            }
        } catch (err) {
            // Silencieux si hors ligne
        }
    });
}

/* =========================================================
   5. CALENDRIERS INTERACTIFS FULLCALENDAR
   ========================================================= */
function initCalendars() {
    if (typeof FullCalendar === 'undefined') return;

    const frontCalEl = document.getElementById('rdvCalendar');
    if (frontCalEl) {
        let events = [];
        try { events = JSON.parse(frontCalEl.dataset.events || '[]'); } catch (e) {}
        const cal = new FullCalendar.Calendar(frontCalEl, {
            initialView: 'dayGridMonth',
            locale: 'fr',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,listWeek'
            },
            buttonText: { today: "Aujourd'hui", month: 'Mois', week: 'Semaine', list: 'Liste' },
            events: events,
            dateClick: (info) => {
                const today = new Date().toISOString().split('T')[0];
                if (info.dateStr >= today) {
                    window.location.href = 'index.php?space=front&controller=consultation&action=form&date=' + encodeURIComponent(info.dateStr);
                }
            }
        });
        cal.render();
    }

    const boCalEl = document.getElementById('boCalendar');
    if (boCalEl) {
        let events = [];
        try { events = JSON.parse(boCalEl.dataset.events || '[]'); } catch (e) {}
        const cal = new FullCalendar.Calendar(boCalEl, {
            initialView: 'dayGridMonth',
            locale: 'fr',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,listWeek'
            },
            buttonText: { today: "Aujourd'hui", month: 'Mois', list: 'Liste' },
            events: events
        });
        cal.render();
    }
}

/* =========================================================
   6. GRAPHIQUES CHART.JS BACK OFFICE
   ========================================================= */
function initBackOfficeCharts() {
    if (typeof Chart === 'undefined') return;

    const barEl = document.getElementById('boMonthlyChart');
    if (barEl) {
        const labels = JSON.parse(barEl.dataset.labels || '[]');
        const values = JSON.parse(barEl.dataset.values || '[]');
        new Chart(barEl, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Consultations',
                    data: values,
                    backgroundColor: '#3f6660',
                    borderRadius: 6,
                    barThickness: 36
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    const donutEl = document.getElementById('boDonutChart');
    if (donutEl) {
        const labels = JSON.parse(donutEl.dataset.labels || '[]');
        const values = JSON.parse(donutEl.dataset.values || '[]');
        new Chart(donutEl, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: ['#0f110d', '#0E7C5B', '#3a4a3d', '#3f6660'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: {
                    legend: { position: 'right' }
                }
            }
        });
    }
}

/* =========================================================
   7. CHATBOT IA GEMINI + RÉCLAMATION INTÉGRÉE
   ========================================================= */
function initChatbotAndReclamations() {
    const aiTrigger = document.getElementById('aiFloatingTrigger');
    const aiPopup = document.getElementById('aiChatPopup');
    const aiClose = document.getElementById('aiChatClose');
    const aiForm = document.getElementById('aiChatForm');
    const aiInput = document.getElementById('aiChatInput');
    const aiMessages = document.getElementById('aiChatMessages');
    const tabBtns = document.querySelectorAll('.ai-tab-btn');
    const tabChat = document.getElementById('aiTabChat');
    const tabRec = document.getElementById('aiTabReclamation');
    const recForm = document.getElementById('aiReclamationForm');

    const chatHistory = [];

    aiTrigger?.addEventListener('click', () => aiPopup?.classList.toggle('open'));
    aiClose?.addEventListener('click', () => aiPopup?.classList.remove('open'));

    document.querySelectorAll('.js-open-ai-chat').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (aiPopup) {
                aiPopup.classList.add('open');
                aiInput?.focus();
            }
        });
    });

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            tabBtns.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            const isRec = btn.dataset.tab === 'reclamation';
            if (tabChat) tabChat.style.display = isRec ? 'none' : 'block';
            if (tabRec) tabRec.style.display = isRec ? 'block' : 'none';
        });
    });

    if (aiForm && aiInput && aiMessages) {
        aiForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const text = aiInput.value.trim();
            if (!text) return;

            appendAiMessage(aiMessages, text, 'ai-user');
            chatHistory.push({ role: 'user', text });
            aiInput.value = '';

            const zoneInput = document.getElementById('filterLocalisation')?.value || '';
            try {
                const res = await fetch('index.php?space=front&controller=consultation&action=ai_chat', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ message: text, localisation: zoneInput, history: chatHistory })
                });
                const json = await res.json();
                const reply = json.reply || 'Je reste à votre écoute.';
                appendAiMessage(aiMessages, reply, 'ai-bot');
                chatHistory.push({ role: 'model', text: reply });
            } catch (err) {
                appendAiMessage(aiMessages, "Connexion momentanément interrompue. En cas d'urgence vitale en Tunisie, appelez le 190.", 'ai-bot');
            }
        });
    }

    if (recForm) {
        recForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fb = document.getElementById('recFeedback');
            const payload = {
                patient_nom: document.getElementById('recNom')?.value.trim() || '',
                patient_email: document.getElementById('recEmail')?.value.trim() || '',
                patient_localisation: document.getElementById('recZone')?.value.trim() || '',
                sujet: document.getElementById('recSujet')?.value.trim() || '',
                description: document.getElementById('recDesc')?.value.trim() || ''
            };
            try {
                const res = await fetch('index.php?space=front&controller=consultation&action=ai_reclamation', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (fb) {
                    fb.style.display = 'block';
                    fb.style.color = json.ok ? '#16805E' : '#C9352B';
                    fb.textContent = json.ok ? json.reply : (json.error || 'Veuillez vérifier vos champs.');
                }
                if (json.ok) recForm.reset();
            } catch (err) {
                if (fb) {
                    fb.style.display = 'block';
                    fb.style.color = '#C9352B';
                    fb.textContent = "Erreur lors de l'envoi de la réclamation.";
                }
            }
        });
    }
}

/* =========================================================
   UTILITAIRES
   ========================================================= */
function appendAiMessage(container, text, className) {
    const div = document.createElement('div');
    div.className = 'ai-msg ' + className;
    div.textContent = text;
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}

function showFieldError(fieldId, msg) {
    const input = document.getElementById(fieldId);
    if (!input) return;
    input.classList.add('input-invalid');
    const span = document.createElement('span');
    span.className = 'field-error';
    span.textContent = msg;
    input.parentElement.appendChild(span);
}

function showElementError(input, msg) {
    if (!input) return;
    input.classList.add('input-invalid');
    const span = document.createElement('span');
    span.className = 'field-error';
    span.textContent = msg;
    input.parentElement.appendChild(span);
}

function clearErrors(form) {
    form.querySelectorAll('.field-error').forEach((el) => el.remove());
    form.querySelectorAll('.input-invalid').forEach((el) => el.classList.remove('input-invalid'));
}

function haversineKm(lat1, lon1, lat2, lon2) {
    const R = 6371;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat / 2) ** 2
        + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLon / 2) ** 2;
    return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}
