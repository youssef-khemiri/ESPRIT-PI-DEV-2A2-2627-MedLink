/**
 * MEDLINK — Traduction globale FR / AR / EN + RTL pour le module Utilisateurs.
 * Lit la langue courante depuis <html lang="..."> (synchronisée avec $_SESSION['lang']).
 */
(function () {
  'use strict';

  var lang = (document.documentElement.getAttribute('lang') || 'fr').toLowerCase();
  if (['fr', 'ar', 'en'].indexOf(lang) === -1) lang = 'fr';

  var DICT = {
    en: {
      'Accueil': 'Home',
      'Pages': 'Pages',
      'Mon profil': 'My profile',
      'Back Office': 'Back Office',
      'Back Office Dons': 'Donations Back Office',
      'Back Office principal': 'Main Back Office',
      'Front Office': 'Front Office',
      'Déconnexion': 'Log out',
      'Dashboard': 'Dashboard',
      'Ajouter un compte': 'Add account',
      'Voir le site': 'View site',
      'Raccourcis rapides': 'Quick shortcuts',
      'Utilisateurs': 'Users',
      'Plateforme médicale intégrée': 'Integrated medical platform',
      'Bienvenue sur MEDLINK': 'Welcome to MEDLINK',
      'Vos services de santé': 'Your health services',
      'Prendre rendez-vous': 'Book appointment',
      'Créer une demande': 'Create request',
      'NOS MODULES': 'OUR MODULES',
      'À venir': 'Coming soon',
      'Dons': 'Donations',
      'Nutrition': 'Nutrition',
      'Marketplace': 'Marketplace',
      'Santé mentale': 'Mental Health',
      "Demande d'assistance": 'Assistance Request',
      'Rendez-vous': 'Appointments',
      '24/7 Assistance': '24/7 Assistance',
      'SAMU 190 - Urgences': 'Emergency 190',
      'Plateforme médicale': 'Medical platform',
      'Tunis, Tunisie': 'Tunis, Tunisia',
      'Soins & Bien-être': 'Care & Wellness',
      'Contact & Urgences': 'Contact & Emergencies',
      'Données patients protégées': 'Patient data protected',
      'Liste des utilisateurs': 'Users directory',
      'Ajouter un utilisateur': 'Add user',
      'UTILISATEURS': 'USERS',
      'ADMINS': 'ADMINS',
      'NORMAUX': 'STANDARD',
      'CE MOIS-CI': 'THIS MONTH',
      'Comptes totaux': 'Total accounts',
      'Accès Back Office': 'Back Office access',
      'Comptes patients': 'Patient accounts',
      'Nouveaux inscrits': 'New sign-ups',
      'Inscriptions par mois': 'Sign-ups per month',
      "Répartition par tranche d'âge": 'Age distribution',
      'Rechercher...': 'Search...',
      'Historique des comptes': 'Account history'
    },
    ar: {
      'Accueil': 'الرئيسية',
      'Pages': 'الصفحات',
      'Mon profil': 'ملفي الشخصي',
      'Back Office': 'لوحة الإدارة',
      'Back Office Dons': 'إدارة التبرعات',
      'Back Office principal': 'لوحة الإدارة الرئيسية',
      'Front Office': 'الواجهة الرئيسية',
      'Déconnexion': 'تسجيل الخروج',
      'Dashboard': 'لوحة التحكم',
      'Ajouter un compte': 'إضافة حساب',
      'Voir le site': 'عرض الموقع',
      'Raccourcis rapides': 'اختصارات سريعة',
      'Utilisateurs': 'المستخدمون',
      'Plateforme médicale intégrée': 'منصة طبية متكاملة',
      'Bienvenue sur MEDLINK': 'مرحباً بكم في MEDLINK',
      'Vos services de santé': 'خدماتكم الصحية',
      'Prendre rendez-vous': 'حجز موعد',
      'Créer une demande': 'إنشاء طلب',
      'NOS MODULES': 'وحداتنا',
      'À venir': 'قريباً',
      'Dons': 'التبرعات',
      'Nutrition': 'التغذية',
      'Marketplace': 'السوق',
      'Santé mentale': 'الصحة النفسية',
      "Demande d'assistance": 'طلب مساعدة',
      'Rendez-vous': 'المواعيد',
      '24/7 Assistance': 'مساعدة 24/7',
      'SAMU 190 - Urgences': 'الطوارئ 190',
      'Plateforme médicale': 'منصة طبية',
      'Tunis, Tunisie': 'تونس، تونس',
      'Soins & Bien-être': 'الرعاية والرفاهية',
      'Contact & Urgences': 'الاتصال والطوارئ',
      'Données patients protégées': 'بيانات المرضى محمية',
      'Liste des utilisateurs': 'قائمة المستخدمين',
      'Ajouter un utilisateur': 'إضافة مستخدم',
      'UTILISATEURS': 'المستخدمون',
      'ADMINS': 'المشرفون',
      'NORMAUX': 'مستخدمون عاديون',
      'CE MOIS-CI': 'هذا الشهر',
      'Comptes totaux': 'مجموع الحسابات',
      'Accès Back Office': 'صلاحية الإدارة',
      'Comptes patients': 'حسابات المرضى',
      'Nouveaux inscrits': 'مسجلون جدد',
      'Inscriptions par mois': 'التسجيلات حسب الشهر',
      "Répartition par tranche d'âge": 'التوزيع حسب الفئة العمرية',
      'Rechercher...': 'بحث...',
      'Historique des comptes': 'سجل الحسابات'
    }
  };

  if (lang === 'ar') {
    document.documentElement.setAttribute('dir', 'rtl');
  } else {
    document.documentElement.setAttribute('dir', 'ltr');
  }

  // Remplacer les liens de langue pour naviguer avec ?lang=xx (persistance session PHP)
  document.querySelectorAll('.fo-lang-btn, .bo-lang-btn').forEach(function (btn) {
    var code = (btn.getAttribute('data-lang') || '').toLowerCase();
    btn.classList.toggle('active', code === lang);
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      var u = new URL(window.location.href);
      u.searchParams.set('lang', code);
      window.location.href = u.toString();
    });
  });

  if (lang === 'fr' || !DICT[lang]) return;
  var map = DICT[lang];

  // Traduction des nœuds texte exacts (préserve icônes et structure HTML)
  var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, null);
  var node;
  while ((node = walker.nextNode())) {
    if (!node.parentElement) continue;
    var tag = node.parentElement.tagName;
    if (tag === 'SCRIPT' || tag === 'STYLE') continue;
    var raw = node.nodeValue;
    var trimmed = raw.trim();
    if (!trimmed) continue;
    if (map[trimmed]) {
      node.nodeValue = raw.replace(trimmed, map[trimmed]);
    } else if (trimmed.indexOf('Bonjour,') === 0 && lang === 'en') {
      node.nodeValue = raw.replace('Bonjour,', 'Hello,');
    } else if (trimmed.indexOf('Bonjour,') === 0 && lang === 'ar') {
      node.nodeValue = raw.replace('Bonjour,', 'مرحباً،');
    }
  }

  // Traduction des placeholders
  document.querySelectorAll('input[placeholder]').forEach(function (inp) {
    var ph = inp.getAttribute('placeholder');
    if (ph && map[ph]) inp.setAttribute('placeholder', map[ph]);
  });
})();
