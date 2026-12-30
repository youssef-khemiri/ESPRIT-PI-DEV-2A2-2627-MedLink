/* Template Projet Web — contrôle et validation des saisies (côté navigateur)
   Utilisé par la page de connexion/inscription et par le formulaire du Back Office.
   Règles déclarées dans le HTML : data-rule="required | email | age | password | optional". */
(function () {
  'use strict';

  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  // Règles déclarées dans le HTML : data-rule="required | email | age | name"
  function check(input) {
    var rules = (input.getAttribute('data-rule') || '').split(' ');
    var v = input.value.trim();
    if (rules.indexOf('password') !== -1) v = input.value; // le mot de passe n'est pas "trimmé"

    if (rules.indexOf('optional') !== -1 && v === '') return '';
    if (v === '') return 'Ce champ est obligatoire.';
    if (rules.indexOf('email') !== -1 && !EMAIL_RE.test(v)) return 'Veuillez saisir une adresse e-mail valide.';
    if (rules.indexOf('age') !== -1) {
      var n = Number(v);
      if (!/^\d+$/.test(v) || n < 1 || n > 120) return 'L\'âge doit être un nombre entre 1 et 120.';
    }
    // MODIF feat(validation): règle « phone » — numéro facultatif de 8 à 15 chiffres
    if (rules.indexOf('phone') !== -1 && !/^\+?\d{8,15}$/.test(v.replace(/\s+/g, ''))) {
      return 'Numéro de téléphone invalide (8 à 15 chiffres).';
    }
    return '';
  }

  function show(input, message) {
    var group = input.closest('.form-group, label');
    if (!group) return;
    var box = group.querySelector('.field-error');
    group.classList.toggle('has-error', message !== '');
    if (box) box.textContent = message;
  }

  // MODIF feat(validation): contrôle du type et de la taille de la photo côté navigateur
  // Photo de profil : type et taille contrôlés avant l'envoi (le serveur refait les mêmes contrôles)
  var IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
  function checkFile(input) {
    var file = input.files && input.files[0];
    if (!file) return '';
    if (IMAGE_TYPES.indexOf(file.type) === -1) return 'La photo doit être une image JPG, PNG, WEBP ou GIF.';
    var max = Number(input.getAttribute('data-max-mb') || 2);
    if (file.size > max * 1024 * 1024) return 'La photo est trop volumineuse (' + max + ' Mo maximum).';
    return '';
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var fields = form.querySelectorAll('[data-rule]');
    var files = form.querySelectorAll('input[type=file][data-max-mb]');

    files.forEach(function (input) {
      input.addEventListener('change', function () {
        var msg = checkFile(input);
        show(input, msg);
        // MODIF feat(validation): envoi automatique de la photo choisie
        // Bouton « Changer la photo » : l'image est envoyée dès qu'elle est choisie et valide
        if (!msg && input.hasAttribute('data-autosubmit') && input.files && input.files.length) form.submit();
      });
    });

    fields.forEach(function (input) {
      input.addEventListener('blur', function () { show(input, check(input)); });
      input.addEventListener('input', function () {
        if (input.closest('.form-group, label').classList.contains('has-error')) show(input, check(input));
      });
    });

    form.addEventListener('submit', function (e) {
      var firstBad = null;
      fields.forEach(function (input) {
        var msg = check(input);
        show(input, msg);
        if (msg && !firstBad) firstBad = input;
      });
      files.forEach(function (input) {
        var msg = checkFile(input);
        show(input, msg);
        if (msg && !firstBad) firstBad = input;
      });
      if (firstBad) {
        e.preventDefault();
        firstBad.focus();
        return;
      }
      // MODIF feat(validation): confirmation avant une action irréversible (data-confirm)
      // Action irréversible : confirmation (ex. suppression du compte)
      var question = form.getAttribute('data-confirm');
      if (question && !window.confirm(question)) e.preventDefault();
    });
  });

  // Animations discrètes au défilement (.ml-reveal)
  var revealEls = document.querySelectorAll('.ml-reveal');
  if (revealEls.length) {
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.12 });
      revealEls.forEach(function (el) { observer.observe(el); });
    } else {
      revealEls.forEach(function (el) { el.classList.add('is-visible'); });
    }
  }
})();
