<?php
/**
 * Contrôleur du chatbot assistant MEDLink (Module Dons).
 * Comprend et répond en Français (FR), Arabe (AR) et Anglais (EN).
 * N'invente JAMAIS de dons, utilisateurs, réservations ou données absentes de la base.
 * Oriente vers l'administrateur lorsqu'une question dépasse sa base de connaissances.
 */
class ChatbotController
{
    private const STOP_WORDS = [
        'a', 'ai', 'as', 'au', 'aux', 'avec', 'avoir', 'bonjour', 'bonsoir',
        'c', 'ca', 'ce', 'ces', 'cet', 'cette', 'chez', 'combien', 'comment',
        'd', 'dans', 'de', 'des', 'disponible', 'disponibles', 'don', 'dons',
        'du', 'elle', 'elles', 'en', 'est', 'et', 'etre', 'fait', 'faut',
        'il', 'ils', 'j', 'je', 'l', 'la', 'le', 'les', 'leur', 'leurs',
        'lui', 'ma', 'mais', 'me', 'merci', 'mes', 'moi', 'mon', 'n', 'ne',
        'nos', 'notre', 'nous', 'on', 'ou', 'par', 'pas', 'peut', 'peux',
        'plus', 'pour', 'pouvez', 'puis', 'qu', 'que', 'quel', 'quelle',
        'quelles', 'quels', 'qui', 'quoi', 's', 'sa', 'salut', 'sans', 'se',
        'ses', 'si', 'son', 'sont', 'sur', 't', 'ta', 'te', 'tes', 'toi',
        'ton', 'tous', 'tout', 'toute', 'toutes', 'tu', 'un', 'une', 'va',
        'vais', 'veux', 'voir', 'vos', 'votre', 'vous', 'y', 'cherche',
        'chercher', 'trouver', 'trouve', 'besoin', 'avez', 'existe', 'propose',
        'proposes', 'donne', 'donner', 'savoir', 'demande', 'question', 'svp',
        'stp', 'categorie', 'categories', 'dernier', 'derniers', 'nouveau',
        'nouveaux', 'liste', 'statut', 'statuts', 'module', 'site', 'page',
        'medlink', 'chose', 'quelque', 'objet', 'objets', 'faire', 'fais',
        'the', 'an', 'is', 'are', 'am', 'be', 'do', 'does', 'did', 'can',
        'could', 'would', 'should', 'will', 'how', 'what', 'where', 'when',
        'why', 'who', 'which', 'in', 'at', 'to', 'for', 'of', 'with', 'from',
        'by', 'about', 'i', 'you', 'we', 'they', 'my', 'your', 'me', 'there',
        'any', 'some', 'all', 'find', 'search', 'need', 'want', 'looking',
        'donation', 'donations', 'donate', 'available', 'please', 'help',
        'show', 'list', 'see', 'get', 'have', 'has', 'this', 'that',
        // Arabizi tunisien
        'nheb', 'fama', 'famma', 'fammech', 'famach', 'kifech', 'kifach', 'kifeh',
        'chnowa', 'chnowwa', 'chnia', 'chniya', 'winek', 'winou', 'win', 'naamel',
        'n3amel', 'nhabet', 'nzid', 'aandi', '3andi', 'barcha', 'tawa', 'taw',
        'في', 'من', 'على', 'الى', 'إلى', 'عن', 'مع', 'هل', 'ما', 'ماذا',
        'كيف', 'كيفاش', 'وين', 'وينك', 'أين', 'اين', 'متى', 'لماذا', 'علاش', 'شكون',
        'شنوة', 'شنو', 'اش', 'تبرع', 'تبرعات', 'التبرع', 'التبرعات', 'اريد',
        'أريد', 'نحب', 'ابحث', 'أبحث', 'نلوج', 'يوجد', 'فما', 'فماش', 'ممكن',
        'هذا', 'هذه', 'كل', 'الكل', 'متاح', 'متاحة', 'موجود', 'موجودة', 'اعرض',
        'عرض', 'وريني', 'فضلك', 'لو', 'سمحت', 'عندي',
    ];

    private const TERM_BRIDGE = [
        'wheelchair' => 'fauteuil', 'wheelchairs' => 'fauteuil', 'chair' => 'chaise',
        'medicine' => 'medicament', 'medicines' => 'medicament', 'medication' => 'medicament',
        'bed' => 'lit', 'beds' => 'lit', 'crutches' => 'bequille', 'crutch' => 'bequille',
        'oxygen' => 'oxygene', 'walker' => 'deambulateur', 'medical' => 'medical',
        'equipment' => 'materiel', 'baby' => 'bebe', 'diapers' => 'couche', 'milk' => 'lait',
        'كرسي' => 'fauteuil', 'متحرك' => 'roulant', 'دواء' => 'medicament', 'سرير' => 'lit',
        'عكاز' => 'bequille', 'حليب' => 'lait', 'رضيع' => 'bebe', 'حفاضات' => 'couche',
        'تونس' => 'tunis', 'سوسة' => 'sousse', 'صفاقس' => 'sfax', 'أريانة' => 'ariana',
        'بنزرت' => 'bizerte', 'نابل' => 'nabeul', 'المنستير' => 'monastir', 'قابس' => 'gabes',
    ];

    public function ask(): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '', true);
        $message = is_array($payload) && isset($payload['message'])
            ? (string)$payload['message']
            : (string)($_POST['message'] ?? '');

        $message = trim($message);
        $uiLang  = I18n::lang();

        if ($message === '') {
            $this->jsonResponse([
                'reply'       => $this->tr($uiLang, 'empty'),
                'items'       => [],
                'links'       => [],
                'suggestions' => $this->defaultSuggestions($uiLang),
            ]);
            return;
        }

        if (mb_strlen($message) > 500) {
            $message = mb_substr($message, 0, 500);
        }

        $lang = $this->detectLanguage($message, $uiLang);

        try {
            $response = $this->handleMessage($message, $lang);
        } catch (PDOException $ex) {
            $response = [
                'reply'       => $this->tr($lang, 'db_offline'),
                'items'       => [],
                'links'       => [['label' => t('btn_contact_admin', [], $lang), 'url' => url('front', 'messagerie') . '#contact-admin']],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        $this->jsonResponse($response);
    }

    private function detectLanguage(string $raw, string $fallback): string
    {
        if (preg_match('/\p{Arabic}/u', $raw) === 1) {
            return 'ar';
        }
        $lower = mb_strtolower($raw, 'UTF-8');
        if (preg_match('/\b(hello|hi|hey|how|what|where|when|why|can i|reserve|cancel|appointment|book|request|report|contact|distribution|track|publish|donation|donations|categories|available|stats|thank|thanks|help)\b/', $lower) === 1) {
            return 'en';
        }
        if (preg_match('/[àâäéèêëîïôöùûüçœ]/u', $lower) === 1
            || preg_match('/\b(bonjour|salut|bonsoir|comment|publier|demander|reserver|annuler|reservation|distribution|rendez|vous|contacter|signaler|disponibles|categorie|statut|merci|aide|faire un don|labes|winek|kifech|nheb|aaychek|bahi|mrigl)\b/', $lower) === 1) {
            return 'fr';
        }
        return in_array($fallback, ['fr', 'ar', 'en'], true) ? $fallback : 'fr';
    }

    private function handleMessage(string $message, string $lang): array
    {
        $norm = $this->normalize($message);

        // 0. Présence / "winek" / "وينك" / "where are you" / "t'es là ?"
        if (preg_match('/\b(winek|winaak|winak|rak hna|rak lahna|t es la|tu es la|es tu la|vous etes la|where are you|are you there|u there|anyone there|present)\b/', $norm) === 1
            || preg_match('/(وينك|راك هنا|موجود|أنت هنا|انت هنا)/u', $message) === 1) {
            return $this->reply('im_here', $lang, [
                ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                ['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')],
            ]);
        }

        // 0b. Nouvelles / "labes" / "ça va" / "how are you" / "chahwelek"
        if (preg_match('/\b(labes|lebes|ca va|cava|cv|comment vas|comment allez|how are you|how r u|chahwelek|kifech ahwelek|chnahwelek|ahwelek)\b/', $norm) === 1
            || preg_match('/(لاباس|شنية أحوالك|شنوة أحوالك|كيف حالك|كيفك|عامل ايه)/u', $message) === 1) {
            return $this->reply('how_are_you', $lang, [
                ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                ['label' => t('nav_demandes', [], $lang), 'url' => url('front', 'demande')],
            ]);
        }

        // 1. Salutations (FR / EN / AR / Tunisien Arabizi)
        if ($this->isPureGreeting($norm, $message)) {
            return $this->reply('greeting', $lang, [
                ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                ['label' => t('nav_demandes', [], $lang), 'url' => url('front', 'demande')],
            ]);
        }

        // 2. Remerciements / accord (FR / EN / AR / Tunisien Arabizi)
        if (preg_match('/\b(merci|thanks|thank you|parfait|super|bye|au revoir|aaychek|3aychek|aychek|yaatik essaha|yatik saha|barakallah|bahi|mrigl|mrigel|ok|daccord|d accord|cool|top|bravo)\b/', $norm) === 1
            && mb_strlen($message) <= 60
            || (preg_match('/(شكرا|شكراً|يعطيك الصحة|بارك الله|عايشك|باهي|مرڨل|مريڨل|مع السلامة|بالسلامة)/u', $message) === 1 && mb_strlen($message) <= 60)) {
            return $this->reply('thanks', $lang);
        }

        // 2b. "Qu'est-ce que tu peux faire ?" / aide générale / "chnowa tnajem taamel"
        if (preg_match('/\b(aide|aider|help|capable|que peux tu|tu fais quoi|chnowa tnajem|chniya tnajem|what can you|how do you work)\b/', $norm) === 1
            || preg_match('/(مساعدة|ساعدني|شنوة تنجم|شنية تنجم|ماذا تفعل|كيف تعمل)/u', $message) === 1) {
            return $this->reply('greeting', $lang, [
                ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                ['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')],
                ['label' => t('nav_demandes', [], $lang), 'url' => url('front', 'demande')],
            ]);
        }

        // 3. Annuler une réservation
        if ((preg_match('/\b(annul\w*|cancel|liberer|release|nbatel|batel|n7i|nannuli)\b/', $norm) === 1
            && preg_match('/\b(reserv\w*|booking|hold|7ajz|hajz)\b/', $norm) === 1)
            || preg_match('/(إلغاء|الغاء|نبطل|نحي).*(حجز|الحجز)/u', $message) === 1) {
            return $this->reply('cancel_reservation', $lang, [
                ['label' => t('nav_reservations', [], $lang), 'url' => url('front', 'reservation')],
            ]);
        }

        // 4. Réserver un don (24h)
        if (preg_match('/\b(reserv\w*|bloquer|garder|book a don|hold|24h|nehjez|na7jez|n7jez|hajz|7ajz)\b/', $norm) === 1
            || (preg_match('/(حجز|أحجز|احجز|نحجز)/u', $message) === 1 && !str_contains($message, 'موعد'))) {
            return $this->reply('reserve_don', $lang, [
                ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                ['label' => t('nav_reservations', [], $lang), 'url' => url('front', 'reservation')],
            ]);
        }

        // 5. Prendre un rendez-vous
        if (preg_match('/\b(rendez|rdv|creneau|calendrier|appointment|schedule|slot|pickup time|maw3ed|maw3id|mawa3id)\b/', $norm) === 1
            || preg_match('/(موعد|مواعيد|توقيت|رزنامة)/u', $message) === 1) {
            return $this->reply('appointment', $lang, [
                ['label' => t('nav_appointments', [], $lang), 'url' => url('front', 'rdv')],
                ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
            ]);
        }

        // 6. Suivre une distribution / distribution partielle / traçabilité
        if (preg_match('/\b(distribu\w*|partiel\w*|suiv\w*|timeline|historique|tracabilit\w*|remise|recup\w*|track|partial|history|ntaba3|tawzi3)\b/', $norm) === 1
            || preg_match('/(توزيع|التوزيع|جزئي|تتبع|نتبع|السجل|الزمني|استلام)/u', $message) === 1) {
            return $this->reply('track_distribution', $lang, [
                ['label' => t('tab_my_dons', [], $lang), 'url' => url('front', 'don', 'mesDons')],
                ['label' => t('nav_reservations', [], $lang), 'url' => url('front', 'reservation')],
            ]);
        }

        // 7. Signaler une annonce / modération
        if (preg_match('/\b(signal\w*|abus|arnaque|suspect\w*|moderat\w*|report|scam|fake|flag|nablagh|nabalagh|balagh|kethb|moch bahi)\b/', $norm) === 1
            || preg_match('/(إبلاغ|ابلاغ|بلاغ|نبلغ|مشبوه|احتيال|مراقبة)/u', $message) === 1) {
            return $this->reply('report_listing', $lang, [
                ['label' => t('btn_contact_admin', [], $lang), 'url' => url('front', 'messagerie') . '#contact-admin'],
            ]);
        }

        // 8. Contacter un utilisateur ou l'administrateur
        if (preg_match('/\b(contact\w*|messag\w*|ecrire|joindre|telephone|admin|support|assist\w*|reach|call|chat|ncontacti|nkallam|nkalem|netwasel|nemra|noumrou|ra9m)\b/', $norm) === 1
            || preg_match('/(تواصل|نتواصل|نكلم|مراسلة|اتصال|هاتف|رقم|إدارة|المشرف)/u', $message) === 1) {
            return $this->reply('contact_user', $lang, [
                ['label' => t('nav_messages', [], $lang), 'url' => url('front', 'messagerie')],
                ['label' => t('btn_contact_admin', [], $lang), 'url' => url('front', 'messagerie') . '#contact-admin'],
            ]);
        }

        // 9. Demander un don (besoin bénéficiaire)
        if (preg_match('/\b(demand\w*|besoin|cherch\w*|requet\w*|request a don|need a don|ask for|notlob|natlob|nlawej|nalwej|lwej|7ajti|hajti|na7taj|nahtaj)\b/', $norm) === 1
            || preg_match('/(طلب تبرع|أطلب تبرع|اطلب تبرع|نطلب|أحتاج|احتاج|نحتاج|نلوج|حاجتي|نشر طلب)/u', $message) === 1) {
            return $this->reply('request_don', $lang, [
                ['label' => t('nav_demandes', [], $lang), 'url' => url('front', 'demande')],
                ['label' => 'Publier une demande', 'url' => url('front', 'demande', 'create')],
            ]);
        }

        // 10. Publier / faire un don (FR / EN / AR / Tunisien Arabizi)
        if (preg_match('/\b(publi\w*|ajout\w*|post\w*|propos\w*|donner|faire un don|comment.*don|publish|add a don|create|offer|how to donate|make a don|natbara3|natbara|netbara3|tabaro3|nhabet|n7abet|nzid don|naamel don|n3amel don)\b/', $norm) === 1
            || preg_match('/(نشر|أنشر|انشر|نهبط|نزيد|كيفاش نتبرع|كيف أتبرع|إضافة تبرع|أضيف تبرع|نحب نتبرع)/u', $message) === 1) {
            return $this->reply('publish_don', $lang, [
                ['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')],
            ]);
        }

        // 11. Catégories (données réelles BDD)
        if (preg_match('/\b(categor\w*|type de don)\b/', $norm) === 1
            || preg_match('/(الفئات|فئات|تصنيف|أخرى)/u', $message) === 1) {
            return $this->replyCategories($lang);
        }

        // 12. Statistiques réelles BDD
        if (preg_match('/\b(stat\w*|combien|nombre de don|total|how many)\b/', $norm) === 1
            || preg_match('/(إحصائيات|احصائيات|كم عدد|مجموع)/u', $message) === 1) {
            return $this->replyStats($lang);
        }

        // 13. Dons disponibles (données réelles BDD)
        if (preg_match('/\b(dons? disponibles?|derniers? dons?|liste des dons?|available don\w*|latest don\w*)\b/', $norm) === 1
            || preg_match('/(التبرعات المتاحة|آخر التبرعات|قائمة التبرعات)/u', $message) === 1) {
            $dons = Don::searchByTerms([], null, 5);
            if (!$dons) {
                return $this->reply('no_dons_real', $lang, [
                    ['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')],
                ]);
            }
            return [
                'reply'       => $this->tr($lang, 'latest_dons', ['n' => count($dons)]),
                'items'       => $this->formatDonItems($dons, $lang),
                'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 14. Recherche temps réel par mots-clés en base (sans jamais inventer de résultat)
        $terms = $this->extractKeywords($norm, $message);
        if ($terms) {
            $dons = Don::searchByTerms($terms, null, 5);
            if ($dons) {
                return [
                    'reply'       => $this->tr($lang, 'search_found', ['n' => count($dons)]),
                    'items'       => $this->formatDonItems($dons, $lang),
                    'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                    'suggestions' => $this->defaultSuggestions($lang),
                ];
            }
        }

        // 15. Réponse honnête orientant vers l'administrateur
        return $this->reply('fallback_admin', $lang, [
            ['label' => t('btn_contact_admin', [], $lang), 'url' => url('front', 'messagerie') . '#contact-admin'],
            ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
        ]);
    }

    private function reply(string $key, string $lang, array $links = []): array
    {
        return [
            'reply'       => $this->tr($lang, $key),
            'items'       => [],
            'links'       => $links,
            'suggestions' => $this->defaultSuggestions($lang),
        ];
    }

    private function replyCategories(string $lang): array
    {
        $cats = Categorie::all();
        if (!$cats) {
            return $this->reply('no_categories', $lang);
        }
        $items = [];
        foreach (array_slice($cats, 0, 8) as $c) {
            $nb = (int)$c['nb_dons'];
            $items[] = [
                'title'       => $c['nom_cat'],
                'meta'        => ($c['description'] ?: '') . ' · ' . $nb . ' ' . ($nb > 1 ? t('don_plural', [], $lang) : t('don_singular', [], $lang)),
                'status'      => '',
                'statusLabel' => $nb . ' ' . ($nb > 1 ? t('don_plural', [], $lang) : t('don_singular', [], $lang)),
                'url'         => url('front', 'categorie', 'show', ['id' => (int)$c['id_cat']]),
            ];
        }
        return [
            'reply'       => $this->tr($lang, 'categories_count', ['n' => count($cats)]),
            'items'       => $items,
            'links'       => [['label' => t('cat_all', [], $lang), 'url' => url('front', 'categorie')]],
            'suggestions' => $this->defaultSuggestions($lang),
        ];
    }

    private function replyStats(string $lang): array
    {
        $s = Don::stats();
        $cats = Categorie::all();
        return [
            'reply' => $this->tr($lang, 'stats_summary', [
                'total'     => $s['total'],
                'qte'       => $s['total_qte'],
                'accepte'   => $s['par_statut']['accepte'] ?? 0,
                'reserve'   => $s['par_statut']['reserve'] ?? 0,
                'distribue' => ($s['par_statut']['distribue'] ?? 0) + ($s['par_statut']['partiellement_distribue'] ?? 0),
                'attente'   => $s['par_statut']['en_attente'] ?? 0,
                'cats'      => count($cats),
            ]),
            'items' => [],
            'links' => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
            'suggestions' => $this->defaultSuggestions($lang),
        ];
    }

    private function formatDonItems(array $dons, string $lang): array
    {
        $items = [];
        foreach ($dons as $d) {
            $st   = $d['statut'] ?? 'en_attente';
            $disp = (int)($d['quantite_disponible'] ?? $d['quantite'] ?? 0);
            $items[] = [
                'title'       => (!empty($d['urgent']) ? '[' . strtoupper(t('urgent_badge', [], $lang)) . '] ' : '') . $d['titre'],
                'meta'        => $d['nom_cat'] . ' · ' . t('qty_available', [], $lang) . ' : ' . $disp . ' · ' . ($d['ville'] ?: $d['localisation']),
                'status'      => $st,
                'statusLabel' => tStatut($st, $lang),
                'url'         => url('front', 'don', 'show', ['id' => (int)$d['id_dons']]),
            ];
        }
        return $items;
    }

    private function isPureGreeting(string $norm, string $raw): bool
    {
        if (preg_match('/(مرحبا|السلام عليكم|أهلا|اهلا|صباح الخير|مساء الخير|عسلامة)/u', $raw) === 1 && mb_strlen($raw) <= 35) {
            return true;
        }
        $words = preg_split('/\s+/', trim($norm)) ?: [];
        if (count($words) > 4) {
            return false;
        }
        foreach ($words as $w) {
            if (in_array($w, ['bonjour', 'bonsoir', 'salut', 'coucou', 'hello', 'hi', 'hey', 'salam', 'slm', 'aslema', 'marhba', 'ahla', 'sbah', 'msa'], true)) {
                return true;
            }
        }
        return false;
    }

    private function extractKeywords(string $norm, string $raw): array
    {
        $terms = [];
        $cleanedRaw = preg_replace('/[^\p{Arabic}\p{L}0-9\s]/u', ' ', mb_strtolower($raw, 'UTF-8')) ?? $raw;
        foreach (preg_split('/\s+/u', trim($cleanedRaw)) ?: [] as $rw) {
            if (mb_strlen($rw, 'UTF-8') < 2 || in_array($rw, self::STOP_WORDS, true)) continue;
            if (isset(self::TERM_BRIDGE[$rw])) $terms[] = self::TERM_BRIDGE[$rw];
            if (preg_match('/\p{Arabic}/u', $rw) === 1) $terms[] = $rw;
        }
        foreach (preg_split('/\s+/', trim($norm)) ?: [] as $w) {
            if (mb_strlen($w) < 3 || in_array($w, self::STOP_WORDS, true)) continue;
            if (isset(self::TERM_BRIDGE[$w])) $terms[] = self::TERM_BRIDGE[$w];
            $terms[] = $w;
        }
        return array_values(array_unique(array_slice($terms, 0, 6)));
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = strtr($text, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
        ]);
        $text = preg_replace('/[^a-z0-9\s]/', ' ', $text) ?? $text;
        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }

    private function defaultSuggestions(string $lang): array
    {
        return [
            t('chat_sugg_1', [], $lang),
            t('chat_sugg_2', [], $lang),
            t('chat_sugg_3', [], $lang),
            t('chat_sugg_4', [], $lang),
        ];
    }

    private function tr(string $lang, string $key, array $vars = []): string
    {
        $dict = [
            'fr' => [
                'im_here'            => "Je suis là ! 😊 Comment puis-je vous aider aujourd'hui sur le module Dons MEDLink ?",
                'how_are_you'        => "Je vais très bien, merci ! 😊 Et vous ? Dites-moi ce dont vous avez besoin : publier un don, chercher un objet, réserver ou prendre rendez-vous.",
                'empty'              => "Posez-moi une question sur le module Dons MEDLink (publier, demander, réserver, rendez-vous, distribution, contact ou signalement).",
                'greeting'           => "Bonjour ! Je suis l'assistant du module Dons MEDLink. Je peux vous guider sur la publication d'un don ou d'une demande, la réservation 24h, le suivi des distributions, les rendez-vous, la messagerie et le signalement.",
                'thanks'             => "Avec plaisir ! N'hésitez pas si vous avez d'autres questions.",
                'publish_don'        => "Pour publier un don :\n1. Ouvrez l'onglet « Dons » puis cliquez sur « Ajouter un don ».\n2. Sélectionnez « Je propose un don ».\n3. Complétez les 7 sections numérotées (catégorie — y compris « Autre » personnalisable —, description, état, quantité, coordonnées, localisation, jusqu'à 6 photos).\n4. Validez : le don est analysé automatiquement et soumis à validation.",
                'request_don'        => "Pour demander un don :\n1. Allez dans « Ajouter un don » et choisissez « Je recherche un don » (ou ouvrez « Demandes de dons »).\n2. Indiquez le titre, le besoin détaillé, la catégorie, la quantité nécessaire, la ville, le téléphone et le niveau de priorité (faible, moyen, urgent).\n3. Les donateurs pourront consulter votre demande et vous proposer un don correspondant.",
                'reserve_don'        => "Pour réserver un don :\n1. Ouvrez la fiche d'un don accepté disposant d'une quantité disponible.\n2. Dans « Réserver ce don », choisissez la quantité souhaitée (<= quantité disponible) et renseignez vos coordonnées.\n3. La réservation est active pendant 24h (compte à rebours géré côté serveur). Sans confirmation de récupération, la quantité est libérée automatiquement.",
                'cancel_reservation' => "Pour annuler une réservation :\n1. Ouvrez « Réservations » ou la fiche du don concerné.\n2. Cliquez sur « Annuler la réservation ».\n3. La quantité est immédiatement remise en disponibilité et tracée dans l'historique.",
                'track_distribution' => "Pour suivre une distribution :\nChaque don affiche en temps réel la quantité initiale, réservée, disponible et distribuée, ainsi que la liste des distributions partielles et une timeline immuable de tous les événements (publication, validation, réservation, rendez-vous, remise).",
                'appointment'        => "Pour prendre un rendez-vous :\n1. Ouvrez la fiche du don.\n2. Dans la section « Prendre rendez-vous », sélectionnez un créneau proposé par le donateur ou une date/heure disponible dans le calendrier.\n3. Confirmez votre demande : les doubles réservations sont bloquées et un rappel est envoyé avant le rendez-vous.",
                'contact_user'       => "Pour contacter un utilisateur en toute sécurité :\nOuvrez la fiche du don ou de la demande et utilisez la messagerie interne (« Contacter le donateur » / « Contacter le bénéficiaire »). Le numéro de téléphone n'est affiché que si l'utilisateur l'a explicitement autorisé.\nPour joindre l'administration, utilisez « Contacter l'administrateur » dans la page Messagerie.",
                'report_listing'     => "Pour signaler une annonce suspecte :\nOuvrez la fiche du don ou de la demande, puis utilisez le bouton « Signaler » en choisissant le motif. Le signalement réévalue automatiquement le score de risque et alerte l'équipe de modération.",
                'no_categories'      => "Aucune catégorie n'est encore enregistrée dans la base de données.",
                'categories_count'   => "Voici les {n} catégorie(s) actuellement enregistrée(s) en base :",
                'stats_summary'      => "Statistiques réelles de la base de données :\n• Total dons : {total} ({qte} unités)\n• Acceptés : {accepte}\n• Réservés : {reserve}\n• Distribués (complets/partiels) : {distribue}\n• En attente : {attente}\n• Catégories : {cats}",
                'no_dons_real'       => "Aucun don n'est actuellement visible dans la base de données.",
                'latest_dons'        => "Voici les {n} dernier(s) don(s) réellement présent(s) en base :",
                'search_found'       => "Voici les {n} don(s) réellement trouvé(s) dans la base :",
                'fallback_admin'     => "Je n'ai pas trouvé de réponse précise ou de donnée correspondante dans la base. Pour éviter toute information erronée, je vous invite à contacter directement l'administrateur MEDLink via la messagerie.",
                'db_offline'         => "La base de données est temporairement inaccessible. Vous pouvez réessayer ou contacter l'administrateur MEDLink.",
            ],
            'en' => [
                'im_here'            => "I'm right here! 😊 How can I help you with MEDLink Donations today?",
                'how_are_you'        => "I'm doing great, thank you! 😊 How can I help you today? Publish a donation, search items, reserve for 24h, or book an appointment.",
                'empty'              => "Ask me a question about the MEDLink Donations module (publish, request, reserve, cancel, distribution, appointment, contact, or report).",
                'greeting'           => "Hello! I am the MEDLink Donations assistant. I can explain how to publish or request a donation, reserve for 24h, cancel a reservation, track distributions, book appointments, contact users, or report a listing.",
                'thanks'             => "You're welcome! Let me know if you need anything else.",
                'publish_don'        => "To publish a donation: go to Donations → Add Donation, select \"I am offering a donation\", complete the 7 numbered sections (including custom \"Autre\" category if needed, quantities, contact, location, up to 6 photos), and submit.",
                'request_don'        => "To request a donation: open Add Donation and choose \"I am looking for a donation\" (or visit Donation Requests). Enter title, detailed need, category, quantity, city, phone, and priority level (low, medium, urgent).",
                'reserve_don'        => "To reserve a donation: open an accepted donation with available quantity, choose the quantity you need, and submit. It stays reserved for 24 hours (server-side timer). Unconfirmed reservations expire and release the quantity automatically.",
                'cancel_reservation' => "To cancel a reservation: open the Reservations page or the donation details page and click \"Cancel reservation\". The quantity becomes available again immediately.",
                'track_distribution' => "Every donation page shows initial, reserved, available, and distributed quantities in real time, plus the list of partial distributions and an immutable event timeline.",
                'appointment'        => "To book an appointment: open the donation page, pick one of the donor's available slots or choose a free date/time from the interactive calendar. Double booking is prevented automatically.",
                'contact_user'       => "Use the internal messaging form on the donation or request page to chat privately without exposing phone numbers (phones are shown only with explicit consent). Use \"Contact administrator\" in Messages for support.",
                'report_listing'     => "To report a suspicious listing: open the donation or request page and click \"Report\". The risk score is recalculated automatically for administrator review.",
                'no_categories'      => "No categories are currently stored in the database.",
                'categories_count'   => "There are currently {n} category(ies) in the database:",
                'stats_summary'      => "Live database statistics:\n• Total donations: {total} ({qte} units)\n• Accepted: {accepte}\n• Reserved: {reserve}\n• Distributed (full/partial): {distribue}\n• Pending: {attente}\n• Categories: {cats}",
                'no_dons_real'       => "There are currently no visible donations in the database.",
                'latest_dons'        => "Here are the latest {n} donation(s) currently in the database:",
                'search_found'       => "I found {n} matching donation(s) in the database:",
                'fallback_admin'     => "I don't have a reliable answer or matching database record for that request. Please contact the MEDLink administrator directly through internal messaging.",
                'db_offline'         => "The database is temporarily unavailable. Please try again later or contact the administrator.",
            ],
            'ar' => [
                'im_here'            => "راني هنا! 😊 كيفاش نجم نعاونك اليوم في قسم التبرعات MEDLink؟",
                'how_are_you'        => "الحمد لله لاباس، يعيشك! 😊 وانت؟ قولي شنوة تحتاج: نشر تبرع، طلب مساعدة، حجز تبرع أو تحديد موعد.",
                'empty'              => "اطرح سؤالك حول وحدة التبرعات في MEDLink (النشر، الطلب، الحجز، الإلغاء، التوزيع، المواعيد، التواصل أو الإبلاغ).",
                'greeting'           => "مرحباً! أنا مساعد وحدة التبرعات في MEDLink. يمكنني مساعدتك في نشر أو طلب تبرع، الحجز لمدة 24 ساعة، إلغاء الحجز، متابعة التوزيع، حجز المواعيد، مراسلة الأعضاء أو الإبلاغ عن إعلان.",
                'thanks'             => "على الرحب والسعة! أنا دائماً هنا لمساعدتك.",
                'publish_don'        => "لنشر تبرع: ادخل إلى «التبرعات» ثم «إضافة تبرع»، واختر «أعرض تبرعاً»، ثم أكمل المراحل الـ7 المرقمة (بما فيها فئة «Autre / أخرى» المخصصة والكمية والصور والموقع) ثم اضغط نشر.",
                'request_don'        => "لطلب تبرع: افتح «إضافة تبرع» واختر «أبحث عن تبرع» (أو قسم «طلبات التبرع»)، وحدد العنوان، الوصف، الفئة، الكمية المطلوبة، المدينة، الهاتف والأولوية.",
                'reserve_don'        => "لحجز تبرع: افتح صفحة تبرع مقبول به كمية متاحة، حدد الكمية المطلوبة واضغط حجز. يبقى الحجز فعالاً لمدة 24 ساعة (عدّاد خادم موثوق) ويُحرّر تلقائياً عند انتهاء المهلة.",
                'cancel_reservation' => "لإلغاء حجز: افتح صفحة «الحجوزات» أو صفحة التبرع واضغط «إلغاء الحجز» لتعود الكمية متاحة فوراً.",
                'track_distribution' => "تعرض كل صفحة تبرع الكميات الأصلية والمحجوزة والمتاحة والموزعة لحظياً مع سجل التوزيعات الجزئية والسجل الزمني غير القابل للتعديل.",
                'appointment'        => "لحجز موعد: افتح صفحة التبرع واختر أحد المواعيد المقترحة أو تاريخاً وتوقيتاً متاحاً في الرزنامة التفاعلية. يمنع النظام الحجز المزدوج تلقائياً.",
                'contact_user'       => "للتواصل مع عضو بأمان: استخدم المراسلة الداخلية في صفحة التبرع أو الطلب. لا يظهر رقم الهاتف إلا بموافقة صريحة من صاحبه. ولمراسلة الإدارة استخدم قسم «مراسلة الإدارة».",
                'report_listing'     => "للإبلاغ عن إعلان مشبوه: افتح صفحة التبرع أو الطلب واضغط «إبلاغ» واختر السبب ليتم تحويله مباشرة للمراجعة الإدارية.",
                'no_categories'      => "لا توجد فئات مسجلة حالياً في قاعدة البيانات.",
                'categories_count'   => "توجد حالياً {n} فئة في قاعدة البيانات:",
                'stats_summary'      => "إحصائيات حقيقية من قاعدة البيانات:\n• مجموع التبرعات: {total} ({qte} وحدة)\n• المقبولة: {accepte}\n• المحجوزة: {reserve}\n• الموزعة (كلياً/جزئياً): {distribue}\n• قيد الانتظار: {attente}\n• الفئات: {cats}",
                'no_dons_real'       => "لا توجد تبرعات معروضة حالياً في قاعدة البيانات.",
                'latest_dons'        => "إليك آخر {n} تبرع(ات) مسجلة فعلياً في قاعدة البيانات:",
                'search_found'       => "وجدت {n} تبرع(ات) مطابقة فعلياً في قاعدة البيانات:",
                'fallback_admin'     => "لا أملك إجابة مؤكدة أو نتيجة مطابقة في قاعدة البيانات. يُرجى مراسلة إدارة MEDLink مباشرة عبر نظام الرسائل الداخلية.",
                'db_offline'         => "قاعدة البيانات غير متاحة مؤقتاً. يرجى المحاولة لاحقاً أو مراسلة الإدارة.",
            ],
        ];

        $txt = $dict[$lang][$key] ?? $dict['fr'][$key] ?? $key;
        foreach ($vars as $k => $v) {
            $txt = str_replace('{' . $k . '}', (string)$v, $txt);
        }
        return $txt;
    }

    private function jsonResponse(array $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
