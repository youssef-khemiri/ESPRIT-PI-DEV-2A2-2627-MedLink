/* Défilement continu : les pages d'un module s'affichent les unes sous les autres, sans rechargement.
   La page suivante du menu est ajoutée en bas quand on approche de la fin, la précédente en haut quand on
   remonte au sommet. Chaque page ajoutée est chargée dans un cadre de même origine, ce qui garde ses
   styles et ses scripts intacts. */
(function () {
  // Une page affichée dans un cadre n'en ajoute pas d'autres.
  if (window.frameElement && window.frameElement.classList.contains('mlc-page')) return;

  var nav = document.getElementById('mlc-subnav');
  var footer = document.getElementById('mlc-footer');
  if (!nav || !footer) return;

  function key(href) { var u = new URL(href, location.href); u.hash = ''; return u.href; }

  var links = Array.prototype.slice.call(nav.querySelectorAll('a')).filter(function (a) { return !a.hasAttribute('data-noslide'); });
  var pages = [], currentKey = null;
  links.forEach(function (a) {
    var k = key(a.href);
    if (pages.indexOf(k) === -1) pages.push(k);
    if (currentKey === null && a.classList.contains('is-active')) currentKey = k;
  });
  var index = pages.indexOf(currentKey);
  var params = new URLSearchParams(location.search);
  // Une fiche de détail ou de modification reste seule.
  if (pages.length < 2 || index === -1 || params.has('id') || params.get('from') === 'nutrition' || /^(show|edit|update)$/.test(params.get('action') || '')) return;

  // Un bloc marqué data-mlc-end reste tout en bas : les pages suivantes s'insèrent au-dessus de lui.
  var tail = document.querySelector('[data-mlc-end]');
  if (tail) footer.parentNode.insertBefore(tail, footer);
  else tail = footer;

  var first = index, last = index, loading = false;
  var frames = {};   // position dans le menu -> cadre
  var marker = document.createElement('div');   // début de la page ouverte
  nav.parentNode.insertBefore(marker, nav.nextSibling);
  document.documentElement.style.overflowAnchor = 'none';

  function scrollByNow(y) { window.scrollBy({ top: y, behavior: 'instant' }); }
  function topOf(el) { return el.getBoundingClientRect().top + window.scrollY; }

  /* ---------- Préparation d'une page ajoutée ---------- */

  // Dans un cadre très haut, les unités vh grandiraient avec lui : on les fige sur la taille de la fenêtre.
  function freezeViewportUnits(doc) {
    var height = window.innerHeight;
    function fix(style) {
      for (var i = 0; i < style.length; i++) {
        var name = style[i], value = style.getPropertyValue(name);
        if (/\d(s|l|d)?vh\b/.test(value)) {
          style.setProperty(name, value.replace(/(-?[\d.]+)(?:s|l|d)?vh\b/g, function (m, n) { return (n * height / 100) + 'px'; }), style.getPropertyPriority(name));
        }
      }
    }
    function walk(rules) {
      Array.prototype.forEach.call(rules, function (rule) {
        if (rule.style) fix(rule.style);
        if (rule.cssRules) walk(rule.cssRules);
      });
    }
    Array.prototype.forEach.call(doc.styleSheets, function (sheet) {
      try { walk(sheet.cssRules); } catch (e) { /* feuille externe : illisible */ }
    });
    Array.prototype.forEach.call(doc.querySelectorAll('[style*="vh"]'), function (el) { fix(el.style); });
  }

  // Boutons flottants : déjà présents sur la page principale. Fenêtres modales : replacées à l'écran.
  function handleFixed(doc) {
    Array.prototype.forEach.call(doc.body.querySelectorAll('*'), function (el) {
      if (el.hasAttribute('data-mlc-fixed') || doc.defaultView.getComputedStyle(el).position !== 'fixed') return;
      var name = (el.id + ' ' + el.className).toString().toLowerCase();
      if (/chat|bot|^ai|[ -]ai-|float|toast|launcher|trigger/.test(name)) el.style.setProperty('display', 'none', 'important');
      else el.setAttribute('data-mlc-fixed', '');
    });
  }

  function placeModals() {
    Object.keys(frames).forEach(function (i) {
      var frame = frames[i], doc = frame.contentDocument;
      if (!doc) return;
      var offset = Math.max(0, -frame.getBoundingClientRect().top + nav.offsetHeight);
      Array.prototype.forEach.call(doc.querySelectorAll('[data-mlc-fixed]'), function (el) {
        el.style.setProperty('top', offset + 'px', 'important');
        el.style.setProperty('bottom', 'auto', 'important');
        el.style.setProperty('max-height', (window.innerHeight - nav.offsetHeight) + 'px', 'important');
        el.style.setProperty('height', (window.innerHeight - nav.offsetHeight) + 'px', 'important');
      });
    });
  }

  function prepare(frame, url) {
    var doc = frame.contentDocument;
    var style = doc.createElement('style');
    style.textContent = '#mlc-header, #mlc-subnav, #mlc-footer { display: none !important; }'
      + 'html { overflow: hidden !important; }'
      + 'html, body { height: auto !important; min-height: 0 !important; }'
      + 'body { display: flow-root !important; }'
      + '.fo-page, .fo-shell, .fo-main, .app, .app-content, #contenu { min-height: 0 !important; }';
    doc.head.appendChild(style);
    freezeViewportUnits(doc);
    handleFixed(doc);

    // Les liens et formulaires agissent sur toute la fenêtre, pas dans le cadre.
    Array.prototype.forEach.call(doc.forms, function (form) { if (!form.target) form.target = '_top'; });
    doc.addEventListener('submit', function (e) { if (!e.target.target) e.target.target = '_top'; }, true);
    doc.addEventListener('click', function (e) {
      setTimeout(function () { handleFixed(doc); placeModals(); }, 60);
      var a = e.target.closest ? e.target.closest('a[href]') : null;
      if (!a || e.defaultPrevented || a.target === '_blank' || /^(javascript|mailto|tel):/i.test(a.getAttribute('href'))) return;
      e.preventDefault();
      var hash = new URL(a.href).hash;
      var anchor = hash && key(a.href) === key(url) ? doc.getElementById(hash.slice(1)) : null;
      if (anchor) window.scrollTo({ top: topOf(frame) + anchor.getBoundingClientRect().top - nav.offsetHeight, behavior: 'smooth' });
      else if (a.getAttribute('href') !== '#') window.location.href = a.href;
    });
  }

  function fit(frame) {
    var body = frame.contentDocument && frame.contentDocument.body;
    if (!body) return;
    var height = Math.ceil(body.getBoundingClientRect().height);
    var old = parseFloat(frame.style.height);
    if (height <= 0 || Math.abs(height - old) <= 2) return;
    // Une page ajoutée au-dessus qui grandit (carte, images) ne doit pas déplacer ce qu'on lit.
    var above = frame.style.position !== 'absolute' && frame.compareDocumentPosition(currentStart()) & Node.DOCUMENT_POSITION_FOLLOWING
      && frame.getBoundingClientRect().bottom <= window.innerHeight * 0.4;
    frame.style.height = height + 'px';
    if (above) scrollByNow(height - old);
  }

  /* ---------- Ajout d'une page ---------- */

  function add(position, above) {
    if (loading || position < 0 || position >= pages.length) return;
    loading = true;
    var url = pages[position];
    var frame = document.createElement('iframe');
    var loaded = false;
    frame.className = 'mlc-page';
    frame.title = 'Page suivante du module';
    frame.setAttribute('scrolling', 'no');
    frame.style.cssText = 'display:block;width:100%;border:0;flex-shrink:0;height:' + window.innerHeight + 'px;';
    if (above) frame.style.cssText += 'position:absolute;left:0;visibility:hidden;';

    frame.addEventListener('load', function () {
      var now;
      try { now = frame.contentWindow.location.href; } catch (e) { now = ''; }
      if (now === 'about:blank') return;
      // Une action dans le cadre a ouvert une autre page : on la montre en plein écran.
      if (loaded) { if (key(now) !== key(url)) window.location.href = now; else prepare(frame, url); return; }
      loaded = true;
      prepare(frame, url);
      setTimeout(function () {
        fit(frame);
        if (above) {
          var before = topOf(marker);
          var previous = frames[first] || marker;
          previous.parentNode.insertBefore(marker, previous);   // le repère reste devant les pages ajoutées
          frame.style.position = '';
          frame.style.visibility = '';
          scrollByNow(topOf(frames[first] || currentStart()) - before);
          first = position;
        } else {
          last = position;
        }
        frames[position] = frame;
        if (window.ResizeObserver) new frame.contentWindow.ResizeObserver(function () { fit(frame); }).observe(frame.contentDocument.body);
        loading = false;
        onScroll();
      }, 350);
    });

    frame.src = url;
    if (above) marker.parentNode.insertBefore(frame, marker.nextSibling);
    else tail.parentNode.insertBefore(frame, tail);
  }

  // Premier élément de la page ouverte (celui qui suit les pages ajoutées au-dessus).
  function currentStart() {
    var el = marker.nextElementSibling;
    while (el && (el.classList.contains('mlc-page') || !el.getClientRects().length)) el = el.nextElementSibling;   // ignore les <script>
    return el || marker;
  }

  /* ---------- Menu et déclenchement ---------- */

  var shown = index;
  function highlight() {
    var line = window.innerHeight * 0.4, position = index;
    Object.keys(frames).forEach(function (i) {
      var box = frames[i].getBoundingClientRect();
      if (box.top <= line && box.bottom > line) position = Number(i);
    });
    if (position === shown) return;
    shown = position;
    var chosen = links.filter(function (a) { return key(a.href) === pages[position]; })[0];
    links.forEach(function (a) { a.classList.toggle('is-active', a === chosen); });
    if (chosen) nav.firstElementChild.scrollTo({ left: chosen.offsetLeft - nav.clientWidth / 2, behavior: 'smooth' });
  }

  function onScroll() {
    highlight();
    placeModals();
    if (tail.getBoundingClientRect().top < window.innerHeight * 1.6) add(last + 1, false);
  }

  var ticking = false;
  window.addEventListener('scroll', function () {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(function () { ticking = false; onScroll(); });
  }, { passive: true });

  window.addEventListener('wheel', function (e) {
    if (e.deltaY < 0 && window.scrollY <= 2) add(first - 1, true);
    // Page trop courte pour défiler : la molette suffit à ajouter la suivante.
    else if (e.deltaY > 0 && window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) add(last + 1, false);
  }, { passive: true });
  var touchY = null;
  window.addEventListener('touchstart', function (e) { touchY = e.touches[0].clientY; }, { passive: true });
  window.addEventListener('touchend', function (e) {
    if (touchY !== null && window.scrollY <= 2 && e.changedTouches[0].clientY - touchY > 80) add(first - 1, true);
  }, { passive: true });

  // Un clic sur le menu fait glisser jusqu'à la page si elle est déjà affichée.
  nav.addEventListener('click', function (e) {
    var a = e.target.closest('a');
    if (!a || a.hasAttribute('data-noslide')) return;
    var position = pages.indexOf(key(a.href));
    var frame = frames[position];
    var hash = new URL(a.href).hash.slice(1);
    var target = null;
    if (frame) {
      var el = hash && frame.contentDocument.getElementById(hash);
      target = topOf(frame) + (el ? el.getBoundingClientRect().top : 0);
    } else if (position === index) {
      var own = hash && document.getElementById(hash);
      target = topOf(own || currentStart());
    }
    if (target === null) return;
    e.preventDefault();
    window.scrollTo({ top: target - nav.offsetHeight, behavior: 'smooth' });
  });

  // Première vérification, une fois la page ouverte complètement chargée.
  if (document.readyState === 'complete') setTimeout(function () { if (window.scrollY > 0) onScroll(); }, 300);
  else window.addEventListener('load', function () { if (window.scrollY > 0) onScroll(); });
})();
