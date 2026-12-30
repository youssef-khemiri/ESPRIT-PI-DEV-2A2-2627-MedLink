// MEDLINK — toutes les cartes et recherches d'adresses concernent la Tunisie ; « Ma position » explique ses échecs.
(function () {
  var SUD = 30.0, OUEST = 7.2, NORD = 37.7, EST = 11.9;

  /* 1. Cartes Leaflet : impossible de sortir de la Tunisie. */
  function limiter(L) {
    if (!L || !L.Map || L.__tunisie) return;
    L.__tunisie = true;
    L.Map.addInitHook(function () {
      this.options.maxBoundsViscosity = 1;
      this.setMinZoom(5);
      this.setMaxBounds([[SUD, OUEST], [NORD, EST]]);
    });
  }
  var leaflet = window.L;
  if (leaflet) limiter(leaflet);
  else Object.defineProperty(window, 'L', {
    configurable: true,
    get: function () { return leaflet; },
    set: function (value) { leaflet = value; limiter(value); }
  });

  /* 2. Recherche d'adresses : résultats tunisiens seulement. */
  var fetchOrigine = window.fetch;
  window.fetch = function (entree, options) {
    if (typeof entree !== 'string' || !/nominatim\.openstreetmap\.org|photon\.komoot\.io/.test(entree)) {
      return fetchOrigine.apply(this, arguments);
    }
    var url = new URL(entree);
    if (url.hostname === 'photon.komoot.io') {
      url.searchParams.set('bbox', [7.5, 30.2, 11.6, 37.6].join(','));
    } else if (url.pathname.indexOf('/search') === 0) {
      url.searchParams.set('countrycodes', 'tn');
    }
    var reponse = fetchOrigine.call(this, url.toString(), options);
    if (url.pathname.indexOf('/reverse') !== 0) return reponse;
    return reponse.then(function (r) {
      return r.clone().json().then(function (lieu) {
        var pays = lieu && lieu.address && lieu.address.country_code;
        if (!pays || pays === 'tn') return r;
        var message = 'Hors de la Tunisie : choisissez un point en Tunisie';
        return new Response(JSON.stringify({ display_name: message, address: {} }), { headers: { 'Content-Type': 'application/json' } });
      }, function () { return r; });
    });
  };

  /* 3. « Ma position » : second essai sans GPS précis, et un message clair si ça échoue. */
  function avertir(texte) {
    var bulle = document.getElementById('mlk-position');
    if (!bulle) {
      bulle = document.createElement('div');
      bulle.id = 'mlk-position';
      bulle.setAttribute('role', 'alert');
      bulle.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:100000;max-width:min(460px,92vw);'
        + 'padding:14px 18px;border-radius:12px;background:#f0e5c8;color:#0f110d;font:600 14px/1.45 system-ui,sans-serif;box-shadow:0 12px 32px rgba(0,0,0,.4)';
      document.body.appendChild(bulle);
    }
    bulle.textContent = texte;
    bulle.hidden = false;
    clearTimeout(bulle._fin);
    bulle._fin = setTimeout(function () { bulle.hidden = true; }, 9000);
  }

  var geo = navigator.geolocation;
  if (!geo) return;
  var lire = geo.getCurrentPosition.bind(geo);
  geo.getCurrentPosition = function (reussi, echec, options) {
    function rater(erreur, texte) {
      avertir(texte);
      if (echec) echec(erreur);
    }
    function recevoir(p) {
      var la = p.coords.latitude, lo = p.coords.longitude;
      if (la < SUD || la > NORD || lo < OUEST || lo > EST) {
        rater({ code: 2, message: 'hors de Tunisie' }, 'Votre position détectée est hors de Tunisie. Cliquez sur la carte ou saisissez votre adresse.');
        return;
      }
      reussi(p);
    }
    function expliquer(erreur) {
      if (!window.isSecureContext) {
        rater(erreur, 'La position ne fonctionne que sur https ou sur « localhost », pas avec une adresse comme 192.168.x.x.');
      } else if (erreur.code === 1) {
        rater(erreur, 'Accès à la position refusé. Autorisez-le avec l’icône à gauche de l’adresse, puis réessayez.');
      } else {
        rater(erreur, 'Position introuvable. Activez la localisation de Windows (Paramètres > Confidentialité > Localisation) et le Wi-Fi.');
      }
    }
    lire(recevoir, function (premiere) {
      if (premiere.code === 1) { expliquer(premiere); return; }
      lire(recevoir, expliquer, { enableHighAccuracy: false, timeout: 15000, maximumAge: 600000 });
    }, options || { enableHighAccuracy: true, timeout: 10000 });
  };
})();
