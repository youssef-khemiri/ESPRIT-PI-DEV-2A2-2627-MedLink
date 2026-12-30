/**
 * Traducteur dynamique complet FR / EN / AR pour le module MEDLINK Rendez-vous
 * - Remplace tous les textes visibles du site (Front Office & Back Office)
 * - Active automatiquement dir="rtl" pour l'arabe
 * - Mémorise la langue choisie dans localStorage
 */
(function () {
    const DICT = [
        // Navigation & contrôles
        ['Praticiens & Rôles', 'Practitioners & Roles', 'الأطباء والأدوار'],
        ['Carte des Cabinets', 'Clinics Map', 'خريطة العيادات'],
        ['Calendrier', 'Calendar', 'التقويم'],
        ['Réserver', 'Book Now', 'احجز الآن'],
        ['Mes Consultations', 'My Consultations', 'استشاراتي'],
        ['Back Office', 'Back Office', 'لوحة الإدارة'],
        ['Front Office', 'Front Office', 'واجهة المستخدم'],
        ['Mode senior', 'Senior mode', 'وضع كبار السن'],
        ['Dashboard', 'Dashboard', 'لوحة التحكم'],
        ['Médecins', 'Doctors', 'الأطباء'],
        ['Rôles Médicaux', 'Medical Roles', 'الأدوار الطبية'],
        ['Consultations', 'Consultations', 'الاستشارات'],
        ['Assistance 24/7', '24/7 Support', 'مساعدة 24/7'],
        ['SAMU 190 - Urgences', 'SAMU 190 - Emergencies', 'SAMU 190 - طوارئ'],
        ['Plateforme médicale', 'Medical platform', 'منصة طبية'],
        ['Tunis, Tunisie', 'Tunis, Tunisia', 'تونس، تونس'],
        ['Soins & Bien-être', 'Care & Wellness', 'رعاية وعافية'],
        ['Accueil', 'Home', 'الرئيسية'],
        ['Pages', 'Pages', 'الصفحات'],
        ['Mon profil', 'My profile', 'ملفي الشخصي'],
        ['Déconnexion', 'Sign out', 'تسجيل الخروج'],
        ['Accueil Rendez-vous', 'Appointments Home', 'رئيسية المواعيد'],
        ['Nutrition', 'Nutrition', 'التغذية'],
        ['Marketplace', 'Marketplace', 'المتجر'],
        ['Dons', 'Donations', 'التبرعات'],
        ['Santé mentale', 'Mental health', 'الصحة النفسية'],
        ["Demande d'assistance", 'Assistance request', 'طلب مساعدة'],
        ['Rendez-vous', 'Appointments', 'المواعيد'],
        ['À venir', 'Coming soon', 'قريبًا'],

        // Hero & intro
        ['SANTÉ & PRISE DE RENDEZ-VOUS', 'HEALTH & APPOINTMENT BOOKING', 'الصحة وحجز المواعيد'],
        ['Consultez vite,', 'Consult quickly,', 'استشر بسرعة،'],
        ['soignez mieux.', 'care better.', 'وتعالَج بشكل أفضل.'],
        ['Des médecins et professionnels de santé près de chez vous.', 'Doctors and healthcare professionals near you.', 'أطباء ومختصون في الرعاية الصحية بالقرب منك.'],
        ['Explorer maintenant', 'Explore now', 'استكشف الآن'],
        ['Prendre rendez-vous', 'Book an appointment', 'احجز موعدًا'],
        ['Médecins répertoriés', 'Listed doctors', 'أطباء مسجلون'],
        ['Rôles médicaux', 'Medical roles', 'أدوار طبية'],
        ['Disponibles maintenant', 'Available now', 'متاحون الآن'],

        // Sections & cartes
        ['GÉOLOCALISATION RÉELLE', 'REAL GEOLOCATION', 'الموقع الجغرافي الحقيقي'],
        ['Carte Interactive des Cabinets & Praticiens', 'Interactive Map of Clinics & Practitioners', 'خريطة تفاعلية للعيادات والأطباء'],
        ['Me localiser autour de moi', 'Locate me nearby', 'حدد موقعي القريب'],
        ['PLANNING EN DIRECT', 'LIVE SCHEDULE', 'الجدول المباشر'],
        ['Calendrier des Consultations & Rendez-vous', 'Consultations & Appointments Calendar', 'تقويم الاستشارات والمواعيد'],
        ['SUIVI DES RENDEZ-VOUS', 'APPOINTMENT TRACKING', 'متابعة المواعيد'],
        ['Disponible', 'Available', 'متاح'],
        ['Indisponible', 'Unavailable', 'غير متاح'],
        ['Voir fiche & carte', 'View profile & map', 'عرض البطاقة والخريطة'],
        ['Présentiel', 'In-person', 'حضوري'],
        ['En ligne WhatsApp', 'Online WhatsApp', 'عن بُعد عبر واتساب'],
        ['Envoyer sur WhatsApp', 'Send on WhatsApp', 'إرسال عبر واتساب'],
        ['Ticket & Détails RDV', 'Ticket & Appointment Details', 'تذكرة وتفاصيل الموعد'],

        // Formulaire RDV
        ['RÉSERVATION RAPIDE', 'QUICK BOOKING', 'حجز سريع'],
        ['Prendre un rendez-vous', 'Book an appointment', 'حجز موعد جديد'],
        ['Informations du rendez-vous', 'Appointment information', 'معلومات الموعد'],
        ['Type de praticien souhaité *', 'Preferred practitioner type *', 'نوع المختص المطلوب *'],
        ['Médecin disponible *', 'Available doctor *', 'الطبيب المتاح *'],
        ['Nom complet *', 'Full name *', 'الاسم الكامل *'],
        ['Téléphone Tunisien (8 chiffres) *', 'Tunisian Phone (8 digits) *', 'رقم الهاتف التونسي (8 أرقام) *'],
        ['Adresse E-mail *', 'Email address *', 'البريد الإلكتروني *'],
        ['Votre Ville / Zone *', 'Your City / Area *', 'المدينة / المنطقة *'],
        ['Date du rendez-vous *', 'Appointment date *', 'تاريخ الموعد *'],
        ['Heure du rendez-vous *', 'Appointment time *', 'وقت الموعد *'],
        ['Confirmer', 'Confirm', 'تأكيد'],
        ['Choisir une date', 'Choose a date', 'اختر تاريخًا'],

        // Chatbot
        ['Assistant IA Gemini', 'Gemini AI Assistant', 'المساعد الذكي Gemini'],
        ['Discussion IA', 'AI Chat', 'محادثة ذكية'],
        ['Réclamation', 'Complaint', 'شكوى'],
        ['Posez votre question...', 'Ask your question...', 'اطرح سؤالك...'],

        // Back Office
        ['Raccourcis rapides', 'Quick shortcuts', 'اختصارات سريعة'],
        ['Praticiens Dispos', 'Available Practitioners', 'المختصون المتاحون'],
        ['Ce mois-ci', 'This month', 'هذا الشهر'],
        ['Consultations par mois', 'Consultations per month', 'الاستشارات شهريًا'],
        ['Répartition MEDLINK', 'MEDLINK Distribution', 'توزيع MEDLINK'],
        ['Calendrier des Rendez-vous', 'Appointments Calendar', 'تقويم المواعيد'],
        ['Dernières Consultations', 'Latest Consultations', 'أحدث الاستشارات'],
        ['Voir tout', 'View all', 'عرض الكل'],
        ['Patient', 'Patient', 'المريض'],
        ['Praticien', 'Practitioner', 'الطبيب / المختص'],
        ['Date / Heure', 'Date / Time', 'التاريخ / الوقت'],
        ['Mode', 'Mode', 'الطريقة'],
        ['Statut', 'Status', 'الحالة'],
        ['Actions', 'Actions', 'إجراءات'],
        ['Enregistrer', 'Save', 'حفظ'],
        ['Filtrer', 'Filter', 'تصفية'],
        ['Tous', 'All', 'الكل']
    ];

    const originalTexts = new WeakMap();

    function applyLanguage(lang) {
        const idx = lang === 'en' ? 1 : (lang === 'ar' ? 2 : 0);
        document.documentElement.lang = lang;
        document.documentElement.dir = lang === 'ar' ? 'rtl' : 'ltr';
        localStorage.setItem('ml_lang', lang);
        localStorage.setItem('medlink_lang', lang);
        localStorage.setItem('medlink.lang', lang);

        document.querySelectorAll('.ml-lang-btn').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.mlLang === lang);
        });
        document.querySelectorAll('.rdv-lang-btn').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.lang === lang);
        });

        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
            acceptNode(node) {
                const parent = node.parentElement;
                if (!parent) return NodeFilter.FILTER_REJECT;
                const tag = parent.tagName;
                if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'TEXTAREA') return NodeFilter.FILTER_REJECT;
                if (!node.nodeValue || !node.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
                return NodeFilter.FILTER_ACCEPT;
            }
        });

        let node;
        while ((node = walker.nextNode())) {
            if (!originalTexts.has(node)) {
                originalTexts.set(node, node.nodeValue);
            }
            const orig = originalTexts.get(node);
            const trimmed = orig.trim();
            if (idx === 0) {
                node.nodeValue = orig;
                continue;
            }
            let replaced = orig;
            for (const row of DICT) {
                if (trimmed === row[0]) {
                    replaced = orig.replace(row[0], row[idx]);
                    break;
                }
            }
            node.nodeValue = replaced;
        }

        document.querySelectorAll('input[placeholder]').forEach((inp) => {
            if (!inp.dataset.origPlaceholder) inp.dataset.origPlaceholder = inp.placeholder;
            const orig = inp.dataset.origPlaceholder;
            if (idx === 0) {
                inp.placeholder = orig;
                return;
            }
            for (const row of DICT) {
                if (orig.trim() === row[0]) {
                    inp.placeholder = row[idx];
                    break;
                }
            }
        });
    }

    window.mlApplyLanguage = applyLanguage;

    document.addEventListener('DOMContentLoaded', () => {
        const saved = localStorage.getItem('ml_lang') || localStorage.getItem('medlink_lang') || 'fr';
        applyLanguage(saved);

        document.querySelectorAll('.ml-lang-btn').forEach((btn) => {
            btn.addEventListener('click', () => applyLanguage(btn.dataset.mlLang || 'fr'));
        });
        document.querySelectorAll('.rdv-lang-btn').forEach((btn) => {
            btn.addEventListener('click', () => applyLanguage(btn.dataset.lang || 'fr'));
        });

        const seniorBtn = document.getElementById('mlSeniorBtn');
        if (seniorBtn) {
            seniorBtn.addEventListener('click', () => {
                const active = document.body.classList.toggle('senior-mode');
                seniorBtn.classList.toggle('active', active);
            });
        }
    });
})();
