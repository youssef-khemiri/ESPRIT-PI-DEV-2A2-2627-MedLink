    </main>
</div>

<!-- Lightbox galerie photos multiples -->
<div class="gallery-modal" id="gallery-modal" hidden role="dialog" aria-modal="true" aria-label="Galerie photos du don">
    <div class="gallery-backdrop" id="gallery-backdrop"></div>
    <div class="gallery-dialog">
        <button type="button" class="gallery-close" id="gallery-close" aria-label="Fermer"><i class="fas fa-times"></i></button>
        <div class="gallery-stage">
            <button type="button" class="gallery-nav gallery-prev" id="gallery-prev" aria-label="Photo précédente"><i class="fas fa-chevron-left"></i></button>
            <img id="gallery-main-img" src="" alt="">
            <button type="button" class="gallery-nav gallery-next" id="gallery-next" aria-label="Photo suivante"><i class="fas fa-chevron-right"></i></button>
        </div>
        <div class="gallery-caption">
            <strong id="gallery-title"></strong>
            <span id="gallery-counter"></span>
        </div>
        <div class="gallery-thumbs" id="gallery-thumbs"></div>
    </div>
</div>

<?php require __DIR__ . '/chatbot.php'; ?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    // Slider vertical entre les pages (en bas de page -> suivante, en haut -> précédente)
    // La navbar reste composée de simples boutons cliquables (sans swipe ni curseur glissant).
    (function () {
        <?php if (($zone ?? 'front') === 'front'): ?>
        var navLinks = Array.prototype.slice.call(document.querySelectorAll('.ml-nav-tab[data-nav-page]'));
        if (navLinks.length < 2) return;

        var activeIdx = navLinks.findIndex(function (el) { return el.classList.contains('is-active'); });
        if (activeIdx === -1) return;

        var mainEl = document.querySelector('main.main');
        var isNavigating = false;
        var overAccum = 0;
        var overResetTimer = null;
        var SLIDE_DIR_KEY = 'medlink_page_slide_vdir';

        // Animation d'entrée verticale à l'arrivée sur la nouvelle page
        try {
            var incomingDir = parseInt(sessionStorage.getItem(SLIDE_DIR_KEY) || '0', 10);
            sessionStorage.removeItem(SLIDE_DIR_KEY);
            if (mainEl && incomingDir !== 0) {
                var startY = incomingDir > 0 ? 64 : -64;
                mainEl.style.transition = 'none';
                mainEl.style.transform = 'translateY(' + startY + 'px)';
                mainEl.style.opacity = '0.35';
                mainEl.offsetHeight;
                mainEl.style.transition = 'transform 0.34s cubic-bezier(.22,.61,.36,1), opacity 0.28s ease';
                mainEl.style.transform = 'translateY(0)';
                mainEl.style.opacity = '1';
                setTimeout(function () {
                    mainEl.style.transition = '';
                    mainEl.style.transform = '';
                    mainEl.style.opacity = '';
                }, 380);
            }
        } catch (err) {}

        function isIgnoredTarget(el) {
            if (!el || !el.closest) return false;
            return !!el.closest('.leaflet-container, .table-wrap, .ml-header, input, textarea, select, .chatbot-panel, .gallery-modal, .notif-dropdown');
        }

        function atTop() {
            return (window.scrollY || document.documentElement.scrollTop || 0) <= 2;
        }

        function atBottom() {
            var scrollY = window.scrollY || document.documentElement.scrollTop || 0;
            var docH = Math.max(document.body.scrollHeight, document.documentElement.scrollHeight);
            return (scrollY + window.innerHeight) >= (docH - 6);
        }

        function resetPageOffset() {
            if (!mainEl || isNavigating) return;
            mainEl.style.transition = 'transform 0.22s ease, opacity 0.22s ease';
            mainEl.style.transform = 'translateY(0)';
            mainEl.style.opacity = '1';
            setTimeout(function () {
                if (!isNavigating && mainEl) {
                    mainEl.style.transition = '';
                    mainEl.style.transform = '';
                    mainEl.style.opacity = '';
                }
            }, 240);
        }

        function slideToPage(targetIdx, dir) {
            if (isNavigating || targetIdx < 0 || targetIdx >= navLinks.length) {
                resetPageOffset();
                return;
            }
            isNavigating = true;
            var targetUrl = navLinks[targetIdx].getAttribute('href');
            if (!targetUrl) { isNavigating = false; resetPageOffset(); return; }

            // Mise à jour immédiate du bouton actif de la navbar
            navLinks.forEach(function (t, i) { t.classList.toggle('is-active', i === targetIdx); });
            try { sessionStorage.setItem(SLIDE_DIR_KEY, String(dir)); } catch (err) {}

            if (mainEl) {
                mainEl.style.transition = 'transform 0.28s cubic-bezier(.22,.61,.36,1), opacity 0.24s ease';
                mainEl.style.transform = 'translateY(' + (dir > 0 ? '-90px' : '90px') + ')';
                mainEl.style.opacity = '0.2';
            }
            setTimeout(function () {
                window.location.href = targetUrl;
            }, 250);
        }

        // Scroll molette / touchpad vertical en bout de page
        window.addEventListener('wheel', function (e) {
            if (isNavigating || isIgnoredTarget(e.target)) return;
            if (Math.abs(e.deltaY) <= Math.abs(e.deltaX)) return;

            var goingDown = e.deltaY > 0 && atBottom() && activeIdx < navLinks.length - 1;
            var goingUp   = e.deltaY < 0 && atTop()    && activeIdx > 0;

            if (!goingDown && !goingUp) {
                overAccum = 0;
                return;
            }

            overAccum += e.deltaY;
            clearTimeout(overResetTimer);

            if (mainEl) {
                var preview = Math.max(-60, Math.min(60, -overAccum * 0.28));
                mainEl.style.transition = 'none';
                mainEl.style.transform = 'translateY(' + preview + 'px)';
            }

            overResetTimer = setTimeout(function () {
                overAccum = 0;
                resetPageOffset();
            }, 200);

            var threshold = 180;
            if (overAccum > threshold && goingDown) {
                overAccum = 0;
                clearTimeout(overResetTimer);
                slideToPage(activeIdx + 1, 1);
            } else if (overAccum < -threshold && goingUp) {
                overAccum = 0;
                clearTimeout(overResetTimer);
                slideToPage(activeIdx - 1, -1);
            }
        }, { passive: true });

        // Swipe tactile vertical mobile en bout de page
        var ty0 = 0, tStarted = false;
        window.addEventListener('touchstart', function (e) {
            if (isNavigating || isIgnoredTarget(e.target) || !e.touches || !e.touches.length) return;
            ty0 = e.touches[0].clientY;
            tStarted = true;
        }, { passive: true });

        window.addEventListener('touchend', function (e) {
            if (!tStarted || isNavigating || !e.changedTouches || !e.changedTouches.length) return;
            tStarted = false;
            var dy = e.changedTouches[0].clientY - ty0;
            if (dy < -105 && atBottom() && activeIdx < navLinks.length - 1) {
                slideToPage(activeIdx + 1, 1);
            } else if (dy > 105 && atTop() && activeIdx > 0) {
                slideToPage(activeIdx - 1, -1);
            }
        }, { passive: true });
        <?php endif; ?>
    })();

    // Calendrier MEDLINK unifié (modale pour tous les input[type="date"] + mode inline pour #rdv-calendar-bar)
    (function () {
        var MONTHS = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
        var DAYS   = ['DIM','LUN','MAR','MER','JEU','VEN','SAM'];

        function pad2(n) { return n < 10 ? '0' + n : '' + n; }
        function toIso(y, m, d) { return y + '-' + pad2(m + 1) + '-' + pad2(d); }
        function parseIso(str) {
            var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(str || ''));
            if (!m) return null;
            return new Date(parseInt(m[1], 10), parseInt(m[2], 10) - 1, parseInt(m[3], 10));
        }

        function buildCalendar(container, opts) {
            var selectedDate = parseIso(opts.initialDate) || new Date();
            var viewYear  = selectedDate.getFullYear();
            var viewMonth = selectedDate.getMonth();
            var minIso    = opts.min || '';

            var card = document.createElement('div');
            card.className = 'ml-cal-card' + (opts.inline ? ' is-inline' : '');

            var head = document.createElement('div');
            head.className = 'ml-cal-head';

            var headLeft = document.createElement('div');
            var title = document.createElement('h3');
            title.className = 'ml-cal-title';
            title.textContent = 'Choisir une date';
            headLeft.appendChild(title);

            var selects = document.createElement('div');
            selects.className = 'ml-cal-selects';

            var monthSel = document.createElement('select');
            monthSel.className = 'ml-cal-select';
            monthSel.setAttribute('aria-label', 'Mois');
            MONTHS.forEach(function (nm, idx) {
                var o = document.createElement('option');
                o.value = idx; o.textContent = nm;
                monthSel.appendChild(o);
            });

            var yearSel = document.createElement('select');
            yearSel.className = 'ml-cal-select';
            yearSel.setAttribute('aria-label', 'Année');
            var nowY = new Date().getFullYear();
            for (var y = nowY - 1; y <= nowY + 5; y++) {
                var oy = document.createElement('option');
                oy.value = y; oy.textContent = y;
                yearSel.appendChild(oy);
            }
            selects.appendChild(monthSel);
            selects.appendChild(yearSel);
            headLeft.appendChild(selects);

            var badge = document.createElement('div');
            badge.className = 'ml-cal-badge';
            head.appendChild(headLeft);
            head.appendChild(badge);
            card.appendChild(head);

            var wd = document.createElement('div');
            wd.className = 'ml-cal-weekdays';
            DAYS.forEach(function (dLabel, i) {
                var sp = document.createElement('span');
                sp.textContent = dLabel;
                if (i === 0) sp.className = 'is-sun';
                wd.appendChild(sp);
            });
            card.appendChild(wd);

            var grid = document.createElement('div');
            grid.className = 'ml-cal-grid';
            card.appendChild(grid);

            var confirmWrap = document.createElement('div');
            confirmWrap.className = 'ml-cal-confirm-wrap';
            var confirmBtn = document.createElement('button');
            confirmBtn.type = 'button';
            confirmBtn.className = 'ml-cal-confirm-btn';
            confirmBtn.textContent = 'Confirmer';
            confirmWrap.appendChild(confirmBtn);
            card.appendChild(confirmWrap);

            function renderGrid() {
                monthSel.value = viewMonth;
                yearSel.value  = viewYear;
                badge.textContent = pad2(selectedDate.getDate());
                grid.innerHTML = '';

                var firstDow = new Date(viewYear, viewMonth, 1).getDay();
                var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                var daysInPrev  = new Date(viewYear, viewMonth, 0).getDate();
                var selIso = toIso(selectedDate.getFullYear(), selectedDate.getMonth(), selectedDate.getDate());

                // 35 ou 42 cellules (semaines complètes)
                var totalCells = (firstDow + daysInMonth) > 35 ? 42 : 35;

                for (var cell = 0; cell < totalCells; cell++) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'ml-cal-day';
                    var col = cell % 7;
                    if (col === 0) btn.classList.add('is-sun');

                    var dayNum, cy = viewYear, cm = viewMonth, isOut = false;
                    if (cell < firstDow) {
                        dayNum = daysInPrev - firstDow + cell + 1;
                        cm = viewMonth - 1;
                        if (cm < 0) { cm = 11; cy--; }
                        isOut = true;
                    } else if (cell >= firstDow + daysInMonth) {
                        dayNum = cell - (firstDow + daysInMonth) + 1;
                        cm = viewMonth + 1;
                        if (cm > 11) { cm = 0; cy++; }
                        isOut = true;
                    } else {
                        dayNum = cell - firstDow + 1;
                    }

                    var iso = toIso(cy, cm, dayNum);
                    btn.textContent = pad2(dayNum);
                    if (isOut) btn.classList.add('is-out');
                    if (iso === selIso) btn.classList.add('is-selected');
                    if (minIso && iso < minIso) btn.disabled = true;

                    (function (yVal, mVal, dVal, isoVal) {
                        btn.addEventListener('click', function () {
                            selectedDate = new Date(yVal, mVal, dVal);
                            viewYear = yVal;
                            viewMonth = mVal;
                            renderGrid();
                            if (opts.onPick) opts.onPick(isoVal);
                        });
                    })(cy, cm, dayNum, iso);

                    grid.appendChild(btn);
                }
            }

            monthSel.addEventListener('change', function () {
                viewMonth = parseInt(monthSel.value, 10);
                renderGrid();
            });
            yearSel.addEventListener('change', function () {
                viewYear = parseInt(yearSel.value, 10);
                renderGrid();
            });
            confirmBtn.addEventListener('click', function () {
                var iso = toIso(selectedDate.getFullYear(), selectedDate.getMonth(), selectedDate.getDate());
                if (opts.onConfirm) opts.onConfirm(iso);
            });

            container.innerHTML = '';
            container.appendChild(card);
            renderGrid();

            return {
                setDate: function (iso) {
                    var dt = parseIso(iso);
                    if (!dt) return;
                    selectedDate = dt;
                    viewYear = dt.getFullYear();
                    viewMonth = dt.getMonth();
                    renderGrid();
                }
            };
        }

        // Exposition globale pour le calendrier inline de la fiche don
        window.MedlinkCalendar = { build: buildCalendar };

        // Modale partagée pour TOUS les champs input[type="date"]
        var backdrop = document.createElement('div');
        backdrop.className = 'ml-cal-backdrop';
        backdrop.hidden = true;
        backdrop.setAttribute('role', 'dialog');
        backdrop.setAttribute('aria-modal', 'true');
        backdrop.setAttribute('aria-label', 'Choisir une date');
        document.body.appendChild(backdrop);

        var activeInput = null;
        function closeModal() {
            backdrop.hidden = true;
            backdrop.innerHTML = '';
            activeInput = null;
        }

        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) closeModal();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !backdrop.hidden) closeModal();
        });

        function openForInput(inp) {
            activeInput = inp;
            backdrop.hidden = false;
            buildCalendar(backdrop, {
                inline: false,
                initialDate: inp.value || inp.getAttribute('min') || '',
                min: inp.getAttribute('min') || '',
                onConfirm: function (iso) {
                    if (activeInput) {
                        activeInput.value = iso;
                        activeInput.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    closeModal();
                }
            });
        }

        document.querySelectorAll('input[type="date"]').forEach(function (inp) {
            inp.classList.add('ml-date-trigger');
            inp.addEventListener('click', function (e) {
                e.preventDefault();
                openForInput(inp);
            });
            inp.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openForInput(inp);
                }
            });
        });
    })();

    // Dropdown notifications (FrontOffice)
    (function () {
        var wrap = document.getElementById('notif-wrap');
        var btn = document.getElementById('notif-toggle');
        var drop = document.getElementById('notif-dropdown');
        if (!wrap || !btn || !drop) return;

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = drop.hidden;
            drop.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target) && !drop.hidden) {
                drop.hidden = true;
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    })();

    // Comptes à rebours 24h en direct (synchronisés sur l'expiration serveur)
    (function () {
        var nodes = document.querySelectorAll('[data-countdown-end]');
        if (!nodes.length) return;
        var tplPrefix = <?= json_encode(t('countdown_expires_in'), JSON_UNESCAPED_UNICODE) ?>;
        var tplExpired = <?= json_encode(t('countdown_expired'), JSON_UNESCAPED_UNICODE) ?>;

        function tick() {
            var now = Date.now();
            nodes.forEach(function (el) {
                var endTs = parseInt(el.getAttribute('data-countdown-end') || '0', 10) * 1000;
                var diff = endTs - now;
                if (diff <= 0) {
                    el.textContent = tplExpired;
                    el.classList.add('is-expired');
                    return;
                }
                var sec = Math.floor(diff / 1000);
                var h = Math.floor(sec / 3600);
                var m = Math.floor((sec % 3600) / 60);
                var s = sec % 60;
                var pad = function (n) { return n < 10 ? '0' + n : '' + n; };
                el.textContent = tplPrefix + ' ' + pad(h) + ':' + pad(m) + ':' + pad(s);
            });
        }
        tick();
        setInterval(tick, 1000);
    })();

    // Galerie lightbox photos multiples
    (function () {
        var modal   = document.getElementById('gallery-modal');
        var imgEl   = document.getElementById('gallery-main-img');
        var titleEl = document.getElementById('gallery-title');
        var countEl = document.getElementById('gallery-counter');
        var thumbs  = document.getElementById('gallery-thumbs');
        var prevBtn = document.getElementById('gallery-prev');
        var nextBtn = document.getElementById('gallery-next');
        var closeBtn = document.getElementById('gallery-close');
        var backdrop = document.getElementById('gallery-backdrop');
        if (!modal) return;

        var currentImages = [];
        var currentIndex  = 0;

        function showAt(idx) {
            if (!currentImages.length) return;
            currentIndex = (idx + currentImages.length) % currentImages.length;
            imgEl.src = currentImages[currentIndex];
            countEl.textContent = (currentIndex + 1) + ' / ' + currentImages.length;
            prevBtn.style.display = currentImages.length > 1 ? 'flex' : 'none';
            nextBtn.style.display = currentImages.length > 1 ? 'flex' : 'none';

            Array.prototype.forEach.call(thumbs.children, function (el, i) {
                el.classList.toggle('is-active', i === currentIndex);
            });
        }

        function openGallery(images, title, startIdx) {
            if (!images || !images.length) return;
            currentImages = images;
            titleEl.textContent = title || 'Photos du don';
            thumbs.innerHTML = '';

            if (images.length > 1) {
                images.forEach(function (src, i) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'gallery-thumb-btn';
                    var t = document.createElement('img');
                    t.src = src;
                    t.alt = '';
                    b.appendChild(t);
                    b.addEventListener('click', function () { showAt(i); });
                    thumbs.appendChild(b);
                });
            }

            modal.hidden = false;
            showAt(startIdx || 0);
        }

        function closeGallery() {
            modal.hidden = true;
            imgEl.src = '';
        }

        document.addEventListener('click', function (e) {
            var trigger = e.target.closest('[data-gallery]');
            if (!trigger) return;
            e.preventDefault();
            try {
                var imgs = JSON.parse(trigger.getAttribute('data-gallery') || '[]');
                var title = trigger.getAttribute('data-gallery-title') || '';
                var start = parseInt(trigger.getAttribute('data-gallery-index') || '0', 10) || 0;
                openGallery(imgs, title, start);
            } catch (err) {}
        });

        prevBtn.addEventListener('click', function () { showAt(currentIndex - 1); });
        nextBtn.addEventListener('click', function () { showAt(currentIndex + 1); });
        closeBtn.addEventListener('click', closeGallery);
        backdrop.addEventListener('click', closeGallery);
        document.addEventListener('keydown', function (e) {
            if (modal.hidden) return;
            if (e.key === 'Escape') closeGallery();
            else if (e.key === 'ArrowLeft') showAt(currentIndex - 1);
            else if (e.key === 'ArrowRight') showAt(currentIndex + 1);
        });
    })();

    // Menu déroulant "Pages" dans le bandeau MEDLINK (clic + fermeture extérieure)
    (function () {
        var wrap = document.getElementById('mlPagesDropdown');
        var btn = document.getElementById('mlPagesToggle');
        if (!wrap || !btn) return;
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = wrap.classList.toggle('open');
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) {
                wrap.classList.remove('open');
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    })();
</script>
</body>
</html>
