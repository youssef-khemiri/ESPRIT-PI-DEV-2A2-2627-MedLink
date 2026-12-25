<?php
class ChatAssistant {
    private $db = null;

    public function __construct() {
        try {
            $this->db = Database::get();
        } catch (Throwable $e) {
            $this->db = null;
        }
    }

    public function reply(string $message, array $history = []): array {
        $message = trim($message);
        if ($message === '') {
            return [
                'reply' => "Bonjour ! Posez-moi votre question concernant vos dossiers patients, vos demandes d'assistance ou la localisation sur la carte.",
                'links' => [],
                'suggestions' => $this->defaultSuggestions(),
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        $stats = $this->getStats();
        $apiKey = $this->resolveApiKey();

        if ($apiKey !== '' && function_exists('curl_init')) {
            $aiReply = $this->callExternalAi($message, $history, $stats, $apiKey);
            if ($aiReply !== null) {
                $localMeta = $this->buildLocalResponse($message, $stats);
                return [
                    'reply' => $aiReply,
                    'links' => $localMeta['links'],
                    'suggestions' => $localMeta['suggestions'],
                    'urgent' => $localMeta['urgent'],
                    'mode' => strtolower((string)AI_PROVIDER),
                ];
            }
        }

        return $this->buildLocalResponse($message, $stats);
    }

    private function resolveApiKey(): string {
        $configured = defined('AI_API_KEY') ? trim((string)AI_API_KEY) : '';
        if ($configured !== '') {
            return $configured;
        }
        $provider = defined('AI_PROVIDER') ? strtolower((string)AI_PROVIDER) : 'gemini';
        $envName = $provider === 'openai' ? 'OPENAI_API_KEY' : 'GEMINI_API_KEY';
        $env = getenv($envName);
        return is_string($env) ? trim($env) : '';
    }

    private function getStats(): array {
        $stats = [
            'patients' => 0,
            'demandes' => 0,
            'en_attente' => 0,
            'en_cours' => 0,
            'traitee' => 0,
            'refusee' => 0,
            'available' => false,
        ];
        if (!$this->db) {
            return $stats;
        }
        try {
            $stats['patients'] = (int)$this->db->query('SELECT COUNT(*) FROM PATIENT')->fetchColumn();
            $stats['demandes'] = (int)$this->db->query('SELECT COUNT(*) FROM DEMANDE_ASSISTANCE')->fetchColumn();
            $rows = $this->db->query('SELECT statut, COUNT(*) AS total FROM DEMANDE_ASSISTANCE GROUP BY statut')->fetchAll();
            foreach ($rows as $row) {
                if ($row['statut'] === 'En attente') $stats['en_attente'] = (int)$row['total'];
                elseif ($row['statut'] === 'En cours') $stats['en_cours'] = (int)$row['total'];
                elseif ($row['statut'] === 'Traitée') $stats['traitee'] = (int)$row['total'];
                elseif ($row['statut'] === 'Refusée') $stats['refusee'] = (int)$row['total'];
            }
            $stats['available'] = true;
        } catch (Throwable $e) {
            $stats['available'] = false;
        }
        return $stats;
    }

    private function findDemandeById(int $id): ?array {
        if (!$this->db || $id <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT d.iddemande, d.type_assistance, d.localisation, d.date_demande, d.priorite, d.statut, p.prenom, p.nom
                 FROM DEMANDE_ASSISTANCE d
                 JOIN PATIENT p ON p.idpatient = d.idpatient
                 WHERE d.iddemande = ?'
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function normalize(string $text): string {
        $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
        $map = [
            'à'=>'a','â'=>'a','ä'=>'a','á'=>'a',
            'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
            'î'=>'i','ï'=>'i','í'=>'i',
            'ô'=>'o','ö'=>'o','ó'=>'o',
            'ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u',
            'ç'=>'c','œ'=>'oe'
        ];
        $text = strtr($text, $map);
        $text = preg_replace('/[^\p{L}\p{N}\s#]/u', ' ', $text);
        return trim((string)preg_replace('/\s+/', ' ', $text));
    }

    private function hasAny(string $text, array $keywords): bool {
        foreach ($keywords as $kw) {
            if (strpos($text, $kw) !== false) {
                return true;
            }
        }
        return false;
    }

    private function hasWord(string $text, array $words): bool {
        foreach ($words as $w) {
            if (preg_match('/(?:^|\s)' . preg_quote($w, '/') . '(?:\s|$)/u', $text)) {
                return true;
            }
        }
        return false;
    }

    private function link(string $label, string $query = ''): array {
        $url = BASE_URL . '/index.php' . ($query !== '' ? '?' . $query : '');
        return ['label' => $label, 'url' => $url];
    }

    private function defaultSuggestions(): array {
        return [
            'Aide à créer ma demande',
            'Quel type d\'assistance choisir ?',
            'Ajouter un patient',
            'C\'est une urgence',
        ];
    }

    private function recommendTypeFromNeed(string $text, bool $isUrgentMention): ?array {
        $prio = $isUrgentMention ? 'Élevé' : ($this->hasAny($text, ['rapide', 'aujourd hui', 'demain', 'bientot', 'important', 'souffre', 'douleur']) ? 'Moyen' : 'Faible');

        if ($this->hasAny($text, ['ambulance', 'transport', 'deplacer', 'hopital', 'clinique', 'voiture', 'trajet', 'emmener', 'transfert'])) {
            return [
                'type' => 'Transport',
                'prio' => $prio,
                'reason' => "Ce type est adapté pour un déplacement médicalisé ou un trajet vers un établissement de soins.",
            ];
        }
        if ($this->hasAny($text, ['domicile', 'maison', 'agee', 'age', 'handicap', 'menage', 'repas', 'toilette', 'garde', 'fauteuil', 'mobilite'])) {
            return [
                'type' => 'Aide à domicile',
                'prio' => $prio,
                'reason' => "Ce type convient pour une prise en charge quotidienne à domicile (personne âgée, mobilité réduite, aide aux gestes du quotidien).",
            ];
        }
        if ($this->hasAny($text, ['medecin', 'docteur', 'infirmier', 'soin', 'soins', 'fievre', 'malade', 'medicament', 'piqure', 'pansement', 'medical', 'tension', 'diabete', 'blessure', 'mal'])) {
            return [
                'type' => 'Assistance médicale',
                'prio' => $prio,
                'reason' => "Ce type est idéal pour des soins infirmiers, un avis médical ou une intervention de santé.",
            ];
        }
        if ($this->hasAny($text, ['accompagner', 'accompagnement', 'rendez vous', 'visite', 'soutien', 'demarche', 'sortie']) || $this->hasWord($text, ['rdv'])) {
            return [
                'type' => 'Accompagnement',
                'prio' => $prio,
                'reason' => "Ce type permet de demander la présence d'un accompagnant pour un rendez-vous médical ou une démarche.",
            ];
        }
        return null;
    }

    private function buildLocalResponse(string $rawMessage, array $stats): array {
        $text = $this->normalize($rawMessage);

        // 1. Urgence médicale critique
        $criticalSymptoms = [
            'douleur poitrine', 'mal poitrine', 'thoracique', 'infarctus', 'avc', 'inconscient',
            'evanoui', 'etouffe', 'respire plus', 'detresse respiratoire', 'hemorragie', 'saigne beaucoup',
            'accident grave', 'arret cardiaque', 'urgence vitale', 'convulsion', 'ambulance urgente'
        ];
        $isUrgentMention = $this->hasAny($text, $criticalSymptoms) || $this->hasAny($text, ['urgence', 'urgent', 'grave', 'vite', 'secours', 'samu']);

        if ($this->hasAny($text, $criticalSymptoms)) {
            $links = $stats['patients'] > 0 || !$stats['available']
                ? [$this->link('Créer une demande URGENTE', 'entity=demande&action=create')]
                : [
                    $this->link('1. Ajouter un patient', 'entity=patient&action=create'),
                    $this->link('2. Créer une demande', 'entity=demande&action=create'),
                ];
            return [
                'reply' => "Attention : si la situation présente un danger vital immédiat, appelez tout de suite les secours (SAMU : 190, Protection Civile : 198, ou 112 / urgences les plus proches).\n\nVous pouvez ensuite enregistrer une demande sur MediCare en choisissant la priorité « Urgence » et en indiquant votre localisation précise sur la carte.",
                'links' => $links,
                'suggestions' => ['Comment utiliser la carte ?', 'Ajouter un patient', 'Suivre mes demandes'],
                'urgent' => true,
                'mode' => 'local',
            ];
        }

        // 1.5. Présence / Salutations / Conversation naturelle (FR + Darija tunisienne)
        if ($this->hasWord($text, ['winek', 'winik', 'allo']) || $this->hasAny($text, ['t es ou', 'tu es ou', 'es tu la', 't es la', 'tes la', 'ya quelqu un', 'y a quelqu un', 'quelqu un la', 'tu reponds', 'toujours la'])) {
            return [
                'reply' => "Je suis là ! 😊 Comment puis-je vous aider sur le portail MEDLINK aujourd'hui ?",
                'links' => [
                    $this->link('Créer une demande', 'entity=demande&action=create'),
                    $this->link('Voir mes demandes', 'entity=demande'),
                ],
                'suggestions' => $this->defaultSuggestions(),
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasWord($text, ['cv', 'cava', 'labes', 'kifek']) || $this->hasAny($text, ['ca va', 'comment ca va', 'comment vas tu', 'chnowa ahwelek', 'achnoua ahwelek', 'hmd', 'hamdoulah'])) {
            return [
                'reply' => "Ça va très bien, merci ! 😊 Je suis opérationnel 24/7 pour vous guider sur tout le site MEDLINK (patients, demandes, carte, notifications, mode senior, modules...). Que voulez-vous faire ?",
                'links' => [],
                'suggestions' => $this->defaultSuggestions(),
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        // 2. Recherche d'une demande précise par numéro (#12, demande 12, n° 12)
        if (preg_match('/(?:#|demande\s*(?:n|no|num|numero)?\s*)(\d+)/i', $text, $m)) {
            $id = (int)$m[1];
            $demande = $this->findDemandeById($id);
            if ($demande) {
                return [
                    'reply' => sprintf(
                        "Demande #%d (%s %s) :\n• Type : %s\n• Date : %s\n• Priorité : %s\n• Statut actuel : %s\n• Localisation : %s",
                        $demande['iddemande'],
                        $demande['prenom'],
                        $demande['nom'],
                        $demande['type_assistance'],
                        $demande['date_demande'],
                        $demande['priorite'],
                        $demande['statut'],
                        $demande['localisation']
                    ),
                    'links' => [
                        $this->link('Voir la fiche #' . $id, 'entity=demande&action=show&id=' . $id),
                        $this->link('Toutes mes demandes', 'entity=demande'),
                    ],
                    'suggestions' => ['Modifier une demande', 'Créer une nouvelle demande'],
                    'urgent' => $demande['priorite'] === 'Urgence',
                    'mode' => 'local',
                ];
            }
            return [
                'reply' => "Je n'ai trouvé aucune demande avec le numéro #$id. Vous pouvez consulter la liste complète de vos demandes pour vérifier l'identifiant.",
                'links' => [$this->link('Voir mes demandes', 'entity=demande')],
                'suggestions' => ['Créer une demande', 'Voir mes patients'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        // 2.5. Guidage étape par étape pour la création d'une demande
        if ($this->hasAny($text, ['etape 1', 'choisir le patient', 'choisir patient', 'pas de patient'])) {
            $needPatient = ($stats['available'] && $stats['patients'] === 0);
            return [
                'reply' => ($needPatient ? "⚠️ Vous n'avez pas encore de patient enregistré. Commencez par créer sa fiche !\n\n" : '')
                    . "🧭 Étape 1/5 — Sélectionner le patient :\nDans le formulaire « Créer une demande », cliquez sur la carte du patient concerné. S'il n'apparaît pas encore, ajoutez-le d'abord via « Ajouter un patient » (Nom, Prénom, Date de naissance, Téléphone 8 chiffres, Contact d'urgence 8 chiffres, Adresse).",
                'links' => $needPatient
                    ? [$this->link('Ajouter un patient d\'abord', 'entity=patient&action=create')]
                    : [$this->link('Ouvrir le formulaire de demande', 'entity=demande&action=create'), $this->link('Ajouter un nouveau patient', 'entity=patient&action=create')],
                'suggestions' => ['Étape 2 : Type d\'assistance', 'Étape 3 : Priorité & Description', 'Étape 4 : Utiliser la carte'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['etape 2', 'quel type choisir', 'quel type d assistance', 'types d assistance'])) {
            return [
                'reply' => "🧭 Étape 2/5 — Choisir le type d'assistance :\n• Assistance médicale : soins, médecin, infirmier, fièvre, médicaments.\n• Transport : ambulance ou déplacement vers un hôpital/clinique.\n• Aide à domicile : aide quotidienne à la maison (personne âgée, mobilité réduite).\n• Accompagnement : présence pour un rendez-vous ou une démarche.\n• Autre : tout autre besoin particulier.\n\n💡 Décrivez-moi votre situation et je vous recommanderai le type exact !",
                'links' => [$this->link('Ouvrir le formulaire de demande', 'entity=demande&action=create')],
                'suggestions' => ['Étape 3 : Priorité & Description', 'Étape 4 : Utiliser la carte', 'Étape 5 : Pièce jointe'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['etape 3', 'quelle priorite', 'priorite choisir', 'description'])) {
            return [
                'reply' => "🧭 Étape 3/5 — Date, Priorité & Description :\n• Date : laissez la date du jour ou choisissez la date souhaitée.\n• Priorité : « Faible » (demande planifiée), « Moyen » (besoin sous 24-48h), « Élevé » (situation urgente — en cas de danger vital, appelez le 190/198).\n• Description : résumez clairement le besoin, les symptômes ou contraintes d'accès.",
                'links' => [$this->link('Ouvrir le formulaire de demande', 'entity=demande&action=create')],
                'suggestions' => ['Étape 4 : Utiliser la carte', 'Étape 5 : Pièce jointe'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['etape 5', 'piece jointe', 'ordonnance', 'joindre un document', 'envoyer la demande'])) {
            return [
                'reply' => "🧭 Étape 5/5 — Pièce jointe (optionnel) & Envoi :\nVous pouvez joindre une ordonnance, un compte-rendu ou une photo (PDF, JPG, PNG, WEBP, DOC/DOCX) pour aider l'équipe MediCare.\n\nCliquez ensuite sur « Envoyer la demande » : elle apparaîtra aussitôt dans « Voir mes demandes » et vous recevrez des notifications en direct !",
                'links' => [$this->link('Ouvrir le formulaire de demande', 'entity=demande&action=create')],
                'suggestions' => ['Voir mes demandes', 'Étape 1 : Choisir le patient'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['aide a creer', 'guide moi', 'guider', 'etape par etape', 'pas a pas', 'comment faire une demande'])) {
            return [
                'reply' => "Je vais vous guider pas à pas pour créer votre demande d'assistance ! 🧭\n\nDites-moi en une phrase de quoi le patient a besoin (ex : « transport vers l'hôpital », « soins infirmiers à domicile », « fièvre ») et je vous proposerai le type d'assistance adapté avec pré-remplissage automatique.\n\nOu consultez directement chaque étape ci-dessous :",
                'links' => [$this->link('Ouvrir le formulaire de demande', 'entity=demande&action=create')],
                'suggestions' => ['Étape 1 : Choisir le patient', 'Étape 2 : Type d\'assistance', 'Étape 3 : Priorité & Description', 'Étape 4 : Utiliser la carte'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        // 3. Recommandation intelligente du type d'assistance selon le besoin + lien de pré-remplissage
        $recommended = $this->recommendTypeFromNeed($text, $isUrgentMention);
        if ($recommended !== null) {
            $prefillQuery = 'entity=demande&action=create&type=' . rawurlencode($recommended['type'])
                . '&prio=' . rawurlencode($recommended['prio'])
                . '&desc=' . rawurlencode($rawMessage);
            $links = $stats['available'] && $stats['patients'] === 0
                ? [
                    $this->link('1. Ajouter un patient', 'entity=patient&action=create'),
                    $this->link('2. Pré-remplir (' . $recommended['type'] . ')', $prefillQuery),
                ]
                : [
                    $this->link('📝 Pré-remplir : ' . $recommended['type'], $prefillQuery),
                ];

            return [
                'reply' => sprintf(
                    "D'après votre besoin, je vous recommande :\n• Type d'assistance : « %s »\n• Priorité conseillée : « %s »\n\n%s\n\n🧭 Pour finaliser :\n1. Cliquez sur le bouton ci-dessous pour pré-remplir le formulaire.\n2. Sélectionnez le patient et placez le marqueur sur la carte.\n3. Cliquez sur « Envoyer la demande ».",
                    $recommended['type'],
                    $recommended['prio'],
                    $recommended['reason']
                ),
                'links' => $links,
                'suggestions' => ['Étape 1 : Choisir le patient', 'Étape 4 : Utiliser la carte', 'Étape 5 : Pièce jointe'],
                'urgent' => $recommended['prio'] === 'Élevé',
                'mode' => 'local',
            ];
        }

        // 4. Carte / géolocalisation
        if ($this->hasAny($text, ['carte', 'map', 'localisation', 'adresse', 'gps', 'position', 'nominatim', 'marqueur'])) {
            return [
                'reply' => "Dans le formulaire « Créer une demande », vous avez 3 façons de renseigner la localisation :\n1. Taper une adresse puis cliquer sur « Chercher ».\n2. Cliquer sur « Ma position » (autorisez le GPS du navigateur).\n3. Cliquer directement sur la carte pour placer le marqueur.",
                'links' => [$this->link('Ouvrir le formulaire de demande', 'entity=demande&action=create')],
                'suggestions' => ['Types d\'assistance disponibles', 'Ajouter un patient'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        // 5. Patient (création, téléphone 8 chiffres, modification, suppression)
        if ($this->hasAny($text, ['patient', 'dossier', 'telephone', 'tel', 'contact urgence', 'naissance', '8 chiffres', 'identifiant', 'idpatient'])) {
            $countNote = $stats['available']
                ? sprintf("\n\nActuellement, %d patient(s) sont enregistrés dans le système.", $stats['patients'])
                : '';
            return [
                'reply' => "Pour enregistrer un patient :\n• Renseignez Nom, Prénom, Date de naissance et Adresse.\n• Le Téléphone et le Contact d'urgence doivent contenir exactement 8 chiffres (sans espaces ni lettres).\n• L'identifiant patient est généré automatiquement.\n\nAttention : supprimer un patient supprime aussi ses demandes liées." . $countNote,
                'links' => [
                    $this->link('Ajouter un patient', 'entity=patient&action=create'),
                    $this->link('Voir mes patients', 'entity=patient'),
                ],
                'suggestions' => ['Comment créer une demande ?', 'Voir mes demandes'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        // 6. Suivi / Statuts des demandes
        if ($this->hasAny($text, ['statut', 'suivi', 'suivre', 'etat', 'ou en est', 'attente', 'traitee', 'refusee', 'mes demandes', 'liste'])) {
            $summary = $stats['available']
                ? sprintf(
                    "\n\nRésumé actuel : %d demande(s) au total (%d en attente, %d en cours, %d traitée(s), %d refusée(s)).",
                    $stats['demandes'],
                    $stats['en_attente'],
                    $stats['en_cours'],
                    $stats['traitee'],
                    $stats['refusee']
                )
                : '';
            return [
                'reply' => "Vous pouvez suivre l'avancement de vos demandes dans « Voir mes demandes ». Les statuts possibles sont :\n• En attente : demande reçue, en attente de validation.\n• En cours : prise en charge démarrée par l'équipe.\n• Traitée : assistance effectuée.\n• Refusée : demande non retenue.\n\nAstuce : vous pouvez me demander « statut #1 » avec le numéro d'une demande." . $summary,
                'links' => [$this->link('Voir mes demandes', 'entity=demande')],
                'suggestions' => ['Créer une demande', 'Modifier une demande'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        // 7. Créer / modifier / supprimer une demande
        if ($this->hasAny($text, ['demande', 'creer', 'nouvelle', 'modifier', 'supprimer', 'priorite', 'type'])) {
            $prereq = ($stats['available'] && $stats['patients'] === 0)
                ? "⚠️ Aucun patient n'est enregistré pour le moment : vous devez d'abord créer un patient avant d'envoyer une demande.\n\n"
                : '';
            return [
                'reply' => $prereq . "Pour créer une demande d'assistance :\n1. Choisissez le patient concerné.\n2. Sélectionnez le type (Assistance médicale, Transport, Aide à domicile, Accompagnement ou Autre).\n3. Décrivez votre besoin et indiquez la localisation sur la carte.\n4. Choisissez la priorité (Urgence ou Non urgence) puis envoyez.\n\nVous pouvez aussi modifier ou supprimer une demande depuis « Voir mes demandes ».",
                'links' => $stats['available'] && $stats['patients'] === 0
                    ? [$this->link('1. Ajouter un patient', 'entity=patient&action=create'), $this->link('2. Créer une demande', 'entity=demande&action=create')]
                    : [$this->link('Créer une demande', 'entity=demande&action=create'), $this->link('Voir mes demandes', 'entity=demande')],
                'suggestions' => ['Comment utiliser la carte ?', 'Quels sont les statuts ?'],
                'urgent' => $isUrgentMention,
                'mode' => 'local',
            ];
        }

        // 8. Urgence générale (sans symptôme critique listé plus haut)
        if ($isUrgentMention) {
            return [
                'reply' => "Pour une situation urgente :\n• Urgence vitale : appelez immédiatement le 190 (SAMU), le 198 (Protection Civile) ou le 112.\n• Sur MediCare : créez une demande en sélectionnant la priorité « Urgence » et précisez votre position sur la carte pour accélérer la prise en charge.",
                'links' => [$this->link('Créer une demande urgente', 'entity=demande&action=create')],
                'suggestions' => ['Ajouter un patient', 'Suivre mes demandes'],
                'urgent' => true,
                'mode' => 'local',
            ];
        }

        // 8.5. Fonctionnalités globales du site (Modules, Langues, Mode senior, Notifications, Messages, PDF, Back Office, Contact, Stats)
        if ($this->hasAny($text, ['mode senior', 'grand texte', 'taille texte', 'lisibilite', 'malvoyant', 'lunettes']) || $this->hasWord($text, ['senior'])) {
            return [
                'reply' => "Le « Mode senior » améliore la lisibilité (textes plus grands et contrastes renforcés) sur tout le site.\n\nPour l'activer ou le désactiver, cliquez sur le bouton « 👓 Mode senior » en haut à droite de la barre de navigation. Votre choix est mémorisé automatiquement.",
                'links' => [$this->link('Accueil', '')],
                'suggestions' => ['Changer la langue', 'Comment créer une demande ?'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['langue', 'langues', 'changer de langue', 'traduire', 'arabe', 'francais', 'anglais']) || $this->hasWord($text, ['fr', 'ar', 'en', 'rtl'])) {
            return [
                'reply' => "Le portail MEDLINK est disponible en 3 langues : Français (FR), Arabe (AR avec affichage RTL) et Anglais (EN).\n\nUtilisez le sélecteur « FR | AR | EN » situé tout en haut à droite de l'en-tête pour changer de langue à tout moment.",
                'links' => [$this->link('Accueil', '')],
                'suggestions' => ['Activer le Mode senior', 'Modules MEDLINK'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['notification', 'notifications', 'notif', 'cloche', 'historique', 'marquer comme lu', 'non lu'])) {
            return [
                'reply' => "Le centre de notifications vous informe en temps réel dès qu'une demande est acceptée, change de statut ou reçoit un message de l'administration.\n\n• La cloche en haut à droite affiche le nombre de notifications non lues.\n• L'onglet « Notifications » permet de filtrer (Non lues, Acceptées, Messages, Statuts) et de tout marquer comme lu.",
                'links' => [$this->link('Ouvrir mes notifications', 'entity=notification')],
                'suggestions' => ['Voir mes demandes', 'Contacter l\'administration'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['message', 'messages', 'discussion', 'discuter', 'contacter admin', 'reponse admin', 'equipe medicare', 'ecrire a l admin'])) {
            return [
                'reply' => "Pour échanger des messages avec l'équipe MediCare au sujet d'une demande :\n1. Allez dans « Voir mes demandes ».\n2. Cliquez sur « Détails » sur la demande concernée.\n3. Utilisez l'espace de messagerie en bas de la fiche pour envoyer ou lire les réponses de l'administration.",
                'links' => [$this->link('Voir mes demandes', 'entity=demande')],
                'suggestions' => ['Voir mes notifications', 'Statuts des demandes'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['pdf', 'exporter', 'rapport', 'telecharger', 'imprimer'])) {
            return [
                'reply' => "Vous pouvez exporter ou télécharger un rapport PDF de vos demandes depuis la page « Voir mes demandes » (boutons « Exporter PDF » / « Télécharger rapport ») ou directement depuis la fiche détaillée d'une demande.",
                'links' => [$this->link('Voir mes demandes', 'entity=demande')],
                'suggestions' => ['Créer une demande', 'Voir mes patients'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['module', 'modules', 'nutrition', 'sante mentale', 'mental', 'dons', 'marketplace', 'boutique']) || $this->hasWord($text, ['rdv', 'don'])) {
            return [
                'reply' => "MEDLINK regroupe plusieurs modules médicaux accessibles depuis le menu « Modules MEDLINK » en haut :\n• Assistance : actif et complet (patients, demandes géolocalisées, suivi, notifications, assistant IA).\n• Nutrition, Santé mentale, Dons, Rendez-vous et Marketplace : en cours de préparation (« À venir »).",
                'links' => [
                    $this->link('Accueil Assistance', ''),
                    $this->link('Créer une demande', 'entity=demande&action=create'),
                ],
                'suggestions' => ['Comment créer une demande ?', 'Voir le Back Office'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['back office', 'backoffice', 'administration', 'espace admin', 'tableau de bord']) || $this->hasWord($text, ['admin'])) {
            return [
                'reply' => "Le Back Office est l'espace réservé à l'équipe MediCare pour gérer les dossiers patients, valider ou refuser les demandes d'assistance, modifier les statuts et répondre aux messages.\n\nVous pouvez y accéder via le lien « Back Office » dans la barre de navigation supérieure.",
                'links' => [$this->link('Ouvrir le Back Office', 'url=admin')],
                'suggestions' => ['Voir mes demandes', 'Notifications'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['contact', 'email', 'mail', 'joindre', 'horaire', '24 7', 'ouvert', 'samu', '190', '198', '112'])) {
            return [
                'reply' => "Coordonnées et assistance MEDLINK :\n• Disponibilité : Assistance 24/7.\n• Email : contact@medlink.tn\n• Urgences vitales : SAMU 190, Protection Civile 198 ou 112.\n\nPour une demande suivie sur la plateforme, utilisez le formulaire « Créer une demande ».",
                'links' => [$this->link('Créer une demande', 'entity=demande&action=create')],
                'suggestions' => ['C\'est une urgence', 'Voir mes demandes'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['statistique', 'statistiques', 'combien', 'nombre de', 'total', 'bilan', 'resume'])) {
            $summary = $stats['available']
                ? sprintf(
                    "Voici les chiffres actuels sur MEDLINK :\n• Patients enregistrés : %d\n• Demandes d'assistance : %d\n  - En attente : %d\n  - En cours : %d\n  - Traitées : %d\n  - Refusées : %d",
                    $stats['patients'],
                    $stats['demandes'],
                    $stats['en_attente'],
                    $stats['en_cours'],
                    $stats['traitee'],
                    $stats['refusee']
                )
                : "Les statistiques en direct ne sont pas disponibles pour le moment (vérifiez la connexion à la base de données).";
            return [
                'reply' => $summary,
                'links' => [
                    $this->link('Voir mes demandes', 'entity=demande'),
                    $this->link('Voir mes patients', 'entity=patient'),
                ],
                'suggestions' => ['Créer une demande', 'Ajouter un patient'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasAny($text, ['medlink', 'medicare', 'c est quoi', 'a quoi sert', 'presentation', 'plateforme', 'site', 'portail'])) {
            return [
                'reply' => "MEDLINK est une plateforme médicale d'assistance qui vous permet de :\n• Enregistrer et gérer des fiches patients.\n• Envoyer des demandes d'assistance géolocalisées sur carte.\n• Suivre le statut de prise en charge en temps réel et recevoir des notifications.\n• Discuter avec l'équipe MediCare et exporter vos rapports PDF.",
                'links' => [
                    $this->link('Ajouter un patient', 'entity=patient&action=create'),
                    $this->link('Créer une demande', 'entity=demande&action=create'),
                ],
                'suggestions' => ['Modules MEDLINK', 'Comment utiliser la carte ?'],
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        // 9. Salutations / remerciements / aide générale
        if ($this->hasWord($text, ['bonjour', 'salut', 'bonsoir', 'coucou', 'hello', 'hi', 'salam', 'salem', 'ahla', 'marhba', 'asslema', 'aslema', 'aide', 'help']) || $this->hasAny($text, ['qui es tu', 'tu es qui', 'tu fais quoi', 'sbah el khir', 'msel khir'])) {
            return [
                'reply' => "Bonjour ! 😊 Je suis l'assistant IA MEDLINK. Je peux vous aider sur tout le site :\n• Créer un dossier patient ou une demande d'assistance\n• Utiliser la carte de localisation GPS\n• Suivre vos demandes, notifications et messages admin\n• Activer le Mode senior, changer de langue ou explorer les modules",
                'links' => [
                    $this->link('Ajouter un patient', 'entity=patient&action=create'),
                    $this->link('Créer une demande', 'entity=demande&action=create'),
                ],
                'suggestions' => $this->defaultSuggestions(),
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasWord($text, ['merci', 'parfait', 'super', 'top', 'ok', 'aychek', 'sahit', 'chokran', 'bravo', 'cool']) || $this->hasAny($text, ['d accord', 'yaatik essaha', 'baraka allah'])) {
            return [
                'reply' => "Avec grand plaisir ! 😊 N'hésitez pas si vous avez une autre question sur le portail MEDLINK.",
                'links' => [],
                'suggestions' => $this->defaultSuggestions(),
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        if ($this->hasWord($text, ['bye', 'beslama']) || $this->hasAny($text, ['au revoir', 'a bientot', 'bonne journee', 'bonne soiree'])) {
            return [
                'reply' => "À bientôt ! Prenez soin de vous. En cas d'urgence vitale, appelez immédiatement le 190 (SAMU) ou le 198.",
                'links' => [],
                'suggestions' => $this->defaultSuggestions(),
                'urgent' => false,
                'mode' => 'local',
            ];
        }

        // 10. Réponse par défaut orientée assistance
        return [
            'reply' => "Je peux vous accompagner sur tout le portail d'assistance MediCare : création de dossier patient, choix du type d'assistance (médicale, transport, aide à domicile, accompagnement), utilisation de la carte ou suivi de vos demandes.\n\nDites-moi ce dont vous avez besoin (ou indiquez un numéro comme « statut #1 »).",
            'links' => [
                $this->link('Créer une demande', 'entity=demande&action=create'),
                $this->link('Voir mes demandes', 'entity=demande'),
            ],
            'suggestions' => $this->defaultSuggestions(),
            'urgent' => false,
            'mode' => 'local',
        ];
    }

    private function callExternalAi(string $message, array $history, array $stats, string $apiKey): ?string {
        $provider = defined('AI_PROVIDER') ? strtolower((string)AI_PROVIDER) : 'gemini';
        $model = defined('AI_MODEL') && AI_MODEL !== '' ? (string)AI_MODEL : ($provider === 'openai' ? 'gpt-4o-mini' : 'gemini-3.5-flash-lite');

        $demandeContext = '';
        if (preg_match('/(?:#|demande\s*(?:n|no|num|numero)?\s*)(\d+)/i', $this->normalize($message), $m)) {
            $d = $this->findDemandeById((int)$m[1]);
            if ($d) {
                $demandeContext = sprintf(
                    "Information trouvée pour la demande #%d : patient %s %s, type %s, date %s, priorité %s, statut %s, localisation %s.\n",
                    $d['iddemande'], $d['prenom'], $d['nom'], $d['type_assistance'], $d['date_demande'], $d['priorite'], $d['statut'], $d['localisation']
                );
            }
        }

        $systemPrompt = "Tu es l'assistant virtuel IA du portail MEDLINK (module Demande d'assistance). Réponds toujours en français (même si l'utilisateur écrit en darija tunisienne/arabizi comme 'winek', 'labes', 'aychek', etc. — par ex. à 'winek' réponds 'Je suis là ! Comment puis-je vous aider ?'), de manière naturelle, logique, rassurante et concise (3 à 6 phrases max).\n"
            . "Fonctionnalités complètes du site :\n"
            . "- Patients : Ajouter/modifier/supprimer un patient (Nom, Prénom, Date de naissance, Téléphone à 8 chiffres, Contact d'urgence à 8 chiffres, Adresse). ID généré automatiquement. Supprimer un patient supprime ses demandes.\n"
            . "- Demandes d'assistance : Créer/modifier/supprimer une demande (nécessite au moins 1 patient). Types : Assistance médicale, Transport, Aide à domicile, Accompagnement, Autre. Priorités : Urgence ou Non urgence. Localisation via adresse, recherche OpenStreetMap, GPS ('Ma position') ou clic sur la carte. Export PDF/rapport disponible.\n"
            . "- Statuts & Messagerie : En attente, En cours, Traitée, Refusée (gérés dans le Back Office). Discussion directe avec l'administration dans 'Détails' d'une demande.\n"
            . "- Notifications : Cloche en haut à droite + page Notifications avec filtres (Non lues, Acceptées, Messages, Statuts).\n"
            . "- Interface & Accessibilité : Sélecteur de langue FR / AR (RTL) / EN et bouton 'Mode senior' (grand texte) dans la barre du haut.\n"
            . "- Modules MEDLINK : Assistance (actif), Nutrition, Santé mentale, Dons, Rendez-vous, Marketplace (À venir).\n"
            . "- Contact & Urgences : contact@medlink.tn, Assistance 24/7. Urgence vitale : SAMU 190, Protection Civile 198, ou 112.\n"
            . sprintf("État actuel de la base : %d patient(s), %d demande(s) (%d en attente, %d en cours, %d traitée(s)).\n", $stats['patients'], $stats['demandes'], $stats['en_attente'], $stats['en_cours'], $stats['traitee'])
            . $demandeContext
            . "Règles : Ne pose jamais de diagnostic médical. En cas d'urgence vitale, dis d'appeler immédiatement les secours (190, 198, ou 112).";

        if ($provider === 'openai') {
            $messages = [['role' => 'system', 'content' => $systemPrompt]];
            foreach (array_slice($history, -6) as $item) {
                if (!is_array($item) || empty($item['text'])) continue;
                $role = ($item['role'] ?? '') === 'user' ? 'user' : 'assistant';
                $messages[] = ['role' => $role, 'content' => (string)$item['text']];
            }
            $messages[] = ['role' => 'user', 'content' => $message];

            $res = $this->httpPostJson(
                'https://api.openai.com/v1/chat/completions',
                [
                    'model' => $model,
                    'messages' => $messages,
                    'temperature' => 0.4,
                    'max_tokens' => 400,
                ],
                ['Authorization: Bearer ' . $apiKey]
            );
            $content = $res['choices'][0]['message']['content'] ?? null;
            return is_string($content) && trim($content) !== '' ? trim($content) : null;
        }

        // Gemini API
        $contents = [];
        foreach (array_slice($history, -6) as $item) {
            if (!is_array($item) || empty($item['text'])) continue;
            $role = ($item['role'] ?? '') === 'user' ? 'user' : 'model';
            if (empty($contents) && $role !== 'user') continue;
            $lastIdx = count($contents) - 1;
            if ($lastIdx >= 0 && $contents[$lastIdx]['role'] === $role) {
                $contents[$lastIdx]['parts'][0]['text'] .= "\n" . (string)$item['text'];
            } else {
                $contents[] = ['role' => $role, 'parts' => [['text' => (string)$item['text']]]];
            }
        }
        $lastIdx = count($contents) - 1;
        if ($lastIdx >= 0 && $contents[$lastIdx]['role'] === 'user') {
            $contents[$lastIdx]['parts'][0]['text'] .= "\n" . $message;
        } else {
            $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];
        }

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);
        $res = $this->httpPostJson($url, [
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => $contents,
            'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 400],
        ]);
        $text = $res['candidates'][0]['content']['parts'][0]['text'] ?? null;
        return is_string($text) && trim($text) !== '' ? trim($text) : null;
    }

    private function httpPostJson(string $url, array $payload, array $extraHeaders = []): ?array {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        $headers = array_merge(['Content-Type: application/json'], $extraHeaders);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!is_string($raw) || $code < 200 || $code >= 300) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
