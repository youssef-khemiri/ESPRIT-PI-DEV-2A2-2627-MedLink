<?php
/**
 * Contrôleur du chatbot assistant IA MEDLink (Module Dons).
 * Comprend et répond en Français (FR), Arabe (AR) et Anglais (EN) à toute
 * question dans le contexte du module Dons, avec requêtes temps réel MySQL.
 */
class ChatbotController
{
    private const STOP_WORDS = [
        // Français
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
        'nouveaux', 'liste', 'statut', 'statuts', 'publie', 'publier', 'publies',
        'ajoute', 'ajouter', 'cree', 'creer', 'modifie', 'modifier', 'supprime',
        'supprimer', 'efface', 'effacer', 'poste', 'poster', 'faire', 'fais',
        'module', 'site', 'page', 'medlink', 'chose', 'quelque', 'objet', 'objets',
        'est-ce', 'quand', 'pourquoi', 'dois', 'doit', 'peut-on',
        // Anglais
        'the', 'a', 'an', 'is', 'are', 'am', 'be', 'do', 'does', 'did',
        'can', 'could', 'would', 'should', 'will', 'how', 'what', 'where',
        'when', 'why', 'who', 'which', 'in', 'on', 'at', 'to', 'for', 'of',
        'with', 'from', 'by', 'about', 'i', 'you', 'we', 'they', 'my', 'your',
        'me', 'there', 'any', 'some', 'all', 'find', 'search', 'need', 'want',
        'looking', 'donation', 'donations', 'donate', 'available', 'please',
        'help', 'show', 'list', 'see', 'get', 'have', 'has', 'this', 'that',
        // Arabe (sans diacritiques)
        'في', 'من', 'على', 'الى', 'إلى', 'عن', 'مع', 'هل', 'ما', 'ماذا',
        'كيف', 'كيفاش', 'وين', 'أين', 'اين', 'متى', 'لماذا', 'علاش', 'شكون',
        'شنوة', 'شنو', 'اش', 'تبرع', 'تبرعات', 'التبرع', 'التبرعات', 'اريد',
        'أريد', 'نحب', 'ابحث', 'أبحث', 'نلوج', 'عن', 'يوجد', 'فما', 'فماش',
        'ممكن', 'هل', 'هذا', 'هذه', 'كل', 'الكل', 'متاح', 'متاحة', 'موجود',
        'موجودة', 'اعرض', 'عرض', 'وريني', 'من', 'فضلك', 'لو', 'سمحت', 'عندي',
    ];

    /** Pont multilingue (AR/EN -> termes courants en base FR) */
    private const TERM_BRIDGE = [
        // Anglais -> Français
        'wheelchair' => 'fauteuil', 'wheelchairs' => 'fauteuil', 'chair' => 'chaise',
        'medicine' => 'medicament', 'medicines' => 'medicament', 'medication' => 'medicament', 'drugs' => 'medicament',
        'bed' => 'lit', 'beds' => 'lit', 'crutches' => 'bequille', 'crutch' => 'bequille',
        'clothes' => 'vetement', 'clothing' => 'vetement', 'glasses' => 'lunette',
        'oxygen' => 'oxygene', 'walker' => 'deambulateur', 'medical' => 'medical',
        'equipment' => 'materiel', 'baby' => 'bebe', 'diapers' => 'couche',
        'food' => 'aliment', 'book' => 'livre', 'books' => 'livre',
        // Arabe -> Français
        'كرسي' => 'fauteuil', 'متحرك' => 'roulant', 'دواء' => 'medicament', 'أدوية' => 'medicament', 'ادوية' => 'medicament',
        'سرير' => 'lit', 'عكاز' => 'bequille', 'عكازات' => 'bequille', 'ملابس' => 'vetement', 'حوايج' => 'vetement',
        'نظارات' => 'lunette', 'أكسجين' => 'oxygene', 'اكسجين' => 'oxygene', 'معدات' => 'materiel',
        'طبية' => 'medical', 'طبي' => 'medical', 'رضيع' => 'bebe', 'حفاضات' => 'couche',
        'تونس' => 'tunis', 'سوسة' => 'sousse', 'صفاقس' => 'sfax', 'أريانة' => 'ariana', 'اريانة' => 'ariana',
        'بنزرت' => 'bizerte', 'نابل' => 'nabeul', 'المنستير' => 'monastir', 'قابس' => 'gabes',
        'القيروان' => 'kairouan', 'قفصة' => 'gafsa', 'المهدية' => 'mahdia', 'مدنين' => 'medenine',
        'جربة' => 'djerba', 'توزر' => 'tozeur', 'باجة' => 'beja', 'الكاف' => 'kef',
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

        $message  = trim($message);
        $uiLang   = I18n::lang();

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
            $response = $this->handleMessageWithoutDb($message, $lang);
        }

        $this->jsonResponse($response);
    }

    private function detectLanguage(string $raw, string $fallback): string
    {
        if (preg_match('/\p{Arabic}/u', $raw) === 1) {
            return 'ar';
        }

        $lower = mb_strtolower($raw, 'UTF-8');

        // Signes forts d'anglais
        if (preg_match('/\b(hello|hi|hey|how|what|where|when|why|can i|is it|are there|could you|want to|need|donate|donation|donations|status|statuses|pending|accepted|rejected|distributed|categories|category|available|latest|publish|delete|edit|update|nearby|proximity|statistics|stats|thank|thanks|please|help me|wheelchair|medicine|free|price|money|cost|urgent|condition|photo|photos|gallery|map|email|notification|notifications|account|login)\b/', $lower) === 1) {
            return 'en';
        }

        // Signes forts de français
        if (preg_match('/[àâäéèêëîïôöùûüçœ]/u', $lower) === 1
            || preg_match('/\b(bonjour|salut|bonsoir|comment|quel|quelle|quels|quelles|pourquoi|combien|publier|publie|ajouter|ajoute|modifier|modifie|supprimer|supprime|dons|don|statut|statuts|categories|categorie|disponibles|disponible|merci|aide|besoin|gratuit|carte|proximite)\b/', $lower) === 1) {
            return 'fr';
        }

        // Arabizi tunisien fréquent -> traiter en arabe ou français selon le fallback
        if (preg_match('/\b(kifech|chnowa|famma|fammech|barcha|3ajel|tabaro3)\b/', $lower) === 1) {
            return 'ar';
        }

        return in_array($fallback, ['fr', 'ar', 'en'], true) ? $fallback : 'fr';
    }

    private function handleMessage(string $message, string $lang): array
    {
        $norm = $this->normalize($message);
        $zone = defined('ZONE') ? ZONE : 'front';

        // 1. Salutations
        if ($this->isPureGreeting($norm, $message)) {
            return [
                'reply' => $this->tr($lang, 'greeting'),
                'items' => [],
                'links' => [
                    ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                    ['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')],
                ],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 2. Remerciements / au revoir
        if ($this->matchesThanks($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'thanks'),
                'items'       => [],
                'links'       => [],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 3. Aide générale
        if ($this->matchesHelp($norm, $message)) {
            return [
                'reply' => $this->tr($lang, 'help'),
                'items' => [],
                'links' => [
                    ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                    ['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')],
                ],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 4. Compte / authentification
        if ($this->matchesAccount($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'account'),
                'items'       => [],
                'links'       => [['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 5. Récupérer un don / contacter un donateur
        if ($this->matchesContact($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'contact'),
                'items'       => [],
                'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 6. Règles photo / formulaire / état du produit
        if ($this->matchesPhotoOrForm($norm, $message) && !$this->matchesDelete($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'photo_rules'),
                'items'       => [],
                'links'       => [['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 7. Carte / proximité / GPS
        if ($this->matchesMap($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'map'),
                'items'       => [],
                'links'       => [['label' => t('btn_map', [], $lang), 'url' => url('front', 'don')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 8. Notifications / email automatique
        if ($this->matchesNotifications($norm, $message) && !$this->matchesContact($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'notifications'),
                'items'       => [],
                'links'       => [['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 9. Badge Urgent
        if ($this->matchesUrgent($norm, $message)) {
            $asksMeaningOnly = preg_match('/\b(signifi\w*|veut dire|mean|explain|c est quoi|what is)\b/', $norm) === 1
                || preg_match('/(ما معنى|معنى|تفسير|شنوة يعني)/u', $message) === 1;
            $urgents = [];
            if (!$asksMeaningOnly) {
                try {
                    $urgents = Don::filter(['urgent' => 1]);
                } catch (PDOException $e) {
                    $urgents = [];
                }
            }
            if ($urgents) {
                return [
                    'reply'       => $this->tr($lang, 'urgent_with_list', ['n' => count($urgents)]),
                    'items'       => $this->formatDonItems(array_slice($urgents, 0, 5), $lang),
                    'links'       => [['label' => t('filter_urgent_only', [], $lang), 'url' => url('front', 'don', 'index', ['urgent' => 1])]],
                    'suggestions' => $this->defaultSuggestions($lang),
                ];
            }
            return [
                'reply'       => $this->tr($lang, 'urgent_info'),
                'items'       => [],
                'links'       => [['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 10. État du produit (neuf, bon état, usagé)
        if ($this->matchesConditionInfo($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'condition_info'),
                'items'       => [],
                'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 11. Publier / ajouter un don
        if ($this->isPublishIntent($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'publish'),
                'items'       => [],
                'links'       => [['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 12. Modifier un don
        if ($this->matchesEdit($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'edit'),
                'items'       => [],
                'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 13. Supprimer un don
        if ($this->matchesDelete($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'delete'),
                'items'       => [],
                'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 14. Gratuité / argent
        if ($this->matchesFree($norm, $message)) {
            return [
                'reply' => $this->tr($lang, 'free'),
                'items' => [],
                'links' => [
                    ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                    ['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')],
                ],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 15. Statuts & modération
        $detectedStatut = $this->detectStatut($norm, $message);
        $asksStatusInfo = $this->matchesStatusExplain($norm, $message);
        $asksStatusList = $this->matchesStatusList($norm, $message) && $detectedStatut !== null;

        if ($asksStatusInfo && !$asksStatusList) {
            return [
                'reply'       => $this->tr($lang, 'statuses'),
                'items'       => [],
                'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 16. Autres modules MEDLink / Back office
        if ($this->matchesModules($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'modules'),
                'items'       => [],
                'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        if ($this->matchesAdminInfo($norm, $message)) {
            $links = $zone === 'back'
                ? [['label' => t('nav_dons', [], $lang), 'url' => url('back', 'don')]]
                : [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]];
            return [
                'reply'       => $this->tr($lang, 'admin_info'),
                'items'       => [],
                'links'       => $links,
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 17. Catégories (temps réel BDD)
        $terms = $this->extractKeywords($norm, $message);
        if ($this->matchesCategoriesIntent($norm, $message, $terms)) {
            return $this->replyCategories($lang, $zone);
        }

        // 18. Statistiques (temps réel BDD)
        if ($this->matchesStats($norm, $message)) {
            return $this->replyStats($lang);
        }

        // 19. Liste par statut seul ou derniers dons disponibles
        if ($detectedStatut !== null && !$terms) {
            $dons = Don::searchByTerms([], $detectedStatut, 5);
            $stLabel = tStatut($detectedStatut, $lang);
            if ($dons) {
                return [
                    'reply'       => $this->tr($lang, 'by_status_found', ['status' => $stLabel]),
                    'items'       => $this->formatDonItems($dons, $lang),
                    'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                    'suggestions' => $this->defaultSuggestions($lang),
                ];
            }
            return [
                'reply'       => $this->tr($lang, 'by_status_empty', ['status' => $stLabel]),
                'items'       => [],
                'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        if ($this->matchesListDons($norm, $message) && !$terms) {
            $dons = Don::searchByTerms([], null, 5);
            if (!$dons) {
                return [
                    'reply'       => $this->tr($lang, 'no_dons_yet'),
                    'items'       => [],
                    'links'       => [['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')]],
                    'suggestions' => $this->defaultSuggestions($lang),
                ];
            }
            return [
                'reply'       => $this->tr($lang, 'latest_dons', ['n' => count($dons)]),
                'items'       => $this->formatDonItems($dons, $lang),
                'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 20. Recherche intelligente en base de données (FR/AR/EN)
        if ($terms) {
            $dons = Don::searchByTerms($terms, $detectedStatut, 5);
            if ($dons) {
                return [
                    'reply'       => $this->tr($lang, 'search_found', ['n' => count($dons)]),
                    'items'       => $this->formatDonItems($dons, $lang),
                    'links'       => [['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')]],
                    'suggestions' => $this->defaultSuggestions($lang),
                ];
            }

            $matchedCats = [];
            foreach (Categorie::all() as $cat) {
                $catNorm = $this->normalize($cat['nom_cat'] . ' ' . ($cat['description'] ?? ''));
                foreach ($terms as $t) {
                    if (str_contains($catNorm, $t)) {
                        $matchedCats[] = $cat;
                        break;
                    }
                }
            }

            if ($matchedCats) {
                $items = [];
                foreach (array_slice($matchedCats, 0, 4) as $c) {
                    $nb = (int)$c['nb_dons'];
                    $items[] = [
                        'title'       => $c['nom_cat'],
                        'meta'        => ($c['description'] ?: t('nav_categories', [], $lang)),
                        'status'      => '',
                        'statusLabel' => $nb . ' ' . ($nb > 1 ? t('don_plural', [], $lang) : t('don_singular', [], $lang)),
                        'url'         => url('front', 'categorie', 'show', ['id' => (int)$c['id_cat']]),
                    ];
                }
                return [
                    'reply'       => $this->tr($lang, 'cat_match'),
                    'items'       => $items,
                    'links'       => [['label' => t('cat_all', [], $lang), 'url' => url('front', 'categorie')]],
                    'suggestions' => $this->defaultSuggestions($lang),
                ];
            }

            if ($this->isQuestionSentence($norm, $message)) {
                return $this->generalModuleAnswer($lang);
            }

            return [
                'reply' => $this->tr($lang, 'search_none', ['query' => $message]),
                'items' => [],
                'links' => [
                    ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                    ['label' => t('cat_all', [], $lang), 'url' => url('front', 'categorie')],
                ],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        // 21. Fallback général utile dans le contexte du module Dons
        return $this->generalModuleAnswer($lang);
    }

    private function handleMessageWithoutDb(string $message, string $lang): array
    {
        $norm = $this->normalize($message);
        if ($this->isPureGreeting($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'greeting'),
                'items'       => [],
                'links'       => [],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }
        if ($this->isPublishIntent($norm, $message)) {
            return [
                'reply'       => $this->tr($lang, 'publish'),
                'items'       => [],
                'links'       => [['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')]],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }
        return [
            'reply'       => $this->tr($lang, 'db_offline'),
            'items'       => [],
            'links'       => [],
            'suggestions' => $this->defaultSuggestions($lang),
        ];
    }

    // ===== Détecteurs d'intentions trilingues (FR / AR / EN) =====

    private function isPureGreeting(string $norm, string $raw): bool
    {
        if (preg_match('/(مرحبا|السلام عليكم|أهلا|اهلا|صباح الخير|مساء الخير|على السلامة|عسلامة)/u', $raw) === 1
            && mb_strlen($raw) <= 35) {
            return true;
        }
        $words = preg_split('/\s+/', trim($norm)) ?: [];
        if (count($words) > 4) {
            return false;
        }
        foreach ($words as $w) {
            if (in_array($w, ['bonjour', 'bonsoir', 'salut', 'coucou', 'hello', 'hi', 'salam', 'slm', 'hey', 'yo', 'aslema', 'marhba'], true)) {
                return true;
            }
        }
        return false;
    }

    private function matchesThanks(string $norm, string $raw): bool
    {
        return (preg_match('/\b(merci|mrc|thanks|thank you|super|parfait|genial|top|bravo|au revoir|bye|a bientot)\b/', $norm) === 1
            || preg_match('/(شكرا|شكراً|بارك الله فيك|يعطيك الصحة|مع السلامة|بالسلامة)/u', $raw) === 1)
            && mb_strlen($raw) <= 50;
    }

    private function matchesHelp(string $norm, string $raw): bool
    {
        return preg_match('/\b(aide|aider|help|capable|capacite|what can you|how do you work|que (peux|sais|fais)|comment tu (marches|fonctionnes))\b/', $norm) === 1
            || preg_match('/(مساعدة|ساعدني|ماذا تفعل|كيف تعمل|شنوة تنجم تعمل)/u', $raw) === 1;
    }

    private function matchesAccount(string $norm, string $raw): bool
    {
        return preg_match('/\b(compte|connex\w*|connect\w*|inscri\w*|login|mot de passe|authentif\w*|profil|account|sign in|sign up|register|password)\b/', $norm) === 1
            || preg_match('/(حساب|تسجيل|دخول|كلمة السر|كلمة المرور)/u', $raw) === 1;
    }

    private function matchesContact(string $norm, string $raw): bool
    {
        return preg_match('/\b(recuper\w*|benefici\w*|contact\w*|telephone|numero|joindre|reserver|recevoir|obtenir|prendre un don|comment avoir|claim|reach|donor)\b/', $norm) === 1
            || preg_match('/(استلام|أخذ|اخذ|تواصل|اتصال|متبرع|رقم|هاتف|كيف أحصل)/u', $raw) === 1;
    }

    private function matchesPhotoOrForm(string $norm, string $raw): bool
    {
        return preg_match('/\b(photo|photos|galerie|gallery|image|images|fichier|jpg|jpeg|png|gif|webp|taille|poids|2 mo|2 mb|format|champ|champs|obligatoire|required|fields|150)\b/', $norm) === 1
            || preg_match('/(صورة|صور|معرض|حجم|صيغة|حقول|إجباري|اجباري)/u', $raw) === 1;
    }

    private function matchesMap(string $norm, string $raw): bool
    {
        return preg_match('/\b(carte|leaflet|openstreetmap|proximit\w*|rayon|km|gps|geolocalis\w*|map|nearby|proximity|distance|radius)\b/', $norm) === 1
            || preg_match('/(خريطة|الخريطة|قريب|قرب|موقع|مسافة|نطاق)/u', $raw) === 1;
    }

    private function matchesNotifications(string $norm, string $raw): bool
    {
        return preg_match('/\b(notif\w*|cloche|email|mail|alerte|bell|alert)\b/', $norm) === 1
            || preg_match('/(إشعار|اشعار|إشعارات|اشعارات|بريد|إيميل|ايميل|تنبيه)/u', $raw) === 1;
    }

    private function matchesUrgent(string $norm, string $raw): bool
    {
        return preg_match('/\b(urgent\w*|priorit\w*|priority)\b/', $norm) === 1
            || preg_match('/(عاجل|مستعجل|أولوية|اولوية)/u', $raw) === 1;
    }

    private function matchesConditionInfo(string $norm, string $raw): bool
    {
        return preg_match('/\b(etat du produit|neuf|bon etat|usage|condition|good condition)\b/', $norm) === 1
            || preg_match('/(حالة المنتج|جديد|حالة جيدة|مستعمل)/u', $raw) === 1;
    }

    private function isPublishIntent(string $norm, string $raw): bool
    {
        if (preg_match('/(نشر|أنشر|انشر|إضافة|اضافة|أضيف|اضيف|كيف أضيف|كيف أنشر|كيفاش نزيد|نزيد تبرع|تبرع جديد|تقديم تبرع)/u', $raw) === 1) {
            return true;
        }
        $hasVerb = preg_match('/\b(publi\w*|ajout\w*|post\w*|propos\w*|partag\w*|depos\w*|enregistr\w*|offr\w*|mettre en ligne|publish|add|create|make a donation)\b/', $norm) === 1
            || preg_match('/\bcre\w*\s+(un|mon|des)?\s*don\b/', $norm) === 1;
        if ($hasVerb && preg_match('/\b(quels|quelles|combien|statistique|stats|date de publication|how many)\b/', $norm) !== 1) {
            return true;
        }
        if (preg_match('/\b(faire un don|donner quelque chose|how to donate|want to donate)\b/', $norm) === 1) {
            return true;
        }
        return false;
    }

    private function matchesEdit(string $norm, string $raw): bool
    {
        return (preg_match('/\b(modifi\w*|edit\w*|chang\w*|corrig\w*|actualis\w*|mettre a jour|update)\b/', $norm) === 1
            && preg_match('/\b(statut|status|admin)\b/', $norm) !== 1)
            || preg_match('/(تعديل|أعدل|اعدل|تغيير|تحديث)/u', $raw) === 1;
    }

    private function matchesDelete(string $norm, string $raw): bool
    {
        return preg_match('/\b(supprim\w*|effac\w*|retir\w*|enlev\w*|annul\w*|delete|remove|cancel)\b/', $norm) === 1
            || preg_match('/(حذف|أحذف|احذف|مسح|إلغاء|الغاء)/u', $raw) === 1;
    }

    private function matchesFree(string $norm, string $raw): bool
    {
        return preg_match('/\b(gratuit\w*|payant\w*|payer|prix|argent|cout\w*|tarif\w*|acheter|vendre|free|price|money|pay|cost)\b/', $norm) === 1
            || preg_match('/(مجاني|مجانا|مجاناً|مال|فلوس|سعر|ثمن|مدفوع)/u', $raw) === 1;
    }

    private function matchesStatusExplain(string $norm, string $raw): bool
    {
        return preg_match('/\b(signifi\w*|veut dire|c est quoi|expliqu\w*|pourquoi|qui valid\w*|delai|combien de temps|validation|moderat\w*|statut|statuts|status|statuses|mean|explain|approve|approval)\b/', $norm) === 1
            || preg_match('/(حالة|الحالات|مصادقة|موافقة|لماذا|تفسير|معنى|قيد الانتظار|كم يستغرق)/u', $raw) === 1;
    }

    private function matchesStatusList(string $norm, string $raw): bool
    {
        return preg_match('/\b(quels|quelles|liste|voir|affich\w*|tous|disponibles|y a t il|which|show|list)\b/', $norm) === 1
            || preg_match('/(اعرض|عرض|ما هي التبرعات|المقبولة|المرفوضة|الموزعة)/u', $raw) === 1;
    }

    private function matchesModules(string $norm, string $raw): bool
    {
        return preg_match('/\b(nutrition|mental\w*|marketplace|rendez vous|assistance|autre.? module|autres modules|other modules|appointment)\b/', $norm) === 1
            || preg_match('/(التغذية|الصحة النفسية|السوق|المواعيد|أقسام أخرى|باقي الأقسام)/u', $raw) === 1;
    }

    private function matchesAdminInfo(string $norm, string $raw): bool
    {
        return preg_match('/\b(back office|administrat\w*|admin)\b/', $norm) === 1
            || preg_match('/(إدارة|الإدارة|المشرف|لوحة التحكم)/u', $raw) === 1;
    }

    private function matchesCategoriesIntent(string $norm, string $raw, array $terms): bool
    {
        if (preg_match('/(الفئات|فئات|التصنيفات|تصنيفات|أنواع التبرعات)/u', $raw) === 1) {
            return true;
        }
        return preg_match('/\b(quelles|liste|voir|toutes|les|list|show|view|all)\b.*\b(categorie\w*|category|categories)\b/', $norm) === 1
            || preg_match('/\btypes? de dons?\b|\bdonation types?\b/', $norm) === 1
            || (preg_match('/\b(categorie\w*|category|categories)\b/', $norm) === 1 && !$terms);
    }

    private function matchesStats(string $norm, string $raw): bool
    {
        return preg_match('/\b(statistique\w*|stats|statistics|combien de don\w*|nombre de don\w*|how many donations|total|bilan|resume)\b/', $norm) === 1
            || preg_match('/(إحصائيات|احصائيات|كم عدد|مجموع التبرعات|عدد التبرعات)/u', $raw) === 1;
    }

    private function matchesListDons(string $norm, string $raw): bool
    {
        return preg_match('/\b(dernier\w*|nouveau\w*|liste|tous les dons|voir les dons|dons disponibles|available donations|latest donations|all donations|list donations)\b/', $norm) === 1
            || preg_match('/(التبرعات المتاحة|آخر التبرعات|اخر التبرعات|قائمة التبرعات|كل التبرعات)/u', $raw) === 1;
    }

    private function isQuestionSentence(string $norm, string $raw): bool
    {
        return preg_match('/\b(comment|pourquoi|quand|qui|puis|peut|doit|faut|est ce|how|what|why|when|where|can|should)\b/', $norm) === 1
            || preg_match('/(كيف|كيفاش|لماذا|علاش|متى|أين|هل|ماذا|شنوة)/u', $raw) === 1;
    }

    // ===== Réponses BDD et multilingues =====

    private function replyCategories(string $lang, string $zone): array
    {
        $cats = Categorie::all();
        if (!$cats) {
            return [
                'reply'       => $this->tr($lang, 'no_categories'),
                'items'       => [],
                'links'       => $zone === 'back' ? [['label' => t('cat_title', [], $lang), 'url' => url('back', 'categorie', 'create')]] : [],
                'suggestions' => $this->defaultSuggestions($lang),
            ];
        }

        $items = [];
        foreach (array_slice($cats, 0, 6) as $c) {
            $nb = (int)$c['nb_dons'];
            $labelUnit = $nb > 1 ? t('don_plural', [], $lang) : t('don_singular', [], $lang);
            $items[] = [
                'title'       => $c['nom_cat'],
                'meta'        => ($c['description'] ? mb_strimwidth($c['description'], 0, 75, '…') . ' · ' : '') . $nb . ' ' . $labelUnit,
                'status'      => '',
                'statusLabel' => $nb . ' ' . $labelUnit,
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
        $stats = Don::stats();
        $cats  = Categorie::all();

        $reply = $this->tr($lang, 'stats_summary', [
            'total'     => $stats['total'],
            'qte'       => $stats['total_qte'],
            'accepte'   => $stats['par_statut']['accepte'],
            'attente'   => $stats['par_statut']['en_attente'],
            'distribue' => $stats['par_statut']['distribue'],
            'refuse'    => $stats['par_statut']['refuse'],
            'cats'      => count($cats),
        ]);

        return [
            'reply' => $reply,
            'items' => [],
            'links' => [
                ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                ['label' => t('cat_all', [], $lang), 'url' => url('front', 'categorie')],
            ],
            'suggestions' => $this->defaultSuggestions($lang),
        ];
    }

    private function generalModuleAnswer(string $lang): array
    {
        return [
            'reply' => $this->tr($lang, 'general'),
            'items' => [],
            'links' => [
                ['label' => t('list_don_heading', [], $lang), 'url' => url('front', 'don')],
                ['label' => t('btn_add_don', [], $lang), 'url' => url('front', 'don', 'create')],
            ],
            'suggestions' => $this->defaultSuggestions($lang),
        ];
    }

    private function formatDonItems(array $dons, string $lang): array
    {
        $items = [];
        foreach ($dons as $d) {
            $st   = $d['statut'] ?? 'en_attente';
            $etat = tEtat($d['etat_produit'] ?? 'bon_etat', $lang);
            $urg  = !empty($d['urgent']) ? '[' . mb_strtoupper(t('urgent_badge', [], $lang), 'UTF-8') . '] ' : '';
            $items[] = [
                'title'       => $urg . $d['titre'],
                'meta'        => $d['nom_cat'] . ' · ' . $etat . ' · ' . t('quantity', [], $lang) . ' ' . (int)$d['quantite'] . ' · ' . $d['localisation'],
                'status'      => $st,
                'statusLabel' => tStatut($st, $lang),
                'url'         => url('front', 'categorie', 'show', ['id' => (int)$d['id_cat']]),
            ];
        }
        return $items;
    }

    private function detectStatut(string $norm, string $raw): ?string
    {
        if (str_contains($norm, 'en attente') || str_contains($norm, 'attente')
            || str_contains($norm, 'pending')
            || preg_match('/(قيد الانتظار|في الانتظار|معلق)/u', $raw) === 1) {
            return 'en_attente';
        }
        if (preg_match('/\b(accept\w*|approved)\b/', $norm) === 1
            || preg_match('/(مقبول|مقبولة|تم قبوله)/u', $raw) === 1) {
            return 'accepte';
        }
        if (preg_match('/\b(refus\w*|reject\w*)\b/', $norm) === 1
            || preg_match('/(مرفوض|مرفوضة)/u', $raw) === 1) {
            return 'refuse';
        }
        if (preg_match('/\b(distribu\w*)\b/', $norm) === 1
            || preg_match('/(موزع|موزعة|تم التوزيع)/u', $raw) === 1) {
            return 'distribue';
        }
        return null;
    }

    private function extractKeywords(string $norm, string $raw): array
    {
        $terms = [];

        // Mots arabes ou latins depuis le texte original
        $cleanedRaw = preg_replace('/[^\p{Arabic}\p{L}0-9\s]/u', ' ', mb_strtolower($raw, 'UTF-8')) ?? $raw;
        $rawWords   = preg_split('/\s+/u', trim($cleanedRaw)) ?: [];
        foreach ($rawWords as $rw) {
            if (mb_strlen($rw, 'UTF-8') < 2 || in_array($rw, self::STOP_WORDS, true)) {
                continue;
            }
            if (isset(self::TERM_BRIDGE[$rw])) {
                $terms[] = self::TERM_BRIDGE[$rw];
            }
            if (preg_match('/\p{Arabic}/u', $rw) === 1) {
                $terms[] = $rw;
            }
        }

        // Mots normalisés latins
        $cleaned = preg_replace('/\b(en attente|attente|accept\w*|refus\w*|distribu\w*|pending|approved|reject\w*)\b/', ' ', $norm) ?? $norm;
        $parts   = preg_split('/\s+/', trim($cleaned)) ?: [];
        foreach ($parts as $word) {
            if (mb_strlen($word) < 2 || in_array($word, self::STOP_WORDS, true)) {
                continue;
            }
            if (isset(self::TERM_BRIDGE[$word])) {
                $terms[] = self::TERM_BRIDGE[$word];
            }
            $terms[] = $word;
            if (mb_strlen($word) > 4 && (str_ends_with($word, 's') || str_ends_with($word, 'x'))) {
                $terms[] = mb_substr($word, 0, -1);
            }
        }

        return array_values(array_unique(array_slice($terms, 0, 8)));
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $map = [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ì' => 'i', 'í' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ò' => 'o', 'ó' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
            'ç' => 'c', 'œ' => 'oe', 'æ' => 'ae',
        ];
        $text = strtr($text, $map);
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
                'empty'            => "Posez-moi n'importe quelle question en français, arabe ou anglais sur le module Dons !",
                'greeting'         => "Bonjour ! Je suis l'assistant IA MEDLink du module Dons. Posez-moi vos questions en français, arabe ou anglais : publier un don, chercher un objet, voir les catégories, carte ou statuts.",
                'thanks'           => "Avec plaisir ! Si vous avez d'autres questions sur les dons, je reste à votre écoute.",
                'help'             => "Je peux répondre à toutes vos questions sur le module Dons (en français, arabe et anglais) :\n• Publier, modifier ou supprimer un don (photos, état, badge Urgent)\n• Rechercher un don par objet, catégorie, ville ou proximité sur la carte\n• Suivre les statuts et recevoir les notifications par email\n• Consulter les catégories et les statistiques en direct",
                'account'          => "Aucune authentification ni création de compte n'est demandée dans ce module : vous pouvez consulter et publier des dons librement.",
                'contact'          => "Chaque carte affiche le titre, la description, l'état, la catégorie, la quantité, la localisation et le statut (« Accepté » = validé par l'administrateur). La messagerie directe entre membres n'est pas encore intégrée dans cette version.",
                'photo_rules'      => "Règles du formulaire de don :\n• Titre (150 car. max), Catégorie, État du produit (Neuf, Bon état, Usagé), Quantité (≥ 1), Description, Localisation : obligatoires.\n• Badge Urgent : optionnel (place le don en tête de liste).\n• Galerie photos : jusqu'à 6 images (jpg, png, gif, webp · 2 Mo max chacune).\n• Email : optionnel, pour recevoir un email automatique à chaque changement de statut.",
                'map'              => "La page « Dons » affiche une carte interactive OpenStreetMap avec tous les dons (corail pour les urgents, bleu encre pour les standards). Utilisez « Autour de moi » ou cliquez sur la carte pour filtrer par proximité (5 à 100 km).",
                'notifications'    => "Dès que l'administrateur change le statut d'un don, une notification interne apparaît dans la cloche en haut à droite, et un email automatique est envoyé au donateur s'il a indiqué son adresse email.",
                'urgent_with_list' => "Le badge « Urgent » place un don prioritaire en tête de liste. Voici les dons urgents actuellement ({n}) :",
                'urgent_info'      => "Le badge « Urgent » permet de marquer un don comme prioritaire lors de sa publication : il apparaît automatiquement en tête de liste.",
                'condition_info'   => "Chaque don précise l'état du produit : Neuf, Bon état ou Usagé. Vous pouvez filtrer les dons selon leur état directement dans la barre de recherche.",
                'publish'          => "Pour publier un don :\n1. Cliquez sur « Ajouter un don ».\n2. Remplissez le titre, la catégorie, la quantité, l'état du produit, la description et la localisation (avec aide carte).\n3. Cochez « Urgent » si besoin et ajoutez jusqu'à 6 photos + votre email pour suivi.\n4. Validez : le don passe « En attente » avant validation par l'administrateur.",
                'edit'             => "Pour modifier un don, cliquez sur « Modifier » sur sa carte dans la page Dons. Vous pouvez changer tous les champs ainsi qu'ajouter ou supprimer des photos de la galerie.",
                'delete'           => "Pour supprimer un don, cliquez sur « Supprimer » sur sa carte puis confirmez. Le don et ses photos sont définitivement supprimés.",
                'free'             => "Le module Dons de MEDLink est 100 % gratuit et solidaire : il concerne uniquement le don d'objets et de matériel, sans aucune transaction financière.",
                'statuses'         => "Les 4 statuts d'un don sont :\n• En attente : en cours d'examen par l'administrateur.\n• Accepté : validé.\n• Refusé : non retenu.\n• Distribué : déjà remis à un bénéficiaire.",
                'modules'          => "Sur MEDLink, seul le module « Dons » est actif actuellement. Les autres rubriques (Accueil, Nutrition, Centre mentale, Demande d'assistance, Marketplace, Rendez-vous) sont affichées « À venir ».",
                'admin_info'       => "L'administrateur valide les publications en changeant leur statut (ce qui déclenche les notifications et emails automatiques) et gère les catégories.",
                'no_categories'    => "Aucune catégorie n'est encore enregistrée.",
                'categories_count' => "Il y a actuellement {n} catégorie(s) disponible(s) :",
                'stats_summary'    => "Bilan actuel du module Dons :\n• Total : {total} don(s) ({qte} unités)\n• Acceptés : {accepte}\n• En attente : {attente}\n• Distribués : {distribue}\n• Refusés : {refuse}\n• Catégories : {cats}",
                'by_status_found'  => "Voici les dons avec le statut « {status} » :",
                'by_status_empty'  => "Aucun don n'a actuellement le statut « {status} ».",
                'no_dons_yet'      => "Aucun don n'est enregistré pour le moment.",
                'latest_dons'      => "Voici les {n} dernier(s) don(s) :",
                'search_found'     => "J'ai trouvé {n} don(s) correspondant à votre recherche :",
                'cat_match'        => "Je n'ai pas trouvé de don direct, mais ces catégories correspondent à votre recherche :",
                'search_none'      => "Je n'ai trouvé aucun don correspondant à « {query} » pour le moment. Essayez un autre mot-clé (objet, ville, catégorie) ou consultez la liste complète.",
                'general'          => "Je suis l'assistant du module Dons de MEDLink. Demandez-moi comment publier/modifier/supprimer un don, chercher un objet ou une ville, voir les catégories, la carte de proximité, les statuts ou les statistiques.",
                'db_offline'       => "La base de données « gestion_dons » est temporairement inaccessible. Je peux toutefois répondre à vos questions générales sur le module.",
            ],
            'en' => [
                'empty'            => "Ask me anything in English, French, or Arabic about the Donations module!",
                'greeting'         => "Hello! I am the MEDLink AI assistant for the Donations module. Ask me anything in English, French, or Arabic: how to publish a donation, search items, view categories, map, or statuses.",
                'thanks'           => "You're welcome! Feel free to ask if you have any other questions about donations.",
                'help'             => "I can answer any question about the MEDLink Donations module (in English, French, and Arabic):\n• Publish, edit, or delete a donation (multi-photo gallery, condition, Urgent badge)\n• Search donations by item, category, city, or proximity on the map\n• Track statuses and automatic email notifications\n• View live categories and statistics",
                'account'          => "No account or login is required in this module: you can browse and publish donations freely.",
                'contact'          => "Each card displays the title, description, condition, category, quantity, location, and status (« Accepted » means approved by the administrator). Direct in-app messaging is not included yet in this version.",
                'photo_rules'      => "Donation form rules:\n• Title (max 150 chars), Category, Item condition (New, Good condition, Used), Quantity (≥ 1), Description, Location: required.\n• Urgent badge: optional (pins your donation at the top).\n• Photo gallery: up to 6 images (jpg, png, gif, webp · 2 MB max each).\n• Email: optional, to receive automatic status update emails.",
                'map'              => "The Donations page features an interactive OpenStreetMap showing all donations (coral for urgent, navy for standard). Use « Near me » or click on the map to filter within 5–100 km.",
                'notifications'    => "Whenever the administrator updates a donation's status, an internal notification appears in the top bell menu and an automatic email is sent to the donor if they provided an email address.",
                'urgent_with_list' => "The « Urgent » badge puts priority donations at the top of the list. Here are the current urgent donations ({n}):",
                'urgent_info'      => "The « Urgent » badge marks a donation as high priority when publishing so it automatically appears at the top of the list.",
                'condition_info'   => "Each donation specifies its product condition: New, Good condition, or Used. You can filter by condition in the search bar.",
                'publish'          => "To publish a donation:\n1. Click « Add a Donation ».\n2. Fill in the title, category, quantity, product condition, description, and location (with map helper).\n3. Optionally check « Urgent », attach up to 6 photos, and enter your email for tracking.\n4. Submit: it starts as « Pending » until reviewed by the administrator.",
                'edit'             => "To edit a donation, click « Edit » on its card on the Donations page. You can update fields and add or remove gallery photos.",
                'delete'           => "To delete a donation, click « Delete » on its card and confirm. The donation and all its photos are permanently removed.",
                'free'             => "The MEDLink Donations module is 100% free and solidarity-based: it is strictly for donating physical items/equipment, with no financial transactions.",
                'statuses'         => "The 4 donation statuses are:\n• Pending: awaiting review by the administrator.\n• Accepted: approved.\n• Rejected: not retained during review.\n• Distributed: already given to a beneficiary.",
                'modules'          => "On MEDLink, only the « Donations » module is active right now. Other menu items (Home, Nutrition, Mental Health, Assistance Request, Marketplace, Appointments) are marked « Coming soon ».",
                'admin_info'       => "The administrator reviews donations, updates their status (triggering automatic notifications and emails), and manages categories.",
                'no_categories'    => "No categories are registered yet.",
                'categories_count' => "There are currently {n} available categories:",
                'stats_summary'    => "Current Donations statistics:\n• Total: {total} donation(s) ({qte} items)\n• Accepted: {accepte}\n• Pending: {attente}\n• Distributed: {distribue}\n• Rejected: {refuse}\n• Categories: {cats}",
                'by_status_found'  => "Here are the donations with status « {status} »:",
                'by_status_empty'  => "There are currently no donations with status « {status} ».",
                'no_dons_yet'      => "No donations are registered yet.",
                'latest_dons'      => "Here are the latest {n} donation(s):",
                'search_found'     => "I found {n} donation(s) matching your search:",
                'cat_match'        => "No direct donation matched, but these categories relate to your search:",
                'search_none'      => "Sorry, I couldn't find any donation matching « {query} ». Try another keyword (item name, city, or category) or browse the full list.",
                'general'          => "I am the MEDLink Donations assistant. Ask me how to publish, edit, or delete a donation, search by item or city, view categories, use the proximity map, check statuses, or view statistics.",
                'db_offline'       => "The database « gestion_dons » is temporarily unreachable. I can still answer general questions about how the module works.",
            ],
            'ar' => [
                'empty'            => "اسألني أي سؤال بالعربية أو الفرنسية أو الإنجليزية حول وحدة التبرعات!",
                'greeting'         => "مرحباً! أنا المساعد الذكي لـ MEDLink الخاص بوحدة التبرعات. اسألني بالعربية أو الفرنسية أو الإنجليزية عن نشر تبرع، البحث عن غرض، الفئات، الخريطة أو الحالات.",
                'thanks'           => "على الرحب والسعة! إذا كان لديك أي سؤال آخر حول التبرعات فأنا هنا لمساعدتك.",
                'help'             => "يمكنني الإجابة عن جميع أسئلتك حول وحدة التبرعات (بالعربية والفرنسية والإنجليزية):\n• نشر أو تعديل أو حذف تبرع (معرض صور، حالة المنتج، شارة عاجل)\n• البحث عن تبرع حسب الغرض أو الفئة أو المدينة أو القرب على الخريطة\n• متابعة الحالات والإشعارات التلقائية عبر البريد الإلكتروني\n• عرض الفئات والإحصائيات مباشرة",
                'account'          => "لا يتطلب هذا القسم إنشاء حساب أو تسجيل دخول حالياً: يمكنك تصفح التبرعات ونشرها مباشرة.",
                'contact'          => "تعرض كل بطاقة العنوان، الوصف، حالة المنتج، الفئة، الكمية، الموقع والحالة (« مقبول » تعني تمت الموافقة من المشرف). المراسلة المباشرة غير مدمجة بعد في هذه النسخة.",
                'photo_rules'      => "شروط استمارة التبرع:\n• العنوان (150 حرفاً كحد أقصى)، الفئة، حالة المنتج (جديد، حالة جيدة، مستعمل)، الكمية (≥ 1)، الوصف، الموقع: إجبارية.\n• شارة عاجل: اختيارية (تضع التبرع في أول القائمة).\n• معرض الصور: حتى 6 صور (jpg, png, gif, webp · بحد أقصى 2 ميغابايت لكل صورة).\n• البريد الإلكتروني: اختياري لتلقي إشعار تلقائي عند تغيّر الحالة.",
                'map'              => "تعرض صفحة التبرعات خريطة تفاعلية (OpenStreetMap) لجميع التبرعات (اللون المرجاني للعاجل والأزرق الداكن للعادي). يمكنك استخدام « بالقرب مني » أو النقر على الخريطة للتصفية حسب المسافة (من 5 إلى 100 كم).",
                'notifications'    => "عند قيام المشرف بتغيير حالة التبرع، يظهر إشعار داخلي في جرس الإشعارات بالأعلى ويُرسل بريد إلكتروني تلقائياً إلى المتبرع إذا أدخل بريده.",
                'urgent_with_list' => "تضع شارة « عاجل » التبرع في مقدمة القائمة. إليك التبرعات العاجلة حالياً ({n}):",
                'urgent_info'      => "تتيح شارة « عاجل » تمييز التبرع كأولوية عند النشر ليظهر تلقائياً في أعلى القائمة.",
                'condition_info'   => "يحدد كل تبرع حالة المنتج: جديد، حالة جيدة، أو مستعمل. يمكنك التصفية حسب الحالة مباشرة من شريط البحث.",
                'publish'          => "لنشر تبرع جديد:\n1. اضغط على « إضافة تبرع ».\n2. املأ العنوان، الفئة، الكمية، حالة المنتج، الوصف والموقع (مع مساعد الخريطة).\n3. فعّل « عاجل » إذا لزم الأمر، وأضف حتى 6 صور وبريدك الإلكتروني للمتابعة.\n4. اضغط نشر: سيأخذ حالة « قيد الانتظار » حتى مراجعة المشرف.",
                'edit'             => "لتعديل تبرع، اضغط على زر « تعديل » في بطاقته بصفحة التبرعات. يمكنك تحديث البيانات وإضافة أو حذف صور من المعرض.",
                'delete'           => "لحذف تبرع، اضغط على « حذف » في بطاقته ثم أكّد العملية. يتم حذف التبرع وصوره نهائياً.",
                'free'             => "وحدة التبرعات في MEDLink مجانية 100% وتضامنية: وهي مخصصة للتبرع بالأغراض والمعدات فقط دون أي معاملات مالية.",
                'statuses'         => "حالات التبرع الأربع هي:\n• قيد الانتظار: قيد المراجعة من طرف المشرف.\n• مقبول: تمت الموافقة عليه.\n• مرفوض: لم يتم قبوله في المراجعة.\n• تم التوزيع: تم تسليمه لمستفيد.",
                'modules'          => "في منصة MEDLink، قسم « التبرعات » هو النشط حالياً، بينما باقي الأقسام (الرئيسية، التغذية، الصحة النفسية، طلب المساعدة، السوق، المواعيد) معروضة كـ « قريباً ».",
                'admin_info'       => "يقوم المشرف بمراجعة التبرعات وتغيير حالتها (مما يُرسل الإشعارات والبريد تلقائياً) وإدارة الفئات.",
                'no_categories'    => "لا توجد فئات مسجلة حالياً.",
                'categories_count' => "يوجد حالياً {n} فئة متاحة:",
                'stats_summary'    => "ملخص إحصائيات التبرعات:\n• المجموع: {total} تبرع ({qte} قطعة)\n• المقبولة: {accepte}\n• قيد الانتظار: {attente}\n• الموزعة: {distribue}\n• المرفوضة: {refuse}\n• الفئات: {cats}",
                'by_status_found'  => "إليك التبرعات التي حالتها « {status} »:",
                'by_status_empty'  => "لا توجد حالياً تبرعات بحالة « {status} ».",
                'no_dons_yet'      => "لا توجد تبرعات مسجلة حالياً.",
                'latest_dons'      => "إليك آخر {n} تبرع(ات):",
                'search_found'     => "وجدت {n} تبرع(ات) مطابقة لبحثك:",
                'cat_match'        => "لم أجد تبرعاً مباشراً، لكن هذه الفئات تطابق بحثك:",
                'search_none'      => "عذراً، لم أجد تبرعاً مطابقاً لـ « {query} » حالياً. جرّب كلمة مفتاحية أخرى (اسم الغرض، المدينة أو الفئة).",
                'general'          => "أنا مساعد وحدة التبرعات في MEDLink. يمكنك سؤالي عن كيفية نشر أو تعديل أو حذف تبرع، البحث عن غرض أو مدينة، عرض الفئات، خريطة القرب، الحالات أو الإحصائيات.",
                'db_offline'       => "قاعدة البيانات « gestion_dons » غير متاحة مؤقتاً، لكن يمكنني الإجابة عن أسئلتك العامة حول كيفية استخدام الوحدة.",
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
