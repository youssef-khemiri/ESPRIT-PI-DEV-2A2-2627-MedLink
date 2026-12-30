/* MEDLINK — Page « Mon objectif poids » : champs adaptatifs + envoi sans rechargement. */
(function () {
  'use strict';
  var form = document.getElementById('og-form');      // absent quand les réponses sont déjà sauvegardées
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var ageInput = $('#age'), ageCat = $('#og-agecat'), pregnant = $('#og-pregnant'), extra = $('#og-goal-extra');
  var DEFAULT_HINT = ageCat ? ageCat.textContent : '';

  function val(name) { var r = form && form.querySelector('input[name="' + name + '"]:checked'); return r ? r.value : ''; }

  function sync() {
    if (!form || !ageInput) return;
    var age = parseInt(ageInput.value, 10);
    var sexe = val('sexe');
    var objectif = val('objectif');
    if (ageCat) {
      if (!age) ageCat.textContent = DEFAULT_HINT;
      else if (age < 3) ageCat.textContent = 'Avant 3 ans, demandez conseil au pédiatre.';
      else if (age < 12) ageCat.textContent = 'Enfant : on calcule des besoins de croissance, sans régime. Un objectif de poids se décide avec le pédiatre.';
      else if (age < 18) ageCat.textContent = 'Adolescent(e) : on calcule des besoins de croissance, sans régime. Un objectif de poids se décide avec un médecin.';
      else if (age < 65) ageCat.textContent = sexe === 'M' ? 'Homme adulte.' : sexe === 'F' ? 'Femme adulte.' : 'Adulte.';
      else ageCat.textContent = 'Senior : rythme doux et apport en protéines adapté pour préserver les muscles.';
    }
    if (pregnant) pregnant.hidden = !(sexe === 'F' && age >= 15 && age <= 50);
    if (extra) extra.hidden = !(objectif === 'perdre' || objectif === 'prendre');
  }
  if (form) {
    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
  }
  sync();

  // ---- Envoi sans rechargement : fetch, puis remplacement du bilan ----
  function swapFrom(html) {
    var doc = new DOMParser().parseFromString(html, 'text/html');
    var fb = doc.getElementById('og-feedback'), res = doc.getElementById('resultat');
    if (!fb || !res) return null;
    $('#og-feedback').innerHTML = fb.innerHTML;
    $('#resultat').innerHTML = res.innerHTML;
    return { hasErrors: !!$('#og-feedback .og-errors'), hasResult: !!$('#resultat .og-result') };
  }
  function scrollTo(el) {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    el.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
  }

  function busy(on) {
    var go = $('#og-go');
    if (!go) return;
    var label = go.querySelector('span'), icon = go.querySelector('i');
    go.disabled = on;
    if (label) label.textContent = on ? 'Analyse en cours… (jusqu’à 30 s)' : 'Analyser mon profil';
    if (icon) icon.className = 'fas ' + (on ? 'fa-spinner' : 'fa-wand-magic-sparkles');
  }

  // « Analyser mon profil » (réponses déjà sauvegardées) : envoi sans rechargement.
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches || !f.matches('.og-analyse') || !window.fetch || !window.DOMParser) return;   // sinon envoi classique
    e.preventDefault();
    var go = $('#og-go');
    if (go && go.disabled) return;
    busy(true);
    fetch(f.action, { method: 'POST', body: new URLSearchParams(new FormData(f)), credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error('http'); return r.text(); })
      .then(function (html) {
        var s = swapFrom(html);
        if (!s) throw new Error('page');
        busy(false);
        if (s.hasErrors) scrollTo($('#og-feedback'));
        else if (s.hasResult) { var r = $('#resultat'); scrollTo(r); r.focus({ preventScroll: true }); }
      })
      .catch(function () { busy(false); HTMLFormElement.prototype.submit.call(f); });
  });

  // ---- Boutons du bilan (délégués : le bilan est remplacé à chaque analyse) ----
  document.addEventListener('click', function (e) {
    if (e.target.closest && e.target.closest('.og-print')) window.print();
  });
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches || !f.matches('.og-inline') || !window.fetch || !window.DOMParser) return;
    e.preventDefault();
    fetch(f.action, { method: 'POST', body: new URLSearchParams(new FormData(f)), credentials: 'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        if (!swapFrom(html)) throw new Error('page');
        sync();
        scrollTo($('#questionnaire'));
      })
      .catch(function () { HTMLFormElement.prototype.submit.call(f); });
  });
})();
