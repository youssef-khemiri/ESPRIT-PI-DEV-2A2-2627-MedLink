/*
 * MEDLINK — langues FR / AR / EN.
 * Les pages sont écrites en français ; ce script remplace les textes connus par leur traduction.
 * Chaque ligne : français | arabe | anglais. {n} remplace un nombre.
 * Les données saisies (noms, e-mails, produits) ne sont pas traduites.
 */
(function () {
  if (window.__medlinkI18n) return;
  window.__medlinkI18n = true;
  'use strict';
  var T = `
Votre santé,|صحتك،|Your health,
connectée|متصلة|connected
Une plateforme médicale pour vos rendez-vous,|منصة طبية لمواعيدك|A medical platform for your appointments,
votre nutrition et votre bien-être.|وتغذيتك ورفاهيتك.|your nutrition and your well-being.
Passer l'intro →|تخطي المقدمة ←|Skip intro →
Cliquez pour entrer|انقر للدخول|Click to enter
réunit médecins, nutrition et assistance dans un seul espace de santé.|تجمع الأطباء والتغذية والمساعدة في فضاء صحي واحد.|brings doctors, nutrition and assistance into one health space.
/ Nos services|/ خدماتنا|/ Our services
Faites défiler ↓|مرر للأسفل ↓|Scroll down ↓
RDV|موعد|BOOK
NUTRI|تغذية|NUTRI
AIDE|مساعدة|HELP
CALME|هدوء|CALM
Choisissez votre praticien et réservez|اختر طبيبك واحجز|Choose your practitioner and book
votre créneau en ligne.|موعدك عبر الإنترنت.|your slot online.
Des repères nutritionnels adaptés|إرشادات غذائية مناسبة|Nutrition guidance suited
à votre état de santé.|لحالتك الصحية.|to your health condition.
Une assistance qui suit vos demandes|مساعدة تتابع طلباتك|Assistance that follows your requests
et vous oriente rapidement.|وتوجهك بسرعة.|and guides you quickly.
Un espace pour prendre soin|فضاء للعناية|A space to take care
de votre santé mentale.|بصحتك النفسية.|of your mental health.
Prendre rendez-vous →|احجز موعدا ←|Book an appointment →
Voir la nutrition →|استكشف التغذية ←|See nutrition →
Demander de l'aide →|اطلب المساعدة ←|Ask for help →
Découvrir →|اكتشف ←|Discover →
Matériel médical|المعدات الطبية|Medical equipment
Stéthoscope|سماعة الطبيب|Stethoscope
Tensiomètre|جهاز ضغط الدم|Blood pressure monitor
Thermomètre|ميزان الحرارة|Thermometer
Seringue|حقنة|Syringe
Seringues|حقن|Syringes
Fauteuil roulant|كرسي متحرك|Wheelchair
Oxymètre|مقياس الأكسجين|Pulse oximeter
Flacons|قوارير|Vials
Pilulier|علبة الأدوية|Pill organiser
24/7 Assistance|مساعدة 24/7|24/7 Assistance
Assistance 24/7|مساعدة 24/7|24/7 Assistance
SAMU {n} - Urgences|الإسعاف {n} - طوارئ|SAMU {n} - Emergencies
SAMU {n} — Urgences 24/7|الإسعاف {n} — طوارئ 24/7|SAMU {n} — 24/7 emergencies
Plateforme médicale|منصة طبية|Medical platform
Tunis, Tunisie|تونس العاصمة، تونس|Tunis, Tunisia
Soins & Bien-être|العلاج والعافية|Care & Well-being
Choix de la langue|اختيار اللغة|Language selection
Notifications|الإشعارات|Notifications
Menu|القائمة|Menu
Navigation|التنقل|Navigation
Navigation principale|التنقل الرئيسي|Main navigation
Accueil|الرئيسية|Home
Accueil Nutrition|رئيسية التغذية|Nutrition Home
Commencez votre parcours nutritionnel|ابدأ رحلتك الغذائية|Start your diet journey
Accueil Marketplace|رئيسية المتجر|Marketplace Home
Accueil Rendez-vous|رئيسية المواعيد|Appointments Home
Pages|الصفحات|Pages
Nutrition|التغذية|Nutrition
Marketplace|المتجر|Marketplace
MARKETPLACE|المتجر|MARKETPLACE
Dons|التبرعات|Donations
À venir|قريباً|Coming soon
Santé mentale|الصحة النفسية|Mental health
Demande d'assistance|طلب المساعدة|Assistance request
Rendez-vous|المواعيد|Appointments
Mon profil|ملفي الشخصي|My profile
Back Office|لوحة الإدارة|Back Office
Déconnexion|تسجيل الخروج|Log out
Connexion|تسجيل الدخول|Sign in
Se connecter|دخول|Sign in
Créer un compte|إنشاء حساب|Create an account
MEDLINK — Connexion|MEDLINK — تسجيل الدخول|MEDLINK — Sign in
MEDLINK — Espace Patient|MEDLINK — فضاء المريض|MEDLINK — Patient area
MEDLINK — Mon profil|MEDLINK — ملفي الشخصي|MEDLINK — My profile
MEDLINK — Back Office|MEDLINK — لوحة الإدارة|MEDLINK — Back Office
MEDLINK Back Office|لوحة إدارة MEDLINK|MEDLINK Back Office
MEDLINK — Espace utilisateurs|MEDLINK — فضاء المستخدمين|MEDLINK — User area
MEDLINK — Administration|MEDLINK — الإدارة|MEDLINK — Administration
PLATEFORME MÉDICALE INTÉGRÉE|منصة طبية متكاملة|INTEGRATED MEDICAL PLATFORM
Plateforme médicale intégrée|منصة طبية متكاملة|Integrated medical platform
Gérez votre santé en toute sérénité.|اعتنِ بصحتك بكل طمأنينة.|Manage your health with peace of mind.
Créez votre compte ou connectez-vous pour accéder à votre espace patient MEDLINK et à l'ensemble de vos services de soins.|أنشئ حسابك أو سجّل الدخول للوصول إلى فضاء المريض وجميع خدمات الرعاية.|Create your account or sign in to reach your MEDLINK patient area and all your care services.
Données chiffrées|بيانات مشفّرة|Encrypted data
Espace personnalisé|فضاء شخصي|Personal space
Session sécurisée|جلسة آمنة|Secure session
Bon retour !|مرحباً بعودتك!|Welcome back!
Connectez-vous avec votre adresse e-mail et votre mot de passe.|سجّل الدخول بالبريد الإلكتروني وكلمة المرور.|Sign in with your email address and password.
E-mail|البريد الإلكتروني|Email
Mot de passe|كلمة المرور|Password
Votre mot de passe|كلمة المرور الخاصة بك|Your password
Créer votre compte|أنشئ حسابك|Create your account
Renseignez vos informations pour rejoindre MEDLINK.|أدخل معلوماتك للانضمام إلى MEDLINK.|Enter your details to join MEDLINK.
Prénom|الاسم|First name
Nom|اللقب|Last name
Âge|العمر|Age
{n} caractères minimum|{n} أحرف على الأقل|At least {n} characters
Créer mon compte|إنشاء حسابي|Create my account
Bienvenue sur|مرحباً بكم في|Welcome to
Une offre de soins complète, regroupée au même endroit pour simplifier votre quotidien. Accédez à l'ensemble de nos modules de santé : nutrition, marketplace, dons, santé mentale, assistance et prise de rendez-vous.|خدمات رعاية متكاملة في مكان واحد لتسهيل حياتك اليومية. استفد من جميع وحداتنا الصحية: التغذية والمتجر والتبرعات والصحة النفسية والمساعدة وحجز المواعيد.|Complete care services in one place to simplify your daily life. Access all our health modules: nutrition, marketplace, donations, mental health, assistance and appointments.
Accédez à l'ensemble de nos modules de santé : nutrition, marketplace, dons, santé mentale, assistance et prise de rendez-vous.|استفد من جميع وحداتنا الصحية: التغذية والمتجر والتبرعات والصحة النفسية والمساعدة وحجز المواعيد.|Access all our health modules: nutrition, marketplace, donations, mental health, assistance and appointments.
Une offre de soins complète, regroupée au même endroit pour simplifier votre quotidien.|خدمات رعاية متكاملة في مكان واحد لتسهيل حياتك اليومية.|Complete care services in one place to simplify your daily life.
Vos services de santé|خدماتك الصحية|Your health services
Prendre rendez-vous|حجز موعد|Book an appointment
Suivi de grossesse et préparation à l'accouchement, avec une écoute attentive.|متابعة الحمل والتحضير للولادة بإصغاء واهتمام.|Pregnancy follow-up and birth preparation, with attentive listening.
Examen de la vue, correction et dépistage des maladies des yeux.|فحص النظر وتصحيحه والكشف عن أمراض العيون.|Eye exams, vision correction and screening for eye diseases.
Prise en charge des oreilles, du nez et de la gorge, chez l'adulte et l'enfant.|علاج أمراض الأذن والأنف والحنجرة للكبار والصغار.|Care for ears, nose and throat, for adults and children.
Alignement des dents et correction du sourire, à tout âge.|تقويم الأسنان وتصحيح الابتسامة في كل الأعمار.|Teeth alignment and smile correction, at any age.
En savoir plus|اعرف المزيد|Read more
Obstétricien|طبيب توليد|Obstetrician
Ophtalmologue|طبيب عيون|Ophthalmologist
ORL|أنف وأذن وحنجرة|ENT specialist
Orthodontiste|مقوم أسنان|Orthodontist
Notre|فريق|Our
équipe|العمل|team
Notre équipe|فريق العمل|Our team
Nos|كادرنا|Our
professionnels|المهني|professionals
Nos professionnels|كادرنا المهني|Our professionals
Des médecins de plusieurs spécialités vous accompagnent. Choisissez le praticien qui vous convient et réservez votre créneau en ligne.|أطباء من عدة اختصاصات يرافقونكم. اختاروا الطبيب المناسب واحجزوا موعدكم عبر الإنترنت.|Doctors from several specialties are here for you. Choose the practitioner who suits you and book your slot online.
Voir tous les médecins|عرض جميع الأطباء|See all doctors
Cardiologue|طبيب قلب|Cardiologist
Dentiste|طبيب أسنان|Dentist
Dermatologue|طبيب جلدية|Dermatologist
Endocrinologue|طبيب غدد|Endocrinologist
Message de bienvenue|رسالة ترحيب|Welcome message
Bienvenue sur MEDLINK|مرحباً بكم في MEDLINK|Welcome to MEDLINK
Connectez-vous pour profiter de nos services : nutrition, marketplace, dons, santé mentale, assistance et rendez-vous.|سجّل الدخول للاستفادة من خدماتنا: التغذية والمتجر والتبرعات والصحة النفسية والمساعدة وحجز المواعيد.|Sign in to use our services: nutrition, marketplace, donations, mental health, assistance and appointments.
Créer une demande|إنشاء طلب|Create a request
NOS MODULES|وحداتنا|OUR MODULES
Nos Modules|وحداتنا|Our modules
Modules MEDLINK|وحدات MEDLINK|MEDLINK modules
Disponible|متاح|Available
Prenez un moment pour vous|خصص لحظة لنفسك|Take a moment for yourself
Comment vous sentez-vous aujourd’hui ? Passez un test de bien-être : quelques minutes suffisent.|كيف تشعر اليوم؟ أجرِ اختبار العافية: بضع دقائق تكفي.|How are you feeling today? Take a well-being test: a few minutes is enough.
Back Office Santé mentale|إدارة الصحة النفسية|Mental health back office
Aucune notification pour le moment.|لا توجد إشعارات حالياً.|No notifications yet.
Votre rendez-vous est confirmé|تم تأكيد موعدكم|Your appointment is confirmed
Votre rendez-vous n'a pas été confirmé|لم يتم تأكيد موعدكم|Your appointment was not confirmed
Votre demande de rendez-vous est en attente|طلب موعدكم قيد الانتظار|Your appointment request is pending
Votre commande est enregistrée|تم تسجيل طلبكم|Your order is registered
Votre commande est confirmée|تم تأكيد طلبكم|Your order is confirmed
Votre commande est expédiée|تم شحن طلبكم|Your order has been shipped
Votre commande est livrée|تم تسليم طلبكم|Your order has been delivered
Votre commande est annulée|تم إلغاء طلبكم|Your order was cancelled
Votre produit est publié|تم نشر منتجكم|Your product is published
Votre publication a été refusée|تم رفض منشوركم|Your listing was refused
Votre publication attend la validation|منشوركم في انتظار المصادقة|Your listing is awaiting approval
Votre bilan de santé mentale est disponible|تقرير صحتكم النفسية متاح|Your mental health report is available
Votre demande d'assistance est enregistrée|تم تسجيل طلب المساعدة|Your assistance request is registered
Nouveau message de l'équipe|رسالة جديدة من الفريق|New message from the team
Votre bilan objectif poids est enregistré|تم تسجيل تقرير هدف الوزن|Your weight goal report is saved
Nouveauté sur vos dons|جديد بخصوص تبرعاتكم|Update on your donations
Back Office Nutrition|إدارة التغذية|Nutrition back office
Tapez votre code ici|اكتب رمزك هنا|Type your code here
Codes disponibles :|الرموز المتاحة:|Available codes:
Plans alimentaires personnalisés, suivi nutritionnel et conseils diététiques adaptés à vos objectifs.|برامج غذائية مخصصة ومتابعة ونصائح تناسب أهدافك.|Personalised meal plans, nutrition tracking and dietary advice suited to your goals.
Accéder au module|الدخول إلى الوحدة|Open module
Produits de santé, compléments alimentaires et équipements médicaux sélectionnés par nos experts.|منتجات صحية ومكملات غذائية ومعدات طبية يختارها خبراؤنا.|Health products, supplements and medical equipment chosen by our experts.
Soutenez les campagnes médicales solidaires et contribuez aux actions de santé communautaire.|ادعم الحملات الطبية التضامنية وساهم في الصحة المجتمعية.|Support medical solidarity campaigns and community health actions.
Accompagnement psychologique, ressources bien-être et suivi de votre équilibre mental.|دعم نفسي وموارد للعافية ومتابعة توازنك النفسي.|Psychological support, well-being resources and mental balance tracking.
Besoin d'aide rapide ? Envoyez une demande d'assistance médicale ou technique à notre équipe.|تحتاج مساعدة سريعة؟ أرسل طلباً طبياً أو تقنياً إلى فريقنا.|Need quick help? Send a medical or technical assistance request to our team.
Prenez rendez-vous en ligne avec nos professionnels de santé et consultez votre planning.|احجز موعدك عبر الإنترنت مع مهنيي الصحة واطّلع على جدولك.|Book online with our health professionals and check your schedule.
À propos de MEDLINK|حول MEDLINK|About MEDLINK
À PROPOS DE NOTRE SITE WEB|حول موقعنا|ABOUT OUR WEBSITE
Une plateforme médicale intégrée, pensée pour votre bien-être|منصة طبية متكاملة صُممت من أجل راحتك|An integrated medical platform designed for your well-being
est une plateforme de santé numérique qui réunit en un seul espace l'ensemble des services essentiels pour accompagner les patients et leurs familles au quotidien.|منصة صحية رقمية تجمع في فضاء واحد الخدمات الأساسية لمرافقة المرضى وعائلاتهم يومياً.|is a digital health platform bringing together the essential services that support patients and their families every day.
Que vous souhaitiez suivre un programme nutritionnel adapté, commander du matériel médical sur notre marketplace, participer à des campagnes de dons solidaires, bénéficier d'un soutien en santé mentale, solliciter une assistance d'urgence ou planifier un rendez-vous médical, MEDLINK centralise votre parcours de soins avec simplicité et confidentialité.|سواء أردت اتباع برنامج غذائي أو طلب معدات طبية أو المشاركة في حملات التبرع أو الحصول على دعم نفسي أو طلب مساعدة عاجلة أو حجز موعد، يجمع MEDLINK مسار علاجك ببساطة وسرية.|Whether you want to follow a nutrition programme, order medical equipment, join donation campaigns, get mental health support, request urgent help or plan a medical appointment, MEDLINK brings your care together simply and privately.
Modules de santé|وحدات صحية|Health modules
Assistance & IA|المساعدة والذكاء الاصطناعي|Assistance & AI
Sécurisé & privé|آمن وخاص|Secure & private
Parcours de soins unifié|مسار علاج موحّد|Unified care journey
Retrouvez vos rendez-vous, demandes d'assistance et suivis santé depuis un espace patient unique.|تجد مواعيدك وطلباتك ومتابعتك الصحية في فضاء واحد.|Find your appointments, requests and health follow-up in one patient area.
Accessibilité & Mode Senior|سهولة الاستخدام ووضع كبار السن|Accessibility & Senior mode
Une interface claire, multilingue (FR, AR, EN) et dotée d'un mode senior pour un confort optimal.|واجهة واضحة متعددة اللغات مع وضع لكبار السن.|A clear multilingual interface (FR, AR, EN) with a senior mode for comfort.
Assistant IA intégré|مساعد ذكي مدمج|Built-in AI assistant
Posez vos questions à tout moment à notre assistant virtuel disponible en bas à droite de l'écran.|اطرح أسئلتك في أي وقت على المساعد الافتراضي أسفل الشاشة.|Ask our virtual assistant anything, at the bottom right of the screen.
Solidarité médicale|التضامن الطبي|Medical solidarity
Soutenez des actions communautaires et accédez rapidement à l'aide médicale en cas d'urgence.|ادعم المبادرات المجتمعية واحصل بسرعة على المساعدة الطبية عند الطوارئ.|Support community actions and get medical help quickly in an emergency.
Plateforme médicale intégrée dédiée à la simplification de votre accès aux soins, à la prévention, au bien-être et à la solidarité en santé.|منصة طبية متكاملة لتسهيل الوصول إلى العلاج والوقاية والعافية والتضامن الصحي.|An integrated medical platform making care, prevention, well-being and health solidarity easier.
Contact & Urgences|الاتصال والطوارئ|Contact & Emergencies
Données patients protégées|بيانات المرضى محمية|Patient data protected
© {n} MEDLINK — Plateforme médicale intégrée. Tous droits réservés.|© {n} MEDLINK — منصة طبية متكاملة. جميع الحقوق محفوظة.|© {n} MEDLINK — Integrated medical platform. All rights reserved.
Développé avec soin pour votre santé|طُوّر بعناية من أجل صحتك|Built with care for your health
Besoin d'aide ? Posez une question|تحتاج مساعدة؟ اطرح سؤالاً|Need help? Ask a question
Besoin d'aide ? Posez votre question|تحتاج مساعدة؟ اطرح سؤالك|Need help? Ask your question
Ouvrir l'assistant IA MEDLINK|فتح المساعد الذكي|Open the MEDLINK AI assistant
Ouvrir l'assistant IA MedLink|فتح المساعد الذكي|Open the MedLink AI assistant
Assistant IA MEDLINK|المساعد الذكي MEDLINK|MEDLINK AI assistant
Posez-moi n'importe quelle question|اسألني أي سؤال|Ask me anything
Fermer|إغلاق|Close
Bonjour ! Je suis l'assistant IA MEDLINK. Comment puis-je vous aider aujourd'hui ?|مرحباً! أنا مساعد MEDLINK الذكي. كيف يمكنني مساعدتك اليوم؟|Hello! I'm the MEDLINK AI assistant. How can I help you today?
Écrivez votre question...|اكتب سؤالك...|Type your question...
Envoyer|إرسال|Send
Mon espace|فضائي|My space
Gérez vos informations personnelles, votre photo de profil et la sécurité de votre compte.|أدِر معلوماتك الشخصية وصورتك وأمان حسابك.|Manage your personal details, profile photo and account security.
Changer la photo|تغيير الصورة|Change photo
Envoyer la photo|إرسال الصورة|Upload photo
{n} ans|{n} سنة|{n} years old
Téléphone|الهاتف|Phone
Non renseigné|غير محدد|Not provided
Membre depuis|عضو منذ|Member since
Informations|المعلومات|Information
Modifier mes informations|تعديل معلوماتي|Edit my details
Adresse e-mail|البريد الإلكتروني|Email address
Numéro de téléphone (facultatif)|رقم الهاتف (اختياري)|Phone number (optional)
ex. {n} {n} {n}|مثال {n} {n} {n}|e.g. {n} {n} {n}
Nouveau mot de passe (laisser vide pour ne pas le changer)|كلمة مرور جديدة (اتركها فارغة للإبقاء على الحالية)|New password (leave empty to keep it)
Mot de passe actuel (requis pour changer l'e-mail ou le mot de passe)|كلمة المرور الحالية (مطلوبة لتغيير البريد أو كلمة المرور)|Current password (required to change email or password)
Enregistrer les modifications|حفظ التغييرات|Save changes
Retour à l'accueil|العودة إلى الرئيسية|Back to home
Zone sensible|منطقة حساسة|Danger zone
Supprimer mon compte|حذف حسابي|Delete my account
Un compte administrateur ne peut pas être supprimé depuis cette page : il doit toujours rester au moins un administrateur.|لا يمكن حذف حساب المدير من هذه الصفحة: يجب أن يبقى مدير واحد على الأقل.|An administrator account cannot be deleted here: at least one administrator must remain.
© {n} MEDLINK — Vos informations personnelles ne sont visibles que par vous et par l'administration de la clinique.|© {n} MEDLINK — معلوماتك الشخصية لا يراها إلا أنت وإدارة المصحة.|© {n} MEDLINK — Your personal details are visible only to you and the clinic administration.
Accueil — MedLink Marketplace|الرئيسية — متجر MedLink|Home — MedLink Marketplace
Catalogue — MedLink Marketplace|الكتالوج — متجر MedLink|Catalogue — MedLink Marketplace
Mon panier — MedLink Marketplace|سلتي — متجر MedLink|My cart — MedLink Marketplace
Mes commandes — MedLink Marketplace|طلباتي — متجر MedLink|My orders — MedLink Marketplace
Mes factures — MedLink Marketplace|فواتيري — متجر MedLink|My invoices — MedLink Marketplace
Aller au contenu principal|الانتقال إلى المحتوى|Skip to main content
Mes commandes|طلباتي|My orders
Navigation principale MEDLINK|التنقل الرئيسي|MEDLINK main navigation
Navigation Marketplace|التنقل في المتجر|Marketplace navigation
Catalogue|الكتالوج|Catalogue
Mon panier|سلتي|My cart
Vendre|بيع|Sell
Vendre un produit|بيع منتج|Sell a product
Mes publications|إعلاناتي|My listings
Publications|الإعلانات|Listings
Envoyer pour confirmation|إرسال للتأكيد|Send for approval
En attente de confirmation|في انتظار التأكيد|Awaiting approval
Mes factures|فواتيري|My invoices
Portail Marketplace|بوابة المتجر|Marketplace portal
Marketplace médicale|المتجر الطبي|Medical marketplace
Du matériel certifié, livré avec sérénité.|معدات معتمدة تصلك بكل طمأنينة.|Certified equipment, delivered with peace of mind.
Commandez vos équipements de santé en dinar tunisien, suivez vos livraisons et téléchargez vos factures. Livraison offerte dès {n},{n} TND HT.|اطلب معداتك الصحية بالدينار التونسي وتابع التوصيل وحمّل فواتيرك. توصيل مجاني ابتداءً من {n},{n} دينار دون أداءات.|Order health equipment in Tunisian dinars, track deliveries and download invoices. Free delivery from {n},{n} TND excl. tax.
Voir le catalogue|عرض الكتالوج|View catalogue
Tensiomètres|أجهزة قياس الضغط|Blood pressure monitors
Fauteuils roulants|الكراسي المتحركة|Wheelchairs
Compléments et soins|مكملات وعناية|Supplements and care
Conseil en pharmacie|نصائح الصيدلي|Pharmacy advice
Votre pharmacie en ligne|صيدليتك على الإنترنت|Your online pharmacy
Mettre en pause|إيقاف مؤقت|Pause
Image précédente|الصورة السابقة|Previous image
Image suivante|الصورة التالية|Next image
Catalogue à venir|الكتالوج قريباً|Catalogue coming soon
Le catalogue est en cours de préparation. Revenez bientôt.|الكتالوج قيد الإعداد. عد قريباً.|The catalogue is being prepared. Come back soon.
Poser une question à l'assistant|اسأل المساعد|Ask the assistant
Engagements MedLink Marketplace|التزامات متجر MedLink|MedLink Marketplace commitments
Livraison offerte dès {n},{n} TND|توصيل مجاني ابتداءً من {n},{n} دينار|Free delivery from {n},{n} TND
En dessous du seuil HT, tarif unique transparent de {n},{n} TND.|دون هذا المبلغ، تعريفة موحدة قدرها {n},{n} دينار.|Below this amount, a flat fee of {n},{n} TND.
Facturation claire en TND|فوترة واضحة بالدينار|Clear billing in TND
Détail HT, TVA {n} % et facture PDF téléchargeable dès validation de votre commande.|تفاصيل الأسعار والأداء {n} % وفاتورة PDF فور تأكيد الطلب.|Net amount, {n}% VAT and a PDF invoice as soon as you confirm your order.
Accompagnement dédié|مرافقة خاصة|Dedicated support
Un assistant disponible à tout moment pour orienter vos choix et suivre vos commandes.|مساعد متاح دائماً لتوجيه اختياراتك ومتابعة طلباتك.|An assistant available at any time to guide your choices and track your orders.
Offres en cours|العروض الحالية|Current offers
Codes promo actifs|رموز التخفيض المفعّلة|Active promo codes
Saisissez l'un de ces codes dans votre panier avant de valider votre commande.|أدخل أحد هذه الرموز في السلة قبل تأكيد الطلب.|Enter one of these codes in your cart before confirming your order.
En {n} étapes simples|في {n} خطوات بسيطة|In {n} simple steps
Comment ça marche|كيف تعمل الخدمة|How it works
Choisissez votre équipement|اختر معداتك|Choose your equipment
Catalogue médical vérifié|كتالوج طبي موثوق|Verified medical catalogue
Filtrez par catégorie, prix ou disponibilité en stock et consultez les avis des patients.|صفِّ حسب الفئة أو السعر أو التوفر واطّلع على آراء المرضى.|Filter by category, price or stock and read patient reviews.
Validez votre panier|أكّد سلتك|Confirm your cart
Calcul HT, TVA et promo|احتساب السعر والأداء والتخفيض|Net, VAT and promo calculation
Ajustez vos quantités, appliquez un code promo actif et vérifiez la livraison en TND.|عدّل الكميات وطبّق رمز التخفيض وتحقق من التوصيل.|Adjust quantities, apply a promo code and check delivery in TND.
Suivez et téléchargez|تابع وحمّل|Track and download
Commande & facture PDF|الطلب وفاتورة PDF|Order & PDF invoice
Suivez l'avancement de votre commande et téléchargez votre facture PDF depuis votre espace.|تابع طلبك وحمّل فاتورتك من فضائك.|Track your order and download your PDF invoice from your space.
Health Platform — matériel médical pour tous.|منصة الصحة — معدات طبية للجميع.|Health Platform — medical equipment for everyone.
© {n} MedLink Marketplace|© {n} متجر MedLink|© {n} MedLink Marketplace
Assistant MedLink|مساعد MedLink|MedLink assistant
Boutique & commandes|المتجر والطلبات|Shop & orders
Fermer l'assistant|إغلاق المساعد|Close assistant
L'assistant écrit…|المساعد يكتب…|The assistant is typing…
Votre message|رسالتك|Your message
Posez votre question…|اطرح سؤالك…|Ask your question…
Envoyer le message|إرسال الرسالة|Send message
Assistant automatique — ne remplace pas un avis médical.|مساعد آلي — لا يعوّض استشارة الطبيب.|Automated assistant — not a substitute for medical advice.
Supprimer ce message ?|حذف هذه الرسالة؟|Delete this message?
Ce message ainsi que la réponse associée de l'assistant seront supprimés.|ستُحذف الرسالة ورد المساعد عليها.|This message and the assistant's reply will be deleted.
Annuler|إلغاء|Cancel
Supprimer|حذف|Delete
Catalogue matériel médical|كتالوج المعدات الطبية|Medical equipment catalogue
{n} produit disponible · Commandez en ligne vos dispositifs médicaux et équipements de suivi.|{n} منتج متوفر · اطلب أجهزتك الطبية عبر الإنترنت.|{n} product available · Order medical devices and monitoring equipment online.
{n} produits disponibles · Commandez en ligne vos dispositifs médicaux et équipements de suivi.|{n} منتجات متوفرة · اطلب أجهزتك الطبية عبر الإنترنت.|{n} products available · Order medical devices and monitoring equipment online.
Présentation Marketplace|تقديم المتجر|About the marketplace
Livraison offerte dès|توصيل مجاني ابتداءً من|Free delivery from
HT — équipements certifiés et facturation immédiate en dinar tunisien.|دون أداءات — معدات معتمدة وفوترة فورية بالدينار التونسي.|excl. tax — certified equipment and instant billing in Tunisian dinars.
Filtrer le catalogue|تصفية الكتالوج|Filter the catalogue
Rechercher|بحث|Search
Nom ou description…|الاسم أو الوصف…|Name or description…
Catégorie|الفئة|Category
Toutes|الكل|All
Prix min. (TND)|أدنى سعر (دينار)|Min. price (TND)
Prix max. (TND)|أقصى سعر (دينار)|Max. price (TND)
Trier par|ترتيب حسب|Sort by
Plus récents|الأحدث|Newest
Prix croissant|السعر تصاعدياً|Price: low to high
Prix décroissant|السعر تنازلياً|Price: high to low
Mieux notés|الأعلى تقييماً|Top rated
En stock uniquement|المتوفر فقط|In stock only
Filtrer|تصفية|Filter
Le catalogue est vide pour le moment.|الكتالوج فارغ حالياً.|The catalogue is empty for now.
Les équipements médicaux publiés apparaîtront ici.|ستظهر المعدات المنشورة هنا.|Published medical equipment will appear here.
Vérifiez vos articles, appliquez un code promo et finalisez votre commande.|راجع مشترياتك وطبّق رمز التخفيض وأتمم طلبك.|Check your items, apply a promo code and complete your order.
Information livraison|معلومات التوصيل|Delivery information
Plus que|بقي|Only
d'achat HT pour bénéficier de la livraison offerte.|من المشتريات للحصول على التوصيل المجاني.|more (excl. tax) to get free delivery.
Votre panier est vide|سلتك فارغة|Your cart is empty
Parcourez le catalogue pour ajouter du matériel médical.|تصفّح الكتالوج لإضافة معدات طبية.|Browse the catalogue to add medical equipment.
Suivez l'avancement de vos achats et téléchargez vos factures PDF.|تابع مشترياتك وحمّل فواتيرك.|Track your purchases and download PDF invoices.
Suivi des commandes|متابعة الطلبات|Order tracking
Retrouvez l'historique complet de vos commandes MedLink, leurs montants TTC en TND et leur statut d'expédition.|سجل طلباتك الكامل ومبالغها وحالة شحنها.|Your full order history, amounts in TND and shipping status.
Filtrer mes commandes|تصفية طلباتي|Filter my orders
Statut|الحالة|Status
Tous|الكل|All
En attente|في الانتظار|Pending
Confirmée|مؤكدة|Confirmed
Expédiée|مشحونة|Shipped
Livrée|مُسلَّمة|Delivered
Annulée|ملغاة|Cancelled
Du|من|From
Au|إلى|To
Réinitialiser|إعادة ضبط|Reset
Aucune commande pour le moment|لا توجد طلبات حالياً|No orders yet
Vos commandes apparaîtront ici après validation de votre panier.|ستظهر طلباتك هنا بعد تأكيد السلة.|Your orders will appear here after checkout.
Retour au catalogue|العودة إلى الكتالوج|Back to catalogue
Consultez et téléchargez vos factures acquittées en dinar tunisien.|اطّلع على فواتيرك المدفوعة وحمّلها.|View and download your paid invoices.
Information facturation|معلومات الفوترة|Billing information
Chaque commande validée génère automatiquement une facture PDF détaillée avec TVA à {n} %.|كل طلب مؤكد يُصدر فاتورة PDF مفصلة بأداء {n} %.|Each confirmed order generates a detailed PDF invoice with {n}% VAT.
Aucune facture disponible|لا توجد فواتير|No invoice available
Une facture est générée automatiquement à chaque commande validée.|تُنشأ فاتورة آلياً عند كل طلب مؤكد.|An invoice is created for each confirmed order.
Ajouter au panier|أضف إلى السلة|Add to cart
En stock|متوفر|In stock
Rupture de stock|نفدت الكمية|Out of stock
Quantité|الكمية|Quantity
Prix|السعر|Price
Retirer|إزالة|Remove
Vider le panier|إفراغ السلة|Empty cart
Valider la commande|تأكيد الطلب|Place order
Sous-total HT|المجموع دون أداءات|Subtotal excl. tax
Livraison|التوصيل|Delivery
Code promo|رمز التخفيض|Promo code
Appliquer|تطبيق|Apply
Description|الوصف|Description
Voir|عرض|View
Voir le site|عرض الموقع|View site
Dashboard|لوحة القيادة|Dashboard
Ajouter un compte|إضافة حساب|Add account
Back Office Marketplace|إدارة المتجر|Marketplace Back Office
Raccourcis rapides|اختصارات سريعة|Quick shortcuts
Utilisateurs|المستخدمون|Users
Indicateurs|المؤشرات|Indicators
Comptes totaux|مجموع الحسابات|Total accounts
Admins|المديرون|Admins
Accès Back Office|دخول لوحة الإدارة|Back Office access
Normaux|العاديون|Regular
Comptes patients|حسابات المرضى|Patient accounts
Ce mois-ci|هذا الشهر|This month
Nouveaux inscrits|المسجلون الجدد|New sign-ups
Statistiques détaillées|إحصائيات مفصلة|Detailed statistics
Inscriptions par mois|التسجيلات حسب الشهر|Sign-ups per month
Historique des comptes|سجل الحسابات|Account history
Répartition par tranche d'âge|التوزيع حسب الفئة العمرية|Breakdown by age group
{n} utilisateurs|{n} مستخدمين|{n} users
Annuaire|الدليل|Directory
Liste des utilisateurs|قائمة المستخدمين|User list
Seuls les administrateurs peuvent ajouter, modifier ou supprimer des comptes et changer leur rôle.|المديرون فقط يمكنهم إضافة الحسابات أو تعديلها أو حذفها وتغيير أدوارها.|Only administrators can add, edit or delete accounts and change roles.
Ajouter un utilisateur|إضافة مستخدم|Add user
Type|النوع|Type
Inscrit le|تاريخ التسجيل|Registered on
Actions|الإجراءات|Actions
admin|مدير|admin
normal|عادي|normal
Modifier|تعديل|Edit
Gestion des comptes utilisateurs|إدارة حسابات المستخدمين|User account management
Gestion des utilisateurs|إدارة المستخدمين|User management
Le type « admin » donne accès au Back Office. Un utilisateur « normal » n'a accès qu'au Front Office.|نوع «مدير» يتيح دخول لوحة الإدارة. المستخدم «العادي» لا يدخل إلا إلى الموقع.|The "admin" type gives Back Office access. A "normal" user only reaches the Front Office.
Retour à la liste|العودة إلى القائمة|Back to list
Type d'utilisateur|نوع المستخدم|User type
Enregistrer|حفظ|Save
Retour au tableau de bord|العودة إلى لوحة القيادة|Back to dashboard
Tableau de bord — MedLink Back Office|لوحة القيادة — إدارة MedLink|Dashboard — MedLink Back Office
Gestion des produits — MedLink Back Office|إدارة المنتجات — إدارة MedLink|Products — MedLink Back Office
Gestion des commandes — MedLink Back Office|إدارة الطلبات — إدارة MedLink|Orders — MedLink Back Office
Modération des avis — MedLink Back Office|مراقبة الآراء — إدارة MedLink|Review moderation — MedLink Back Office
Gestion des factures — MedLink Back Office|إدارة الفواتير — إدارة MedLink|Invoices — MedLink Back Office
Navigation Back Office|التنقل في لوحة الإدارة|Back Office navigation
MedLink Back Office — tableau de bord|إدارة MedLink — لوحة القيادة|MedLink Back Office — dashboard
Menu administration|قائمة الإدارة|Administration menu
Tableau de bord|لوحة القيادة|Dashboard
Produits|المنتجات|Products
Commandes|الطلبات|Orders
Avis|الآراء|Reviews
Factures|الفواتير|Invoices
Rechercher un produit|البحث عن منتج|Search a product
Rechercher un produit…|ابحث عن منتج…|Search a product…
Back Office principal|لوحة الإدارة الرئيسية|Main Back Office
Back Office · Pilotage|الإدارة · القيادة|Back Office · Overview
Back Office · Catalogue|الإدارة · الكتالوج|Back Office · Catalogue
Back Office · Ventes|الإدارة · المبيعات|Back Office · Sales
Back Office · Modération|الإدارة · المراقبة|Back Office · Moderation
Back Office · Facturation|الإدارة · الفوترة|Back Office · Billing
Statistiques et indicateurs de la Marketplace MedLink ·|إحصائيات ومؤشرات متجر MedLink ·|MedLink Marketplace statistics and indicators ·
Du {n}/{n}/{n} au {n}/{n}/{n}|من {n}/{n}/{n} إلى {n}/{n}/{n}|From {n}/{n}/{n} to {n}/{n}/{n}
Nouveau produit|منتج جديد|New product
Période d'analyse|فترة التحليل|Analysis period
Période :|الفترة:|Period:
{n} jours|{n} يوماً|{n} days
{n} mois|{n} شهراً|{n} months
Tout|الكل|All
Indicateurs clés de performance|مؤشرات الأداء|Key performance indicators
Chiffre d'affaires|رقم المعاملات|Revenue
Comparaison avec la période précédente|مقارنة بالفترة السابقة|Compared with the previous period
Hors commandes annulées|دون الطلبات الملغاة|Excluding cancelled orders
Commandes validées|الطلبات المؤكدة|Confirmed orders
Panier moyen|متوسط السلة|Average basket
TTC par commande valide|بكل الأداءات لكل طلب|Incl. tax per valid order
Taux d'annulation|نسبة الإلغاء|Cancellation rate
{n} sur {n} commande(s)|{n} من {n} طلب|{n} of {n} order(s)
Clients distincts|الحرفاء|Distinct customers
Acheteurs actifs sur la période|المشترون خلال الفترة|Active buyers in the period
Produits au catalogue|منتجات الكتالوج|Products in catalogue
{n} en rupture · {n} stock faible|{n} نافد · {n} مخزون ضعيف|{n} out of stock · {n} low stock
Note moyenne avis|متوسط التقييم|Average rating
{n} avis sur la période|{n} رأي خلال الفترة|{n} reviews in the period
Factures émises|الفواتير الصادرة|Invoices issued
Sur la période sélectionnée|خلال الفترة المختارة|In the selected period
Graphiques statistiques|رسوم بيانية|Charts
Chiffre d'affaires et commandes dans le temps|رقم المعاملات والطلبات عبر الزمن|Revenue and orders over time
Évolution hors commandes annulées|التطور دون الطلبات الملغاة|Trend excluding cancelled orders
Commandes par statut|الطلبات حسب الحالة|Orders by status
Répartition des {n} statuts dont annulées|توزيع الحالات {n} بما فيها الملغاة|Split across {n} statuses, including cancelled
Ventes par catégorie|المبيعات حسب الفئة|Sales by category
Chiffre d'affaires des lignes vendues (TND)|مبيعات المنتجات (دينار)|Revenue from items sold (TND)
Aucune donnée pour cette période|لا توجد بيانات لهذه الفترة|No data for this period
Top {n} produits vendus|أفضل {n} منتجات مبيعاً|Top {n} products sold
Quantités commandées hors annulations|الكميات المطلوبة دون الملغاة|Quantities ordered, excluding cancellations
Distribution des notes avis|توزيع التقييمات|Rating distribution
Nombre d'avis de {n} à {n} étoiles|عدد الآراء من {n} إلى {n} نجوم|Number of reviews from {n} to {n} stars
État du stock|حالة المخزون|Stock status
Seuil stock faible : {n} unités|حد المخزون الضعيف: {n} وحدات|Low stock threshold: {n} units
Dernières commandes|آخر الطلبات|Latest orders
Tout voir|عرض الكل|See all
Client|الحريف|Customer
Total|المجموع|Total
Détails|التفاصيل|Details
Ouvrir|فتح|Open
Derniers avis|آخر الآراء|Latest reviews
Modérer|مراقبة|Moderate
Aucun avis|لا توجد آراء|No review
Aucun avis publié sur cette période.|لم يُنشر أي رأي خلال هذه الفترة.|No review published in this period.
Alertes stock|تنبيهات المخزون|Stock alerts
Gérer|إدارة|Manage
Stock sain|المخزون سليم|Stock is healthy
Aucun produit sous le seuil d'alerte ({n} unités).|لا يوجد منتج تحت حد التنبيه ({n} وحدات).|No product below the alert level ({n} units).
Codes promo|رموز التخفيض|Promo codes
Code|الرمز|Code
Remise|التخفيض|Discount
Actif|مفعّل|Active
Inactif|غير مفعّل|Inactive
© {n} MedLink Marketplace — Administration|© {n} متجر MedLink — الإدارة|© {n} MedLink Marketplace — Administration
Gestion des produits|إدارة المنتجات|Product management
Créer, modifier et retirer les produits du catalogue.|إضافة المنتجات وتعديلها وسحبها.|Create, edit and remove catalogue products.
Produits affichés|المنتجات المعروضة|Products shown
Unités en stock|الوحدات في المخزون|Units in stock
Valeur du stock|قيمة المخزون|Stock value
Aucun produit|لا يوجد منتج|No product
Commencez par publier un premier produit.|ابدأ بنشر أول منتج.|Start by publishing a first product.
Gestion des commandes|إدارة الطلبات|Order management
Suivre et faire évoluer le statut des commandes.|متابعة الطلبات وتغيير حالتها.|Track orders and update their status.
Tous les statuts|كل الحالات|All statuses
Toutes les commandes|كل الطلبات|All orders
Date|التاريخ|Date
Total TTC|المجموع بكل الأداءات|Total incl. tax
Modération des avis|مراقبة الآراء|Review moderation
{n} avis · moyenne|{n} رأي · المعدل|{n} reviews · average
Les avis publiés par les clients apparaîtront ici.|ستظهر آراء الحرفاء هنا.|Customer reviews will appear here.
Gestion des factures|إدارة الفواتير|Invoice management
{n} facture(s) · total facturé|{n} فاتورة · المجموع|{n} invoice(s) · total billed
Toutes les factures|كل الفواتير|All invoices
Facture|فاتورة|Invoice
Commande|الطلب|Order
Émise le|تاريخ الإصدار|Issued on
Resynchroniser|إعادة المزامنة|Resync
Aucune notification|لا توجد إشعارات|No notification
Bonjour, {x}|مرحباً، {x}|Hello, {x}
Chargement des points|تحميل النقاط|Loading the dots
À l'écoute de votre santé|نصغي إلى صحتك|Listening to your health
Déplacez la lumière|حرّك الضوء|Move the light
3D indisponible|العرض ثلاثي الأبعاد غير متاح|3D unavailable
`;

  // Textes propres à une page (profils des médecins), au même format « français|arabe|anglais ».
  if (window.__medlinkExtra) T += window.__medlinkExtra;

  var NUM = /\d+/g;
  function norm(s) { return s.replace(/[’‘]/g, "'").replace(/\s+/g, ' ').trim(); }
  var dict = {};
  T.split('\n').forEach(function (line) {
    var p = line.split('|');
    if (p.length === 3) dict[norm(p[0])] = { ar: p[1], en: p[2] };
  });

  function translate(text, lang) {
    var key = norm(text);
    if (!key || lang === 'fr') return null;
    var values = [], entry = dict[key];
    if (!entry) { values = key.match(NUM) || []; entry = dict[key.replace(NUM, '{n}')]; }
    var name = null;
    if (!entry && key.indexOf('Bonjour, ') === 0) { name = key.slice(9); entry = dict['Bonjour, {x}']; }
    if (!entry) return null;
    var i = 0;
    var out = entry[lang].replace(/\{n\}/g, function () { return values[i++]; }).replace('{x}', function () { return name; });
    return text.match(/^\s*/)[0] + out + text.match(/\s*$/)[0];
  }

  var LANGS = { fr: 1, ar: 1, en: 1 };
  var SCRIPT = document.currentScript ? document.currentScript.src : '';
  var lang = 'fr';
  try { var saved = localStorage.getItem('medlink.lang'); if (LANGS[saved]) lang = saved; } catch (e) {}

  var originals = new WeakMap();   // nœud ou élément -> { clé: {fr, shown} }
  function apply(holder, key, current, write) {
    var store = originals.get(holder);
    if (!store) originals.set(holder, store = {});
    var item = store[key];
    if (!item || current !== item.shown) item = store[key] = { fr: current, shown: current };  // texte changé par la page
    var next = translate(item.fr, lang);
    if (next === null) next = item.fr;
    if (next !== current) { item.shown = next; write(next); }
  }

  var ATTRS = ['placeholder', 'title', 'aria-label', 'alt'];
  function textNode(n) {
    var p = n.parentNode;
    if (p && /^(SCRIPT|STYLE|TEXTAREA)$/.test(p.nodeName)) return;
    apply(n, 't', n.nodeValue, function (v) { n.nodeValue = v; });
  }
  function element(el) {
    ATTRS.forEach(function (a) {
      var v = el.getAttribute(a);
      if (v) apply(el, a, v, function (x) { el.setAttribute(a, x); });
    });
  }
  function walk(root) {
    if (root.nodeType === 3) return textNode(root);
    if (root.nodeType !== 1) return;
    element(root);
    var w = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT), n;
    while ((n = w.nextNode())) { if (n.nodeType === 3) textNode(n); else element(n); }
  }

  function markButtons() {
    document.querySelectorAll('button').forEach(function (b) {
      var code = b.textContent.trim().toLowerCase();
      if (!LANGS[code]) return;
      var on = code === lang;
      b.classList.toggle('is-active', on);
      b.classList.toggle('active', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  }
  function render() {
    document.documentElement.lang = lang;
    document.documentElement.dir = lang === 'ar' ? 'rtl' : 'ltr';
    walk(document.body);
    apply(document.documentElement, 'title', document.title, function (v) { document.title = v; });
    markButtons();
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('button') : null;
    var code = b ? b.textContent.trim().toLowerCase() : '';
    if (!LANGS[code]) return;
    lang = code;
    try { ['medlink.lang', 'ml_lang', 'medlink_lang'].forEach(function (k) { localStorage.setItem(k, lang); }); } catch (err) {}
    // Dons et Assistance lisent la langue dans la session PHP.
    if (SCRIPT) fetch(SCRIPT.replace(/assets\/i18n\.js.*$/, 'FrontOffice/index.php?lang=' + lang), { credentials: 'same-origin' }).catch(function () {});
    setTimeout(render, 0);   // après les gestionnaires déjà présents sur le bouton
  }, true);

  function start() {
    render();
    new MutationObserver(function (list) {
      list.forEach(function (m) {
        if (m.type === 'characterData') textNode(m.target);
        else if (m.type === 'attributes') element(m.target);
        else m.addedNodes.forEach(walk);
      });
    }).observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
