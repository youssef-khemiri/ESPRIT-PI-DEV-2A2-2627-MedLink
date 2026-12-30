<?php
/**
 * Profils de démonstration des autres médecins (praticiens fictifs) : le contenu dépend de la spécialité.
 * Chaque texte est écrit « français|arabe|anglais ». Clé = identifiant dans la table medecins.
 * Services : [icône, titre, texte].
 */
$liste = [
    1 => ["Généraliste|طبيب عام|General practitioner", "Votre premier interlocuteur santé.|مخاطبكم الصحي الأول.|Your first point of contact for health.", [
        ['fa-stethoscope', "Consultation générale|استشارة عامة|General consultation", "Fièvre, douleurs, fatigue et problèmes courants.|الحمى والآلام والتعب والمشاكل الشائعة.|Fever, pain, tiredness and common problems."],
        ['fa-syringe', "Vaccination|التلقيح|Vaccination", "Mise à jour du carnet de vaccination.|تحديث دفتر التلقيح.|Keeping your vaccinations up to date."],
        ['fa-heart-pulse', "Prévention|الوقاية|Prevention", "Tension, glycémie et bilan annuel.|ضغط الدم والسكر والفحص السنوي.|Blood pressure, blood sugar and yearly check."],
        ['fa-share-nodes', "Orientation|التوجيه|Referral", "Vers le bon spécialiste quand il le faut.|إلى الاختصاصي المناسب عند الحاجة.|To the right specialist when needed."],
    ]],
    2 => ["Médecin de famille|طبيب العائلة|Family doctor", "Suivre toute la famille, à tous les âges.|متابعة كل العائلة في جميع الأعمار.|Caring for the whole family, at every age.", [
        ['fa-people-roof', "Suivi familial|متابعة العائلة|Family follow-up", "Un même dossier pour les parents et les enfants.|ملف واحد للآباء والأبناء.|One record for parents and children."],
        ['fa-notes-medical', "Maladies chroniques|الأمراض المزمنة|Chronic conditions", "Diabète, tension et traitements au long cours.|السكري وضغط الدم والعلاجات طويلة المدى.|Diabetes, blood pressure and long-term treatments."],
        ['fa-house-medical', "Visites à domicile|زيارات منزلية|Home visits", "Pour les personnes âgées ou à mobilité réduite.|للمسنين ومحدودي الحركة.|For older people or those with reduced mobility."],
        ['fa-comments', "Conseil santé|إرشاد صحي|Health advice", "Alimentation, sommeil et activité physique.|التغذية والنوم والنشاط البدني.|Diet, sleep and physical activity."],
    ]],
    3 => ["Cardiologue|طبيب قلب|Cardiologist", "Prendre soin de votre cœur.|العناية بقلبكم.|Looking after your heart.", [
        ['fa-heart-pulse', "Électrocardiogramme|تخطيط القلب|ECG", "Enregistrement de l'activité du cœur.|تسجيل نشاط القلب.|Recording of the heart's activity."],
        ['fa-wave-square', "Échographie cardiaque|صدى القلب|Echocardiogram", "Étude des valves et du muscle cardiaque.|فحص الصمامات وعضلة القلب.|Study of the valves and heart muscle."],
        ['fa-gauge-high', "Hypertension|ارتفاع ضغط الدم|Hypertension", "Mesure, suivi et ajustement du traitement.|القياس والمتابعة وتعديل العلاج.|Measurement, follow-up and treatment adjustment."],
        ['fa-person-running', "Test d'effort|اختبار المجهود|Stress test", "Avant de reprendre le sport.|قبل العودة إلى الرياضة.|Before returning to sport."],
    ]],
    4 => ["Dermatologue|طبيب جلدية|Dermatologist", "La santé de votre peau, de vos cheveux et de vos ongles.|صحة الجلد والشعر والأظافر.|Healthy skin, hair and nails.", [
        ['fa-hand-dots', "Acné et eczéma|حب الشباب والإكزيما|Acne and eczema", "Traitements adaptés à votre peau.|علاجات مناسبة لبشرتكم.|Treatments suited to your skin."],
        ['fa-magnifying-glass', "Grains de beauté|الشامات|Moles", "Contrôle et dépistage.|المراقبة والكشف المبكر.|Checking and screening."],
        ['fa-scissors', "Chute de cheveux|تساقط الشعر|Hair loss", "Recherche de la cause et prise en charge.|البحث عن السبب والعلاج.|Finding the cause and treating it."],
        ['fa-sun', "Protection solaire|الوقاية من الشمس|Sun protection", "Conseils contre les taches et les brûlures.|نصائح ضد البقع والحروق.|Advice against spots and burns."],
    ]],
    5 => ["Neurologue|طبيب أعصاب|Neurologist", "Comprendre les signaux du système nerveux.|فهم إشارات الجهاز العصبي.|Understanding the signals of the nervous system.", [
        ['fa-head-side-virus', "Maux de tête|الصداع|Headaches", "Migraines et céphalées fréquentes.|الشقيقة والصداع المتكرر.|Migraines and frequent headaches."],
        ['fa-brain', "Mémoire|الذاكرة|Memory", "Évaluation des troubles de la mémoire.|تقييم اضطرابات الذاكرة.|Assessment of memory problems."],
        ['fa-bolt', "Épilepsie|الصرع|Epilepsy", "Suivi et traitement.|المتابعة والعلاج.|Follow-up and treatment."],
        ['fa-hand', "Fourmillements|التنميل|Tingling", "Exploration des nerfs des bras et des jambes.|فحص أعصاب الذراعين والساقين.|Testing the nerves of the arms and legs."],
    ]],
    6 => ["Pneumologue|طبيب رئة|Pulmonologist", "Retrouver un souffle plus libre.|استعادة تنفس مريح.|Breathing more freely.", [
        ['fa-lungs', "Asthme|الربو|Asthma", "Contrôle des crises et traitement de fond.|التحكم في النوبات والعلاج الأساسي.|Controlling attacks and long-term treatment."],
        ['fa-wind', "Mesure du souffle|قياس التنفس|Breathing test", "Spirométrie simple et rapide.|قياس تنفس بسيط وسريع.|Quick, simple spirometry."],
        ['fa-ban-smoking', "Arrêt du tabac|الإقلاع عن التدخين|Quitting smoking", "Un accompagnement pas à pas.|مرافقة خطوة بخطوة.|Step-by-step support."],
        ['fa-bed', "Apnée du sommeil|انقطاع التنفس أثناء النوم|Sleep apnoea", "Dépistage et suivi.|الكشف والمتابعة.|Screening and follow-up."],
    ]],
    7 => ["Endocrinologue|طبيب غدد|Endocrinologist", "Équilibrer vos hormones et votre métabolisme.|توازن الهرمونات والأيض.|Balancing your hormones and metabolism.", [
        ['fa-droplet', "Diabète|السكري|Diabetes", "Suivi de la glycémie et éducation au traitement.|متابعة السكر والتثقيف العلاجي.|Blood sugar monitoring and treatment education."],
        ['fa-vial', "Thyroïde|الغدة الدرقية|Thyroid", "Bilans et ajustement du traitement.|التحاليل وتعديل العلاج.|Tests and treatment adjustment."],
        ['fa-weight-scale', "Poids|الوزن|Weight", "Prise en charge du surpoids.|علاج زيادة الوزن.|Managing excess weight."],
        ['fa-seedling', "Croissance|النمو|Growth", "Suivi des troubles hormonaux.|متابعة الاضطرابات الهرمونية.|Follow-up of hormone disorders."],
    ]],
    9 => ["Orthopédiste|طبيب عظام|Orthopaedist", "Os et articulations : retrouver le mouvement.|العظام والمفاصل: استعادة الحركة.|Bones and joints: getting moving again.", [
        ['fa-bone', "Fractures|الكسور|Fractures", "Contrôle et suivi de la consolidation.|مراقبة التئام العظام.|Checking and following bone healing."],
        ['fa-person-walking', "Genou et hanche|الركبة والورك|Knee and hip", "Douleurs à la marche et arthrose.|آلام المشي وخشونة المفاصل.|Walking pain and osteoarthritis."],
        ['fa-person-running', "Blessures du sport|إصابات الرياضة|Sports injuries", "Entorses et douleurs musculaires.|الالتواءات وآلام العضلات.|Sprains and muscle pain."],
        ['fa-child', "Dos de l'enfant|ظهر الطفل|Children's backs", "Surveillance de la colonne vertébrale.|مراقبة العمود الفقري.|Monitoring the spine."],
    ]],
    11 => ["Gynécologue|طبيب أمراض النساء|Gynaecologist", "La santé de la femme à chaque étape.|صحة المرأة في كل مرحلة.|Women's health at every stage.", [
        ['fa-venus', "Consultation annuelle|استشارة سنوية|Yearly visit", "Examen et dépistage réguliers.|فحص وكشف منتظم.|Regular examination and screening."],
        ['fa-calendar-days', "Troubles du cycle|اضطرابات الدورة|Cycle disorders", "Douleurs et règles irrégulières.|الآلام وعدم انتظام الدورة.|Pain and irregular periods."],
        ['fa-wave-square', "Échographie|التصوير بالصدى|Ultrasound", "Exploration pelvienne.|فحص الحوض بالصدى.|Pelvic scan."],
        ['fa-heart', "Contraception|منع الحمل|Contraception", "Choisir la méthode qui vous convient.|اختيار الوسيلة المناسبة.|Choosing the method that suits you."],
    ]],
    13 => ["Psychiatre|طبيب نفسي|Psychiatrist", "Une écoute sans jugement.|إصغاء دون أحكام.|Listening without judgement.", [
        ['fa-comments', "Entretien|المقابلة|Consultation", "Faire le point sur ce que vous vivez.|الحديث عما تعيشونه.|Talking through what you are going through."],
        ['fa-cloud-rain', "Dépression et anxiété|الاكتئاب والقلق|Depression and anxiety", "Accompagnement et traitement adaptés.|مرافقة وعلاج مناسبان.|Suitable support and treatment."],
        ['fa-moon', "Troubles du sommeil|اضطرابات النوم|Sleep problems", "Insomnie et réveils nocturnes.|الأرق والاستيقاظ ليلاً.|Insomnia and night waking."],
        ['fa-truck-medical', "Situation urgente|حالة استعجالية|Urgent situation", "En cas de danger immédiat, appelez le SAMU au 190.|في حالة خطر فوري، اتصلوا بالإسعاف 190.|If you are in immediate danger, call SAMU on 190."],
    ]],
    14 => ["Pédiatre|طبيب أطفال|Paediatrician", "Accompagner la santé de votre enfant.|مرافقة صحة طفلكم.|Supporting your child's health.", [
        ['fa-baby', "Suivi du nourrisson|متابعة الرضيع|Infant follow-up", "Poids, taille et alimentation.|الوزن والطول والتغذية.|Weight, height and feeding."],
        ['fa-syringe', "Vaccination|التلقيح|Vaccination", "Calendrier vaccinal de l'enfant.|رزنامة تلقيح الطفل.|The child's vaccination schedule."],
        ['fa-temperature-half', "Fièvre et infections|الحمى والالتهابات|Fever and infections", "Conseils et traitement.|الإرشاد والعلاج.|Advice and treatment."],
        ['fa-shapes', "Développement|النمو والتطور|Development", "Langage, motricité et sommeil.|اللغة والحركة والنوم.|Speech, movement and sleep."],
    ]],
    15 => ["Pédopsychiatre|طبيب نفسي للأطفال|Child psychiatrist", "Aider les enfants et les adolescents à aller mieux.|مساعدة الأطفال والمراهقين على التحسن.|Helping children and teenagers feel better.", [
        ['fa-child-reaching', "Attention et agitation|التركيز وفرط الحركة|Attention and restlessness", "Évaluation et accompagnement.|التقييم والمرافقة.|Assessment and support."],
        ['fa-school', "Difficultés à l'école|صعوبات مدرسية|School difficulties", "Comprendre et agir avec les parents.|الفهم والعمل مع الأولياء.|Understanding and acting with parents."],
        ['fa-face-frown', "Anxiété|القلق|Anxiety", "Peurs, tristesse et repli.|المخاوف والحزن والانعزال.|Fears, sadness and withdrawal."],
        ['fa-people-roof', "Entretiens en famille|مقابلات عائلية|Family sessions", "Impliquer les proches dans le suivi.|إشراك العائلة في المتابعة.|Involving relatives in the follow-up."],
    ]],
    16 => ["Dentiste|طبيب أسنان|Dentist", "Des dents et des gencives en bonne santé.|أسنان ولثة سليمة.|Healthy teeth and gums.", [
        ['fa-tooth', "Soins des caries|علاج التسوس|Cavity treatment", "Traiter tôt pour préserver la dent.|العلاج المبكر للحفاظ على السن.|Treating early to save the tooth."],
        ['fa-broom', "Détartrage|إزالة الجير|Scaling", "Nettoyage et conseils de brossage.|تنظيف ونصائح للتفريش.|Cleaning and brushing advice."],
        ['fa-teeth', "Prothèses|التعويضات السنية|Dentures and crowns", "Couronnes et appareils amovibles.|التيجان والأطقم المتحركة.|Crowns and removable dentures."],
        ['fa-bolt', "Douleur dentaire|ألم الأسنان|Toothache", "Prise en charge rapide.|تكفل سريع.|Prompt care."],
    ]],
    18 => ["Parodontiste|طبيب لثة|Periodontist", "Protéger les gencives qui portent vos dents.|حماية اللثة التي تسند أسنانكم.|Protecting the gums that support your teeth.", [
        ['fa-tooth', "Bilan des gencives|فحص اللثة|Gum assessment", "Mesure et radiographies.|القياس والأشعة.|Measurements and X-rays."],
        ['fa-droplet', "Saignements|نزيف اللثة|Bleeding gums", "Traitement des gingivites.|علاج التهاب اللثة.|Treating gingivitis."],
        ['fa-broom', "Nettoyage profond|تنظيف عميق|Deep cleaning", "Sous la gencive, en douceur.|تحت اللثة بلطف.|Gently, below the gum line."],
        ['fa-screwdriver-wrench', "Implants|زرع الأسنان|Implants", "Préparation et suivi.|التحضير والمتابعة.|Preparation and follow-up."],
    ]],
    19 => ["Radiologue|طبيب أشعة|Radiologist", "Des images claires pour un diagnostic précis.|صور واضحة لتشخيص دقيق.|Clear images for an accurate diagnosis.", [
        ['fa-x-ray', "Radiographie|التصوير بالأشعة|X-ray", "Os, thorax et dents.|العظام والصدر والأسنان.|Bones, chest and teeth."],
        ['fa-wave-square', "Échographie|التصوير بالصدى|Ultrasound", "Abdomen, thyroïde et grossesse.|البطن والغدة الدرقية والحمل.|Abdomen, thyroid and pregnancy."],
        ['fa-ribbon', "Mammographie|تصوير الثدي|Mammography", "Dépistage du cancer du sein.|الكشف المبكر عن سرطان الثدي.|Breast cancer screening."],
        ['fa-file-medical', "Compte rendu|التقرير|Report", "Résultats expliqués et transmis à votre médecin.|نتائج مشروحة ومرسلة إلى طبيبكم.|Results explained and sent to your doctor."],
    ]],
];

$prenoms = ["Amira B.", "Mohamed A.", "Rania K.", "Walid S.", "Nour M.", "Khaled Z.", "Sarra L.", "Anis C."];
$profils = [];
foreach ($liste as $id => [$spec, $intro, $services]) {
    $profils[$id] = [
        'spec' => $spec,
        'intro' => $intro,
        'quote' => "Je prends le temps de vous écouter, d'expliquer chaque étape et de décider avec vous de la suite.|أحرص على الإصغاء إليكم وشرح كل خطوة واتخاذ القرار معكم.|I take the time to listen, explain each step and decide with you what comes next.",
        'lead' => $intro,
        'text' => [
            "La première consultation permet de faire le point sur vos antécédents et sur ce qui vous amène.|تسمح الاستشارة الأولى بمراجعة السوابق الصحية وسبب الزيارة.|The first visit reviews your medical history and why you came.",
            "Les résultats sont expliqués simplement et un suivi est proposé selon votre situation.|تُشرح النتائج ببساطة وتُقترح متابعة حسب وضعكم.|Results are explained simply and a follow-up is offered to suit your situation.",
        ],
        'services' => $services,
        'experience' => [
            "Résidanat dans la spécialité en centre hospitalier universitaire (profil de démonstration).|إقامة في الاختصاص بمستشفى جامعي (ملف تجريبي).|Specialist residency at a university hospital (demo profile).",
            "Consultations hospitalières dans la spécialité.|استشارات استشفائية في الاختصاص.|Hospital clinics in the specialty.",
            "Exercice en cabinet de ville.|ممارسة بعيادة خاصة.|Private practice.",
        ],
        'checkups' => array_column($services, 1),
        'awards' => [
            "Doctorat en médecine ou en médecine dentaire|دكتوراه في الطب أو طب الأسنان|Doctorate in medicine or dentistry",
            "Diplôme de la spécialité|شهادة الاختصاص|Specialty diploma",
            "Formation médicale continue|تكوين طبي مستمر|Continuing medical education",
        ],
        'stats' => [6 + $id % 9, 500 + 100 * ($id % 11), 3 + $id % 4, 3],
        'reviews' => [
            ["Très à l'écoute|إصغاء كبير|A great listener", "Le temps de la consultation n'est jamais compté.|لا أشعر أبداً بأن وقت الاستشارة محدود.|The consultation never feels rushed.", $prenoms[$id % 8]],
            ["Des explications simples|شرح مبسط|Simple explanations", "J'ai compris mon traitement dès la première visite.|فهمت علاجي من الزيارة الأولى.|I understood my treatment from the first visit.", $prenoms[($id + 1) % 8]],
            ["Accueil agréable|استقبال لطيف|A warm welcome", "Cabinet calme et rendez-vous à l'heure.|عيادة هادئة ومواعيد دقيقة.|A calm practice and appointments on time.", $prenoms[($id + 2) % 8]],
            ["Je recommande|أنصح به|I recommend", "Un suivi sérieux, sans stress.|متابعة جدية دون توتر.|Careful follow-up without stress.", $prenoms[($id + 3) % 8]],
        ],
    ];
}
return $profils;
