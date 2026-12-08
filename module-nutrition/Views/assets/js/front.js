/* MEDLINK — Front Office : diaporama de l'entête, menu mobile, surbrillance du menu, position de défilement. */
(function () {
  'use strict';
  var body = document.body;
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Menu latéral (mobile) ---------- */
  var toggles = document.querySelectorAll('[data-sidebar-toggle]');
  function setNav(open) {
    body.classList.toggle('fo-nav-open', open);
    toggles.forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
  }
  toggles.forEach(function (b) {
    b.addEventListener('click', function () { setNav(!body.classList.contains('fo-nav-open')); });
  });
  document.querySelectorAll('[data-sidebar-close]').forEach(function (el) {
    el.addEventListener('click', function () { setNav(false); });
  });
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('.fo-sidebar a[href^="#"]');
    if (a) setNav(false);
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setNav(false); });

  /* ---------- Diaporama de l'entête ---------- */
  var hero = document.getElementById('accueil');
  var slides = hero ? Array.prototype.slice.call(hero.querySelectorAll('.fo-slide')) : [];
  if (slides.length > 1) {
    var dots = Array.prototype.slice.call(hero.querySelectorAll('.fo-dot'));
    var caption = hero.querySelector('[data-caption]');
    var playBtn = hero.querySelector('[data-slide-play]');
    var DELAY = 5500;
    var current = 0, timer = null, userPaused = reduceMotion, hoverPaused = false;

    function show(i) {
      current = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) { s.classList.toggle('is-active', n === current); });
      dots.forEach(function (d, n) {
        d.classList.toggle('is-active', n === current);
        d.setAttribute('aria-current', n === current ? 'true' : 'false');
      });
      if (caption) caption.textContent = slides[current].getAttribute('data-label') || '';
    }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    function start() {
      stop();
      if (userPaused || hoverPaused || document.hidden) return;
      timer = setInterval(function () { show(current + 1); }, DELAY);
    }
    function go(i) { show(i); start(); }
    function renderPlay() {
      if (!playBtn) return;
      playBtn.setAttribute('aria-label', userPaused ? 'Lancer le diaporama' : 'Mettre le diaporama en pause');
      playBtn.querySelector('i').className = 'fas ' + (userPaused ? 'fa-play' : 'fa-pause');
    }

    hero.querySelector('[data-slide-prev]').addEventListener('click', function () { go(current - 1); });
    hero.querySelector('[data-slide-next]').addEventListener('click', function () { go(current + 1); });
    dots.forEach(function (d, n) { d.addEventListener('click', function () { go(n); }); });
    if (playBtn) playBtn.addEventListener('click', function () { userPaused = !userPaused; renderPlay(); start(); });
    hero.addEventListener('mouseenter', function () { hoverPaused = true; stop(); });
    hero.addEventListener('mouseleave', function () { hoverPaused = false; start(); });
    document.addEventListener('visibilitychange', start);

    // Précharge les autres photos pour une transition fluide.
    slides.forEach(function (s) { var img = s.querySelector('img'); if (img) img.loading = 'eager'; });
    renderPlay();
    show(0);
    start();
  }

  /* ---------- Surbrillance du menu selon la section visible ---------- */
  var spyIO = null;
  function setupSpy() {
    var links = Array.prototype.slice.call(document.querySelectorAll('.fo-nav a[data-spy]'));
    if (spyIO) { spyIO.disconnect(); spyIO = null; }
    if (!links.length || !('IntersectionObserver' in window)) return;
    var map = {};
    links.forEach(function (a) { map[a.getAttribute('data-spy')] = a; });
    spyIO = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        links.forEach(function (a) { a.classList.remove('is-active'); a.removeAttribute('aria-current'); });
        var a = map[en.target.id];
        if (a) { a.classList.add('is-active'); a.setAttribute('aria-current', 'location'); }
      });
    }, { rootMargin: '-35% 0px -60% 0px' });
    Object.keys(map).forEach(function (id) { var el = document.getElementById(id); if (el) spyIO.observe(el); });
  }
  setupSpy();

  /* ---------- Apparition au défilement ---------- */
  var reveals = Array.prototype.slice.call(document.querySelectorAll('.fo-reveal'));
  var revealIO = null;
  function observeReveals(root) {
    var list = root ? Array.prototype.slice.call(root.querySelectorAll('.fo-reveal')) : reveals;
    list.forEach(function (el, n) {
      if (!el.style.getPropertyValue('--i')) el.style.setProperty('--i', String(n % 3));
      if (el.classList.contains('is-in')) return;
      if (!revealIO) { el.classList.add('is-in'); return; }
      revealIO.observe(el);
    });
  }
  if (reduceMotion || !('IntersectionObserver' in window)) {
    reveals.forEach(function (el) { el.classList.add('is-in'); });
  } else {
    revealIO = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting || en.boundingClientRect.top < 0) {
          en.target.classList.add('is-in');
          revealIO.unobserve(en.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    observeReveals();
  }

  /* ---------- Onglets « Dans votre assiette » ---------- */
  var tabBar = null, tabs = [], groups = [];
  function activateGroup(id, focusTab) {
    var found = false;
    groups.forEach(function (g) {
      var on = g.id === id;
      if (on) found = true;
      g.classList.toggle('is-active', on);
    });
    if (!found) return false;
    tabs.forEach(function (t) {
      var on = t.getAttribute('data-tab') === id;
      t.classList.toggle('is-active', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
      if (on && focusTab) t.focus();
    });
    var shown = document.getElementById(id);
    if (shown) observeReveals(shown);
    try { sessionStorage.setItem('nutrition_front_tab', id); } catch (e) {}
    return true;
  }
  function setupTabs() {
    tabBar = document.querySelector('.fo-tabs');
    tabs = tabBar ? Array.prototype.slice.call(tabBar.querySelectorAll('.fo-tab')) : [];
    groups = Array.prototype.slice.call(document.querySelectorAll('#conseils .fo-group'));
    if (!(tabBar && tabs.length && groups.length)) return;
    tabBar.hidden = false;
    tabs.forEach(function (t, n) {
      t.addEventListener('click', function () { activateGroup(t.getAttribute('data-tab')); });
      t.addEventListener('keydown', function (e) {
        var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (!d) return;
        e.preventDefault();
        activateGroup(tabs[(n + d + tabs.length) % tabs.length].getAttribute('data-tab'), true);
      });
    });
    var savedTab = null;
    try { savedTab = sessionStorage.getItem('nutrition_front_tab'); } catch (e) {}
    if (!savedTab || !activateGroup(savedTab)) activateGroup(groups[0].id);   // garde l'onglet ouvert après un ajout au journal
  }
  setupTabs();
  // Les liens « Ma sélection » (menu latéral) ouvrent l'onglet correspondant.
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href^="#conseils-"]');
    if (!a || !activateGroup(a.getAttribute('href').slice(1))) return;
    e.preventDefault();
    var sec = document.getElementById('conseils');
    if (sec) sec.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
  });
  if (/^#conseils-\d+$/.test(location.hash)) activateGroup(location.hash.slice(1));

  /* ---------- Repas : étapes de la recette + zoom des ingrédients ---------- */
  function setupMeals() {
    document.querySelectorAll('.fo-steps-btn').forEach(function (btn) {
      var list = document.getElementById(btn.getAttribute('data-steps'));
      if (!list) return;
      var label = btn.querySelector('span');
      btn.addEventListener('click', function () {
        var open = !list.classList.contains('is-open');
        list.classList.toggle('is-open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (label) label.textContent = open ? 'Masquer les étapes' : 'Voir les étapes';
      });
    });
    // Survoler un ingrédient de la liste fait zoomer sa photo autour de l'assiette.
    document.querySelectorAll('.fo-meal').forEach(function (meal) {
      var cuts = Array.prototype.slice.call(meal.querySelectorAll('.fo-cut'));
      if (!cuts.length) return;
      meal.querySelectorAll('.fo-ings li[data-ing]').forEach(function (li) {
        var key = li.getAttribute('data-ing');
        function set(on) { cuts.forEach(function (c) { if (c.getAttribute('data-ing') === key) c.classList.toggle('is-hot', on); }); }
        li.addEventListener('mouseenter', function () { set(true); });
        li.addEventListener('mouseleave', function () { set(false); });
      });
    });
  }
  setupMeals();

  /* ---------- Astuces : sélecteur rond ---------- */
  var tipsBox = document.querySelector('.fo-tips');
  if (tipsBox) {
    var picks = Array.prototype.slice.call(tipsBox.querySelectorAll('.fo-tip-pick'));
    var tipTexts = Array.prototype.slice.call(tipsBox.querySelectorAll('.fo-tip'));
    var tipImgs = Array.prototype.slice.call(tipsBox.querySelectorAll('.fo-tip-img'));
    var tipCur = 0, tipTimer = null;
    var showTip = function (i) {
      tipCur = (i + picks.length) % picks.length;
      picks.forEach(function (p, n) {
        p.classList.toggle('is-active', n === tipCur);
        p.setAttribute('aria-selected', n === tipCur ? 'true' : 'false');
      });
      tipTexts.forEach(function (t, n) { t.classList.toggle('is-active', n === tipCur); });
      tipImgs.forEach(function (t, n) { t.classList.toggle('is-active', n === tipCur); });
    };
    var tipStart = function () {
      if (tipTimer) clearInterval(tipTimer);
      tipTimer = null;
      if (reduceMotion || picks.length < 2) return;
      tipTimer = setInterval(function () { if (!document.hidden) showTip(tipCur + 1); }, 7000);
    };
    if (picks.length) {
      picks.forEach(function (p, n) { p.addEventListener('click', function () { showTip(n); tipStart(); }); });
      tipsBox.addEventListener('mouseenter', function () { if (tipTimer) { clearInterval(tipTimer); tipTimer = null; } });
      tipsBox.addEventListener('mouseleave', tipStart);
      showTip(0);
      tipStart();
    }
  }

  /* ---------- Ingrédients flottants : parallaxe (défilement + souris) ---------- */
  var floaters = Array.prototype.slice.call(document.querySelectorAll('.fo-ing[data-depth]'));
  if (floaters.length && !reduceMotion) {
    var mx = 0, my = 0, ticking = false;
    var paint = function () {
      ticking = false;
      var vh = window.innerHeight;
      floaters.forEach(function (el) {
        var depth = parseFloat(el.getAttribute('data-depth')) || 0;
        var host = el.parentElement;
        var r = host.getBoundingClientRect();
        if (r.bottom < -200 || r.top > vh + 200) return;
        var offset = (r.top + r.height / 2 - vh / 2);          // distance au centre de l'écran
        var ty = -offset * depth * 0.35 + my * depth * 28;
        var tx = mx * depth * 34;
        el.style.setProperty('--tx', tx.toFixed(1) + 'px');
        el.style.setProperty('--ty', ty.toFixed(1) + 'px');
      });
    };
    var queue = function () { if (!ticking) { ticking = true; requestAnimationFrame(paint); } };
    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue);
    window.addEventListener('mousemove', function (e) {
      mx = e.clientX / window.innerWidth - 0.5;
      my = e.clientY / window.innerHeight - 0.5;
      queue();
    }, { passive: true });
    paint();
  }

  /* ---------- Question à l'assistant ---------- */
  var ask = document.querySelector('form[data-ask]');
  if (ask) {
    ask.hidden = false;
    var noscript = ask.parentElement && ask.parentElement.querySelector('.fo-ask-nojs');
    if (noscript) noscript.hidden = true;
    ask.addEventListener('submit', function (e) {
      e.preventDefault();
      var input = ask.querySelector('input');
      var text = input ? input.value.trim() : '';
      if (!text) { if (input) input.focus(); return; }
      document.dispatchEvent(new CustomEvent('fo-chat-ask', { detail: { text: text.slice(0, 500) } }));
      input.value = '';
    });
  }

  /* ---------- Choix d'un état / journal : sans rechargement de la page ---------- */
  // Le formulaire est envoyé en arrière-plan (fetch), puis seules les zones concernées sont remplacées.
  var storageKey = 'nutrition_front_office_scroll_y';
  var SWAP = ['#etat-sante > .fo-container', '#conseils > .fo-container', '#journal > .fo-container', '.fo-nav', '#foSideSel'];

  function refreshFrom(html) {
    var doc = new DOMParser().parseFromString(html, 'text/html');
    if (!doc.querySelector('#conseils') || !doc.querySelector('#journal')) return false;
    var openSteps = Array.prototype.map.call(document.querySelectorAll('.fo-meal-steps.is-open'), function (o) { return o.id; });
    var spy = document.querySelector('.fo-nav a.is-active');
    var spyId = spy ? spy.getAttribute('data-spy') : null;
    var y = window.scrollY;
    SWAP.forEach(function (sel) {
      var cur = document.querySelector(sel), fresh = doc.querySelector(sel);
      if (cur && fresh) cur.replaceWith(document.importNode(fresh, true));
    });
    document.querySelectorAll('#etat-sante .fo-reveal, #conseils .fo-reveal, #journal .fo-reveal').forEach(function (el) { el.classList.add('is-in'); });
    setupTabs();
    setupMeals();
    setupSpy();
    openSteps.forEach(function (id) {
      var list = document.getElementById(id), btn = document.querySelector('.fo-steps-btn[data-steps="' + id + '"]');
      if (list && btn) btn.click();
    });
    if (spyId) {
      document.querySelectorAll('.fo-nav a').forEach(function (a) {
        var on = a.getAttribute('data-spy') === spyId;
        a.classList.toggle('is-active', on);
        if (on) a.setAttribute('aria-current', 'location'); else a.removeAttribute('aria-current');
      });
    }
    window.scrollTo(0, y);
    return true;
  }

  function nativeSubmit(form) {
    try { sessionStorage.setItem(storageKey, String(window.scrollY)); } catch (e) {}
    HTMLFormElement.prototype.submit.call(form);
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('.fo-pill-form, form[data-keep-scroll]')) return;
    if (!window.fetch || !window.DOMParser) { try { sessionStorage.setItem(storageKey, String(window.scrollY)); } catch (x) {} return; }
    e.preventDefault();
    if (form.getAttribute('data-busy')) return;
    form.setAttribute('data-busy', '1');
    var idEtat = form.querySelector('input[name="id_etat_sante"]');
    var idRecette = form.querySelector('input[name="id_recette"]');
    var focusSel = idEtat ? '.fo-pill-form input[name="id_etat_sante"][value="' + idEtat.value + '"]'
                 : idRecette ? '.fo-meal[data-meal="' + idRecette.value + '"] form input[name="id_recette"]' : null;
    var btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
    fetch(form.action, { method: 'POST', body: new URLSearchParams(new FormData(form)), credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { if (!r.ok) throw new Error('http ' + r.status); return r.text(); })
      .then(function (html) {
        if (!refreshFrom(html)) throw new Error('page');
        var hit = focusSel && document.querySelector(focusSel);
        var again = hit && hit.form && hit.form.querySelector('button');
        if (again) again.focus({ preventScroll: true });
      })
      .catch(function () { form.removeAttribute('data-busy'); if (btn) btn.disabled = false; nativeSubmit(form); });
  });

  // Repli : si un envoi classique a eu lieu, on retrouve la position de défilement.
  var saved = null;
  try { saved = sessionStorage.getItem(storageKey); sessionStorage.removeItem(storageKey); } catch (e) {}
  if (saved !== null && saved !== '' && Number.isFinite(Number(saved))) {
    window.addEventListener('load', function () {
      requestAnimationFrame(function () { window.scrollTo({ top: Number(saved), behavior: 'auto' }); });
    });
  }
})();
