/*
 * Le design sombre de l'accueil, appliqué à tout le site.
 * On réécrit les couleurs des feuilles de style déjà chargées (la cascade reste intacte) :
 * fonds clairs -> surfaces nuit, textes sombres -> crème, bordures -> sauge translucide.
 * Pour revenir au clair : retirer la balise de ce script dans views/shared/theme.php.
 */
(function () {
  'use strict';
  var BO = document.documentElement.classList.contains('mlk-bo');
  var NIGHT = BO ? '#2a251a' : '#0f110d', CREAM = BO ? '#e9dfc2' : '#f0e5c8';
  var PROPS = ['background-color', 'background-image', 'color', 'fill',
    'border-top-color', 'border-right-color', 'border-bottom-color', 'border-left-color', 'outline-color'];
  var SHORT = ['background', 'border', 'border-top', 'border-right', 'border-bottom', 'border-left', 'border-color'];
  var COLOR = /#[0-9a-f]{3,8}\b|rgba?\([^()]*\)|hsla?\([^()]*\)|(?<![-\w.#])(?:white|whitesmoke|snow|ivory|black)(?![-\w(])/gi;
  var done = new WeakSet(), vars = {};

  var probe = document.createElement('canvas').getContext('2d');
  function parse(c) {
    probe.fillStyle = '#010203';
    probe.fillStyle = c;
    var v = probe.fillStyle;
    if (v === '#010203') return null;
    if (v[0] === '#') return [parseInt(v.slice(1, 3), 16), parseInt(v.slice(3, 5), 16), parseInt(v.slice(5, 7), 16), 1];
    var m = v.match(/[\d.]+/g);
    return m && [+m[0], +m[1], +m[2], m[3] === undefined ? 1 : +m[3]];
  }
  function hsl(r, g, b) {
    r /= 255; g /= 255; b /= 255;
    var mx = Math.max(r, g, b), mn = Math.min(r, g, b), l = (mx + mn) / 2, d = mx - mn, h = 0, s = 0;
    if (d) {
      s = d / (1 - Math.abs(2 * l - 1));
      h = mx === r ? ((g - b) / d) % 6 : mx === g ? (b - r) / d + 2 : (r - g) / d + 4;
      h = (h * 60 + 360) % 360;
    }
    return [h, Math.min(s, 1), l];
  }
  function out(h, s, l, a) {
    return 'hsla(' + Math.round(h) + ', ' + Math.round(s * 100) + '%, ' + Math.round(l * 100) + '%, ' + a + ')';
  }
  function is(c, r, g, b) { return Math.abs(c[0] - r) < 3 && Math.abs(c[1] - g) < 3 && Math.abs(c[2] - b) < 3; }
  /* Rouge, ambre, bleu... : une teinte qui porte un sens et qu'on garde. */
  function meaningful(h, s) { return s > 0.35 && !(h >= 40 && h <= 190); }

  /*
   * Back office en blanc crème : on part de la couleur du design sombre et on la retourne
   * (surface nuit -> crème, texte crème -> encre brune). Les teintes de statut gardent leur couleur.
   */
  function creme(c, k) {
    var x = hsl(c[0], c[1], c[2]), h = x[0], s = x[1], l = x[2], a = c[3];
    if (a === 0 || (l < 0.04 && a < 0.7)) return null;   // transparent, ombres
    if (s > 0.36 && !(h >= 35 && h <= 60)) {
      if (k === 'bg' && l < 0.3) return out(h, 0.6, 0.9, a);
      if (k === 'text' && l > 0.6) return out(h, 0.65, 0.3, a);
      return null;
    }
    if (k === 'bg') return l < 0.3 ? out(43, 0.55, Math.min(0.985, 0.9 + l * 0.65), a) : l < 0.6 ? out(42, 0.35, 0.87, a) : out(43, 0.5, 0.84, a);
    if (k === 'text') return out(40, 0.2, l >= 0.6 ? Math.max(0.13, 1 - l) : l < 0.3 ? 0.15 : 0.38, a);
    return out(40, 0.25, l >= 0.6 ? 1 - l : l < 0.3 ? 0.84 : l, a);
  }

  var MAP = {
    bg: function (c) {
      var x = hsl(c[0], c[1], c[2]), h = x[0], s = x[1], l = x[2], a = c[3];
      if (is(c, 240, 229, 200) || l < 0.6 || a === 0) return null;
      /* Voile blanc posé sur une zone déjà sombre : on le laisse léger. */
      if (a < 0.3) return null;
      if (meaningful(h, s)) return out(h, 0.35, 0.16, a);
      return out(100, 0.14, 0.095 + (1 - l) * 0.3, a);
    },
    text: function (c) {
      var x = hsl(c[0], c[1], c[2]), h = x[0], s = x[1], l = x[2], a = c[3];
      if (l >= 0.58 || a === 0) return null;
      if (meaningful(h, s)) return out(h, Math.min(s, 0.75), 0.72, a);
      if (s > 0.18 && h > 140 && h <= 200) return out(172, 0.34, 0.71, a);
      if (l < 0.27) return out(45, 0.57, 0.86, a);
      return out(82, 0.13, 0.66, a);
    },
    border: function (c) {
      var x = hsl(c[0], c[1], c[2]), h = x[0], s = x[1], l = x[2];
      if (c[3] === 0 || (meaningful(h, s) && l < 0.75)) return null;
      if (l > 0.65) return 'rgba(201, 212, 184, ' + (0.16 * c[3]).toFixed(3) + ')';
      if (l < 0.25) return 'rgba(201, 212, 184, ' + (0.36 * c[3]).toFixed(3) + ')';
      return null;
    }
  };
  function kind(prop) { return /^background/.test(prop) ? 'bg' : /color$/.test(prop) && /^(border|outline)/.test(prop) || /^border/.test(prop) ? 'border' : 'text'; }

  function resolve(value, depth) {
    if (depth > 6 || value.indexOf('var(') < 0) return value;
    return resolve(value.replace(/var\(\s*(--[\w-]+)\s*(?:,((?:[^()]|\([^()]*\))*))?\)/g, function (all, name, fallback) {
      var v = vars[name] || getComputedStyle(document.documentElement).getPropertyValue(name).trim();
      return v || (fallback || '').trim() || all;
    }), depth + 1);
  }
  function convert(value, k) {
    var changed = false;
    var result = value.replace(/url\((?:"[^"]*"|'[^']*'|[^)]*)\)|[^u]+|u/g, function (part) {
      if (/^url\(/.test(part)) return part;
      return part.replace(COLOR, function (token) {
        var c = parse(token), n = c && MAP[k](c);
        if (c && BO) { var after = parse(n || token); n = (after && creme(after, k)) || n; }
        if (n) { changed = true; return n; }
        return token;
      });
    });
    return changed ? result : null;
  }

  function restyle(style, selector) {
    var edits = [];
    var bg = resolve(style.getPropertyValue('background-color') || style.getPropertyValue('background'), 0);
    var bgc = bg && parse((bg.match(COLOR) || [''])[0]);
    /* Encre posée sur la crème (bouton ou onglet actif) : la paire reste telle quelle. */
    var onCream = bgc && is(bgc, 240, 229, 200);
    var button = !/:has\(\.nx\)/.test(selector) &&
      /btn|button(?!\w)|\.(is-)?active(?![\w-])|aria-(current|pressed|selected)|[.-](chip|pill|tab)(?![\w])/i.test(selector.replace(/:not\([^()]*\)|\[type[^\]]*\]/g, ''));
    var fg = resolve(style.getPropertyValue('color'), 0);
    var fgc = fg && parse(fg);
    var darkFill = button && bgc && bgc[3] > 0.6 && hsl(bgc[0], bgc[1], bgc[2])[2] < 0.3 &&
      hsl(bgc[0], bgc[1], bgc[2])[2] > 0.08 && fgc && hsl(fgc[0], fgc[1], fgc[2])[2] > 0.75;

    PROPS.concat(SHORT).forEach(function (prop) {
      var raw = style.getPropertyValue(prop);
      if (!raw) return;
      if (SHORT.indexOf(prop) >= 0 && raw.indexOf('var(') < 0) return;
      var k = kind(prop), value = resolve(raw, 0);
      if (k === 'text') {
        if (onCream && !BO) return;
        var c = parse(value);
        if (!BO && c && is(c, 15, 17, 13) && /active|aria-|fo-btn|fo-team-btn|::selection/i.test(selector)) return;
      }
      var next = convert(value, k);
      if (next) edits.push([prop, next, style.getPropertyPriority(prop)]);
    });
    edits.forEach(function (e) { style.setProperty(e[0], e[1], e[2]); });
    /* Bouton vert foncé : sur la nuit il devient crème, comme sur l'accueil. */
    if (darkFill) {
      var p = style.getPropertyPriority('background-color') || style.getPropertyPriority('background');
      style.setProperty('background-color', CREAM, p);
      style.setProperty('background-image', 'none', p);
      style.setProperty('color', NIGHT, style.getPropertyPriority('color'));
    }
  }

  function walk(rules, visit) {
    for (var i = 0; i < rules.length; i++) {
      var r = rules[i];
      if (r.media && /print/.test(r.media.mediaText) && !/screen/.test(r.media.mediaText)) continue;
      if (r.styleSheet) { try { walk(r.styleSheet.cssRules, visit); } catch (e) {} }
      if (r.style && r.selectorText !== undefined) visit(r);
      if (r.cssRules && r.cssRules.length) walk(r.cssRules, visit);
    }
  }
  function sheets() {
    var list = [];
    [].forEach.call(document.styleSheets, function (s) {
      if (done.has(s)) return;
      if (s.href && (new URL(s.href)).origin !== location.origin) return;
      try { list.push([s, s.cssRules]); } catch (e) {}
    });
    /* Les variables d'abord : une règle peut utiliser celles d'une autre feuille. */
    list.forEach(function (p) {
      walk(p[1], function (r) {
        if (!/^(:root|html|body)/.test(r.selectorText)) return;
        for (var i = 0; i < r.style.length; i++) {
          if (r.style[i].indexOf('--') === 0) vars[r.style[i]] = r.style.getPropertyValue(r.style[i]).trim();
        }
      });
    });
    list.forEach(function (p) {
      done.add(p[0]);
      walk(p[1], function (r) {
        /* La carte et l'accueil gardent leurs couleurs. */
        if (/leaflet/.test(r.selectorText)) return;
        restyle(r.style, r.selectorText);
      });
    });
  }
  function inline(root) {
    if (!root.querySelectorAll) return;
    var list = [].slice.call(root.querySelectorAll('[style]'));
    if (root.hasAttribute && root.hasAttribute('style')) list.push(root);
    list.forEach(function (el) {
      if (done.has(el) || el.closest('.leaflet-container, svg')) return;
      done.add(el);
      restyle(el.style, el.className && el.className.baseVal === undefined ? el.className : '');
    });
  }

  /* Séries trop sombres d'un graphique : remplacées par les tons clairs de la palette. */
  var TONES = BO ? ['#3f6660', '#9a8450', '#2f2a1f', '#8fae9f'] : ['#c9d4b8', '#7fa8a3', '#f0e5c8', '#3f6660'];
  function tone(value, i) {
    if (Array.isArray(value)) return value.map(tone);
    var c = typeof value === 'string' && parse(value);
    return c && c[3] > 0.5 && (BO ? hsl(c[0], c[1], c[2])[2] > 0.75 : hsl(c[0], c[1], c[2])[2] < 0.26) ? TONES[i % TONES.length] : value;
  }
  function brighten(c) {
    c.data.datasets.forEach(function (d, i) {
      ['backgroundColor', 'borderColor', 'pointBackgroundColor'].forEach(function (key) {
        if (d[key] === undefined) return;
        /* La séparation entre les parts d'un anneau reprend la couleur de la surface. */
        if (key === 'borderColor' && /doughnut|pie/.test(c.config.type)) { d[key] = BO ? '#fffdf7' : '#171c15'; return; }
        d[key] = tone(d[key], i);
      });
    });
  }

  /* Graphiques : libellés et grilles lisibles sur fond nuit. */
  var chart;
  if (!window.Chart) {
    Object.defineProperty(window, 'Chart', {
      configurable: true,
      get: function () { return chart; },
      set: function (v) {
        chart = v;
        if (v && v.register) v.register({ id: 'mlkNight', beforeUpdate: brighten });
        if (v && v.defaults) { v.defaults.color = BO ? '#4a4434' : TONES[0]; v.defaults.borderColor = BO ? 'rgba(74, 68, 52, .16)' : 'rgba(201, 212, 184, .16)'; }
      }
    });
  }

  function run() { sheets(); inline(document.documentElement); }
  run();
  document.addEventListener('DOMContentLoaded', function () {
    run();
    new MutationObserver(function (records) {
      records.forEach(function (rec) {
        [].forEach.call(rec.addedNodes, function (n) {
          if (n.nodeName === 'STYLE' || n.nodeName === 'LINK') { n.addEventListener('load', sheets); sheets(); }
          else if (n.nodeType === 1) inline(n);
        });
      });
    }).observe(document.documentElement, { childList: true, subtree: true });
  });
  window.addEventListener('load', run);
})();
