<?php
/**
 * Profils de démonstration des quatre médecins de « Notre équipe » (praticiens fictifs).
 * Chaque texte est écrit « français|arabe|anglais » : la page affiche le français et i18n.js traduit.
 * Clé = identifiant dans la table medecins.
 */
$principaux = [
    12 => [
        'spec' => "Obstétricien|طبيب توليد|Obstetrician",
        'intro' => "Accompagner la grossesse et la naissance avec sérénité.|مرافقة الحمل والولادة بطمأنينة.|Guiding pregnancy and birth with peace of mind.",
        'quote' => "Chaque grossesse est unique. Je prends le temps d'écouter, d'expliquer chaque examen et de préparer avec vous une naissance en toute confiance.|كل حمل فريد من نوعه. أحرص على الإصغاء وشرح كل فحص والتحضير معكم لولادة في ثقة تامة.|Every pregnancy is unique. I take the time to listen, to explain each test and to prepare with you a birth you can feel confident about.",
        'lead' => "Un suivi complet, du projet de grossesse jusqu'après l'accouchement.|متابعة كاملة، من التخطيط للحمل إلى ما بعد الولادة.|Complete follow-up, from planning a pregnancy to after the birth.",
        'text' => [
            "La première consultation permet de faire le point sur vos antécédents et d'établir un calendrier de suivi adapté à votre situation.|تسمح الاستشارة الأولى بمراجعة السوابق الصحية ووضع جدول متابعة يناسب وضعكم.|The first visit reviews your medical history and sets a follow-up schedule suited to your situation.",
            "Les échographies et les bilans sont expliqués simplement, et les grossesses à risque sont orientées à temps vers une prise en charge hospitalière.|تُشرح الفحوصات بالصدى والتحاليل ببساطة، ويُوجَّه الحمل المحفوف بالمخاطر في الوقت المناسب إلى المستشفى.|Scans and tests are explained simply, and high-risk pregnancies are referred to hospital care in good time.",
        ],
        'services' => [
            ['fa-baby', "Suivi de grossesse|متابعة الحمل|Pregnancy follow-up", "Consultations mensuelles, échographies et bilans du premier au dernier trimestre.|استشارات شهرية وفحوصات بالصدى وتحاليل من الثلث الأول إلى الأخير.|Monthly visits, scans and tests from the first to the last trimester."],
            ['fa-person-pregnant', "Préparation à la naissance|التحضير للولادة|Birth preparation", "Respiration, positions et projet de naissance discutés ensemble.|نناقش معاً التنفس والوضعيات وخطة الولادة.|Breathing, positions and your birth plan, discussed together."],
            ['fa-heart-circle-plus', "Suivi après l'accouchement|المتابعة بعد الولادة|Postnatal care", "Récupération, allaitement et bien-être de la maman.|التعافي والرضاعة وراحة الأم.|Recovery, breastfeeding and the mother's well-being."],
            ['fa-truck-medical', "Orientation en urgence|التوجيه الاستعجالي|Emergency referral", "Conduite à tenir et orientation rapide vers la maternité. En cas d'urgence : SAMU 190.|إرشادات وتوجيه سريع إلى قسم التوليد. في الحالات الاستعجالية: الإسعاف 190.|Advice and fast referral to the maternity unit. In an emergency: SAMU 190."],
        ],
        'experience' => [
            "Interne puis résident en gynécologie-obstétrique, CHU de Tunis (profil de démonstration).|طبيب داخلي ثم مقيم في أمراض النساء والتوليد بالمستشفى الجامعي بتونس (ملف تجريبي).|Intern then resident in obstetrics and gynaecology, Tunis University Hospital (demo profile).",
            "Praticien en maternité, suivi des grossesses à risque.|طبيب بقسم التوليد، متابعة حالات الحمل المحفوفة بالمخاطر.|Maternity ward practitioner, high-risk pregnancy follow-up.",
            "Cabinet à Tunis : consultations et échographies.|عيادة بتونس العاصمة: استشارات وفحوصات بالصدى.|Practice in Tunis: consultations and ultrasound.",
        ],
        'checkups' => [
            "Bilan avant une grossesse|فحص ما قبل الحمل|Pre-pregnancy check-up",
            "Échographies des trois trimestres|فحوصات الصدى للأثلاث الثلاثة|Scans for all three trimesters",
            "Dépistage du diabète de grossesse et de l'hypertension|الكشف عن سكري الحمل وارتفاع ضغط الدم|Screening for gestational diabetes and high blood pressure",
            "Consultation après l'accouchement|استشارة ما بعد الولادة|Postnatal consultation",
        ],
        'awards' => [
            "Diplôme de spécialité en gynécologie-obstétrique|شهادة اختصاص في أمراض النساء والتوليد|Specialist diploma in obstetrics and gynaecology",
            "Certificat d'échographie obstétricale|شهادة في التصوير بالصدى للحمل|Certificate in obstetric ultrasound",
            "Formation aux urgences obstétricales|تكوين في استعجالي التوليد|Training in obstetric emergencies",
        ],
        'stats' => [12, 900, 6, 3],
        'reviews' => [
            ["Un suivi rassurant|متابعة مطمئنة|Reassuring follow-up", "Toutes mes questions ont eu une réponse claire, à chaque visite.|وجدت إجابة واضحة عن كل أسئلتي في كل زيارة.|Every question got a clear answer at every visit.", "Amira B."],
            ["Très à l'écoute|إصغاء كبير|A great listener", "Le temps de la consultation n'est jamais compté.|لا أشعر أبداً بأن وقت الاستشارة محدود.|The consultation never feels rushed.", "Rania K."],
            ["Des explications simples|شرح مبسط|Simple explanations", "J'ai enfin compris mes échographies.|فهمت أخيراً فحوصات الصدى.|I finally understood my scans.", "Nour M."],
            ["Accouchement préparé|ولادة محضّرة|A well-prepared birth", "Je suis arrivée à la maternité sereine et informée.|وصلت إلى قسم التوليد مطمئنة وعلى علم.|I arrived at the maternity unit calm and informed.", "Sarra L."],
        ],
    ],
    8 => [
        'spec' => "Ophtalmologue|طبيب عيون|Ophthalmologist",
        'intro' => "Protéger votre vue à tous les âges.|حماية نظركم في كل الأعمار.|Protecting your sight at every age.",
        'quote' => "Bien voir change le quotidien. Mon objectif est de détecter tôt les problèmes et de proposer une correction confortable et adaptée.|الرؤية الجيدة تغيّر الحياة اليومية. هدفي اكتشاف المشاكل مبكراً واقتراح تصحيح مريح ومناسب.|Seeing well changes everyday life. My aim is to catch problems early and offer a comfortable, suitable correction.",
        'lead' => "Examens de la vue, correction et dépistage des maladies des yeux.|فحص النظر وتصحيحه والكشف عن أمراض العيون.|Eye exams, vision correction and screening for eye diseases.",
        'text' => [
            "Chaque consultation commence par vos gênes au quotidien : lecture, écrans, conduite de nuit ou yeux qui piquent.|تبدأ كل استشارة بما يزعجكم يومياً: القراءة أو الشاشات أو القيادة ليلاً أو حكة العينين.|Each visit starts with what bothers you day to day: reading, screens, night driving or itchy eyes.",
            "Les résultats sont expliqués clairement et un contrôle est programmé selon votre âge et vos antécédents.|تُشرح النتائج بوضوح ويُبرمج موعد مراقبة حسب السن والسوابق الصحية.|Results are explained clearly and a check-up is planned according to your age and history.",
        ],
        'services' => [
            ['fa-eye', "Examen de la vue|فحص النظر|Eye exam", "Mesure de l'acuité et prescription de lunettes ou de lentilles.|قياس حدة البصر ووصف النظارات أو العدسات.|Visual acuity test and glasses or contact lens prescription."],
            ['fa-glasses', "Fatigue des écrans|إجهاد الشاشات|Screen fatigue", "Sécheresse, picotements et maux de tête liés aux écrans.|الجفاف والحكة والصداع المرتبط بالشاشات.|Dryness, itching and headaches linked to screens."],
            ['fa-magnifying-glass', "Dépistage|الكشف المبكر|Screening", "Glaucome, cataracte et surveillance de la rétine chez les diabétiques.|الزرق وإعتام العدسة ومراقبة الشبكية لدى مرضى السكري.|Glaucoma, cataract and retina monitoring for people with diabetes."],
            ['fa-child', "Vue de l'enfant|نظر الطفل|Children's vision", "Contrôle précoce du strabisme et des troubles de la vision.|مراقبة مبكرة للحول واضطرابات النظر.|Early checks for squint and vision problems."],
        ],
        'experience' => [
            "Résidanat en ophtalmologie, CHU de Sousse (profil de démonstration).|إقامة في طب العيون بالمستشفى الجامعي بسوسة (ملف تجريبي).|Residency in ophthalmology, Sousse University Hospital (demo profile).",
            "Consultations hospitalières de rétine et de glaucome.|استشارات استشفائية في الشبكية والزرق.|Hospital clinics for retina and glaucoma.",
            "Cabinet à Nabeul : adultes et enfants.|عيادة بنابل: للكبار والأطفال.|Practice in Nabeul: adults and children.",
        ],
        'checkups' => [
            "Contrôle annuel de la vue|مراقبة سنوية للنظر|Yearly eye check",
            "Mesure de la tension de l'œil|قياس ضغط العين|Eye pressure measurement",
            "Fond d'œil|فحص قاع العين|Fundus examination",
            "Adaptation des lentilles de contact|تركيب العدسات اللاصقة|Contact lens fitting",
        ],
        'awards' => [
            "Diplôme de spécialité en ophtalmologie|شهادة اختصاص في طب العيون|Specialist diploma in ophthalmology",
            "Certificat d'exploration de la rétine|شهادة في فحص الشبكية|Certificate in retinal imaging",
            "Formation au dépistage visuel scolaire|تكوين في الكشف المدرسي عن النظر|Training in school vision screening",
        ],
        'stats' => [10, 1500, 5, 3],
        'reviews' => [
            ["Ma vue est nette|نظري أصبح واضحاً|My vision is sharp", "Mes nouvelles lunettes sont parfaites, même pour conduire le soir.|نظاراتي الجديدة ممتازة حتى للقيادة ليلاً.|My new glasses are perfect, even for evening driving.", "Hela T."],
            ["Très professionnelle|احترافية عالية|Very professional", "L'examen est expliqué étape par étape.|يُشرح الفحص خطوة بخطوة.|The exam is explained step by step.", "Mohamed A."],
            ["Fini les yeux rouges|انتهى احمرار العينين|No more red eyes", "Le traitement de la sécheresse m'a beaucoup soulagé.|علاج الجفاف أراحني كثيراً.|The dry-eye treatment brought real relief.", "Walid S."],
            ["Patiente avec les enfants|صبر مع الأطفال|Patient with children", "Mon fils a fait son examen sans aucune peur.|أجرى ابني الفحص دون أي خوف.|My son had the exam without any fear.", "Ines R."],
        ],
    ],
    10 => [
        'spec' => "ORL|أنف وأذن وحنجرة|ENT specialist",
        'intro' => "Mieux entendre, mieux respirer, mieux parler.|سمع أفضل وتنفس أفضل ونطق أفضل.|Hear better, breathe better, speak better.",
        'quote' => "Une gêne à l'oreille, au nez ou à la gorge finit par fatiguer toute la journée. Je cherche la cause avant de proposer le traitement.|إزعاج في الأذن أو الأنف أو الحنجرة يُتعب طوال اليوم. أبحث عن السبب قبل اقتراح العلاج.|A problem with the ear, nose or throat ends up wearing you down all day. I look for the cause before suggesting treatment.",
        'lead' => "Oreilles, nez et gorge, chez l'adulte et l'enfant.|الأذن والأنف والحنجرة للكبار والصغار.|Ears, nose and throat, for adults and children.",
        'text' => [
            "La consultation associe l'écoute des symptômes et un examen doux, expliqué avant chaque geste.|تجمع الاستشارة بين الإصغاء للأعراض وفحص لطيف يُشرح قبل كل خطوة.|The visit combines listening to your symptoms with a gentle examination, explained before each step.",
            "Selon le cas, un bilan auditif ou des examens complémentaires sont programmés.|حسب الحالة، يُبرمج فحص للسمع أو فحوصات تكميلية.|Depending on the case, a hearing test or further examinations are arranged.",
        ],
        'services' => [
            ['fa-ear-listen', "Audition|السمع|Hearing", "Bilan auditif, acouphènes et douleurs de l'oreille.|فحص السمع وطنين الأذن وآلامها.|Hearing test, tinnitus and ear pain."],
            ['fa-head-side-cough', "Nez et sinus|الأنف والجيوب|Nose and sinuses", "Nez bouché, sinusites et allergies.|انسداد الأنف والتهاب الجيوب والحساسية.|Blocked nose, sinusitis and allergies."],
            ['fa-comment-medical', "Gorge et voix|الحنجرة والصوت|Throat and voice", "Angines à répétition et voix enrouée.|التهاب اللوزتين المتكرر وبحة الصوت.|Repeated tonsillitis and hoarseness."],
            ['fa-bed', "Sommeil et ronflement|النوم والشخير|Sleep and snoring", "Évaluation du ronflement et des pauses respiratoires.|تقييم الشخير وانقطاع التنفس أثناء النوم.|Assessment of snoring and breathing pauses."],
        ],
        'experience' => [
            "Résidanat en ORL, CHU de Sfax (profil de démonstration).|إقامة في أمراض الأنف والأذن والحنجرة بالمستشفى الجامعي بصفاقس (ملف تجريبي).|Residency in ENT, Sfax University Hospital (demo profile).",
            "Consultations hospitalières d'audiologie.|استشارات استشفائية في السمع.|Hospital audiology clinics.",
            "Cabinet à Kairouan : adultes et enfants.|عيادة بالقيروان: للكبار والأطفال.|Practice in Kairouan: adults and children.",
        ],
        'checkups' => [
            "Audiogramme|تخطيط السمع|Audiogram",
            "Examen du nez et des sinus|فحص الأنف والجيوب|Nose and sinus examination",
            "Examen de la voix|فحص الصوت|Voice examination",
            "Dépistage auditif de l'enfant|الكشف عن السمع لدى الطفل|Children's hearing screening",
        ],
        'awards' => [
            "Diplôme de spécialité en ORL|شهادة اختصاص في أمراض الأنف والأذن والحنجرة|Specialist diploma in ENT",
            "Certificat d'audiologie|شهادة في علم السمع|Certificate in audiology",
            "Formation aux troubles du sommeil|تكوين في اضطرابات النوم|Training in sleep disorders",
        ],
        'stats' => [8, 1100, 4, 3],
        'reviews' => [
            ["Je respire enfin|أتنفس أخيراً|I can breathe at last", "Après des mois de nez bouché, la différence est nette.|بعد أشهر من انسداد الأنف، الفرق واضح.|After months of a blocked nose, the difference is clear.", "Khaled Z."],
            ["Douce avec les petits|لطف مع الصغار|Gentle with little ones", "Ma fille n'a pas pleuré pendant l'examen.|لم تبكِ ابنتي أثناء الفحص.|My daughter did not cry during the exam.", "Mariem H."],
            ["Acouphènes mieux gérés|طنين أخف|Tinnitus under control", "On a pris le temps de m'expliquer quoi faire.|أخذوا الوقت لشرح ما يجب فعله.|Time was taken to explain what to do.", "Sami G."],
            ["Ma voix est revenue|عاد صوتي|My voice is back", "Des conseils simples et efficaces.|نصائح بسيطة وفعالة.|Simple, effective advice.", "Leila F."],
        ],
    ],
    17 => [
        'spec' => "Orthodontiste|مقوم أسنان|Orthodontist",
        'intro' => "Un sourire aligné, à tout âge.|ابتسامة متناسقة في كل الأعمار.|An aligned smile at any age.",
        'quote' => "Un traitement réussi est un traitement compris. Nous fixons ensemble les étapes, la durée et l'entretien avant de commencer.|العلاج الناجح هو العلاج المفهوم. نحدد معاً المراحل والمدة والعناية قبل البدء.|A successful treatment is one you understand. We agree on the steps, duration and care before starting.",
        'lead' => "Alignement des dents et correction du sourire.|تقويم الأسنان وتصحيح الابتسامة.|Teeth alignment and smile correction.",
        'text' => [
            "Le premier rendez-vous comprend un examen, des photos et des radiographies pour établir un plan de traitement.|يشمل الموعد الأول فحصاً وصوراً وأشعة لوضع خطة العلاج.|The first appointment includes an examination, photos and X-rays to build a treatment plan.",
            "Des contrôles réguliers permettent d'ajuster l'appareil et de suivre les progrès.|تسمح المراقبة المنتظمة بتعديل الجهاز ومتابعة التقدم.|Regular check-ups adjust the brace and track progress.",
        ],
        'services' => [
            ['fa-teeth', "Appareils dentaires|أجهزة التقويم|Braces", "Bagues métalliques ou céramiques, selon vos besoins.|حاصرات معدنية أو خزفية حسب الحاجة.|Metal or ceramic braces, depending on your needs."],
            ['fa-teeth-open', "Gouttières transparentes|قوالب شفافة|Clear aligners", "Une correction discrète et amovible.|تصحيح غير ظاهر وقابل للنزع.|A discreet, removable correction."],
            ['fa-child', "Orthodontie de l'enfant|تقويم أسنان الطفل|Children's orthodontics", "Surveillance de la croissance des mâchoires.|مراقبة نمو الفكين.|Monitoring jaw growth."],
            ['fa-shield-halved', "Contention|تثبيت النتيجة|Retention", "Maintenir le résultat après le traitement.|الحفاظ على النتيجة بعد العلاج.|Keeping the result after treatment."],
        ],
        'experience' => [
            "Spécialisation en orthodontie, faculté dentaire de Monastir (profil de démonstration).|اختصاص في تقويم الأسنان بكلية طب الأسنان بالمنستير (ملف تجريبي).|Specialisation in orthodontics, Monastir Faculty of Dentistry (demo profile).",
            "Consultations hospitalières d'orthopédie dento-faciale.|استشارات استشفائية في تقويم الأسنان والفكين.|Hospital dentofacial orthopaedics clinics.",
            "Cabinet à Sfax : enfants, adolescents et adultes.|عيادة بصفاقس: للأطفال والمراهقين والكبار.|Practice in Sfax: children, teenagers and adults.",
        ],
        'checkups' => [
            "Bilan orthodontique complet|فحص تقويمي كامل|Full orthodontic assessment",
            "Radiographie panoramique|صورة أشعة بانورامية|Panoramic X-ray",
            "Contrôle de l'appareil|مراقبة الجهاز|Brace check",
            "Suivi de la contention|متابعة التثبيت|Retention follow-up",
        ],
        'awards' => [
            "Diplôme de spécialité en orthodontie|شهادة اختصاص في تقويم الأسنان|Specialist diploma in orthodontics",
            "Certificat en gouttières transparentes|شهادة في القوالب الشفافة|Clear aligner certificate",
            "Formation en orthodontie pédiatrique|تكوين في تقويم أسنان الأطفال|Training in paediatric orthodontics",
        ],
        'stats' => [9, 700, 4, 3],
        'reviews' => [
            ["Un sourire transformé|ابتسامة جديدة|A transformed smile", "Le résultat dépasse ce que j'imaginais.|النتيجة فاقت ما تخيلت.|The result is better than I imagined.", "Yosra D."],
            ["Suivi sérieux|متابعة جدية|Careful follow-up", "Chaque contrôle est clair et ponctuel.|كل موعد مراقبة واضح وفي وقته.|Every check-up is clear and on time.", "Anis C."],
            ["Mon fils est content|ابني سعيد|My son is happy", "Il porte son appareil sans se plaindre.|يضع جهازه دون شكوى.|He wears his brace without complaining.", "Faten J."],
            ["Très discret|غير ظاهر|Very discreet", "Au travail, personne n'a remarqué mes gouttières.|في العمل، لم يلاحظ أحد القوالب.|Nobody at work noticed my aligners.", "Marwa N."],
        ],
    ],
];

// Tous les profils : les quatre rédigés à la main, puis ceux construits par spécialité.
return $principaux + require __DIR__ . '/_medecin_profils_specialites.php';
