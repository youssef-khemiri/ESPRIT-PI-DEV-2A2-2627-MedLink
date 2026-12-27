
<?php

class DemandeAssistance
{
    private $db;

    function __construct()
    {
        $this->db = Database::get();
        $this->migratePriority();
    }

    private function migratePriority(): void
    {
        try {
            $col = $this->db->query(
                "SHOW COLUMNS FROM DEMANDE_ASSISTANCE LIKE 'priorite'"
            )->fetch();

            $type = $col['Type'] ?? '';

            if ($type !== '' && strpos($type, 'Élevé') === false) {
                $this->db->exec(
                    "ALTER TABLE DEMANDE_ASSISTANCE
                     MODIFY priorite VARCHAR(30) NOT NULL DEFAULT 'Faible'"
                );

                $this->db->exec(
                    "UPDATE DEMANDE_ASSISTANCE
                     SET priorite='Élevé'
                     WHERE priorite='Urgence'"
                );

                $this->db->exec(
                    "UPDATE DEMANDE_ASSISTANCE
                     SET priorite='Faible'
                     WHERE priorite='Non urgence' OR priorite=''"
                );

                $this->db->exec(
                    "ALTER TABLE DEMANDE_ASSISTANCE
                     MODIFY priorite ENUM('Faible','Moyen','Élevé')
                     NOT NULL DEFAULT 'Faible'"
                );
            }

            $pj = $this->db->query(
                "SHOW COLUMNS FROM DEMANDE_ASSISTANCE LIKE 'piece_jointe'"
            )->fetch();

            if (!$pj) {
                $this->db->exec(
                    "ALTER TABLE DEMANDE_ASSISTANCE
                     ADD COLUMN piece_jointe VARCHAR(255) NULL AFTER priorite"
                );
            }

            $extraCols = [
                'details_json' => "LONGTEXT NULL AFTER description",
                'lat' => "DECIMAL(10,7) NULL",
                'lon' => "DECIMAL(10,7) NULL",
                'point_service' => "VARCHAR(120) NULL",
                'distance_km' => "DECIMAL(8,2) NULL",
            ];

            foreach ($extraCols as $cName => $cDef) {
                $exists = $this->db->query(
                    "SHOW COLUMNS FROM DEMANDE_ASSISTANCE LIKE '$cName'"
                )->fetch();

                if (!$exists) {
                    $this->db->exec(
                        "ALTER TABLE DEMANDE_ASSISTANCE
                         ADD COLUMN $cName $cDef"
                    );
                }
            }

            // Synchroniser les demandes déjà assignées par l'admin.
            $this->db->exec(
                "UPDATE DEMANDE_ASSISTANCE d
                 JOIN ASSISTANCE_RDV_SYNC s
                 ON s.iddemande = d.iddemande
                 SET d.statut = 'Traitée'
                 WHERE s.workflow_status = 'Coordonnées envoyées par Admin'
                 AND d.statut = 'En cours'"
            );

        } catch (Throwable $e) {
            // Conserver le comportement original.
        }
    }

    /* =========================================================
       MÉTHODES GÉNÉRALES
       Conservées pour le Back Office et les autres modules.
    ========================================================= */

    function all()
    {
        return $this->db->query(
            'SELECT d.*, p.nom, p.prenom
             FROM DEMANDE_ASSISTANCE d
             JOIN PATIENT p ON p.idpatient = d.idpatient
             ORDER BY d.iddemande DESC'
        )->fetchAll();
    }

    function allPrioritized()
    {
        return $this->db->query(
            "SELECT d.*, p.nom, p.prenom
             FROM DEMANDE_ASSISTANCE d
             JOIN PATIENT p ON p.idpatient = d.idpatient
             ORDER BY FIELD(d.priorite, 'Élevé', 'Moyen', 'Faible') ASC,
             d.iddemande DESC"
        )->fetchAll();
    }

    function find($id)
    {
        $s = $this->db->prepare(
            'SELECT * FROM DEMANDE_ASSISTANCE WHERE iddemande = ?'
        );

        $s->execute([$id]);

        return $s->fetch();
    }

    function create($d)
    {
        $s = $this->db->prepare(
            'INSERT INTO DEMANDE_ASSISTANCE
            (idpatient, type_assistance, description, details_json,
             localisation, date_demande, priorite, piece_jointe,
             lat, lon, point_service, distance_km)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $s->execute([
            $d['idpatient'],
            $d['type_assistance'],
            $d['description'],
            $d['details_json'] ?? null,
            $d['localisation'],
            $d['date_demande'],
            $d['priorite'],
            $d['piece_jointe'] ?? null,
            $d['lat'] ?? null,
            $d['lon'] ?? null,
            $d['point_service'] ?? null,
            $d['distance_km'] ?? null
        ]);

        return (int)$this->db->lastInsertId();
    }

    function update($id, $d)
    {
        $s = $this->db->prepare(
            'UPDATE DEMANDE_ASSISTANCE
             SET idpatient = ?, type_assistance = ?, description = ?,
                 details_json = ?, localisation = ?, date_demande = ?,
                 priorite = ?, piece_jointe = ?, lat = ?, lon = ?,
                 point_service = ?, distance_km = ?
             WHERE iddemande = ?'
        );

        $s->execute([
            $d['idpatient'],
            $d['type_assistance'],
            $d['description'],
            $d['details_json'] ?? null,
            $d['localisation'],
            $d['date_demande'],
            $d['priorite'],
            $d['piece_jointe'] ?? null,
            $d['lat'] ?? null,
            $d['lon'] ?? null,
            $d['point_service'] ?? null,
            $d['distance_km'] ?? null,
            $id
        ]);
    }

    function status($id, $v)
    {
        $s = $this->db->prepare(
            'UPDATE DEMANDE_ASSISTANCE SET statut = ? WHERE iddemande = ?'
        );

        $s->execute([$v, $id]);
    }

    function delete($id)
    {
        try {
            $this->db->prepare(
                'DELETE FROM INTERVENANT_INDISPO WHERE iddemande = ?'
            )->execute([$id]);

            $this->db->prepare(
                'DELETE FROM BO_CALENDRIER WHERE iddemande = ?'
            )->execute([$id]);

        } catch (Throwable $e) {
            // Conserver le comportement original.
        }

        $s = $this->db->prepare(
            'DELETE FROM DEMANDE_ASSISTANCE WHERE iddemande = ?'
        );

        $s->execute([$id]);
    }

    /* =========================================================
       MÉTHODES SÉCURISÉES POUR LE FRONT OFFICE MEDLINK
    ========================================================= */

    /**
     * Récupérer uniquement les demandes du compte connecté.
     */
    public function allByUser(int $userId): array
    {
        $sql = 'SELECT d.*, p.nom, p.prenom
                FROM DEMANDE_ASSISTANCE d
                INNER JOIN PATIENT p
                    ON p.idpatient = d.idpatient
                WHERE p.iduser = ?
                ORDER BY d.iddemande DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    /**
     * Récupérer une demande uniquement si elle appartient au compte.
     */
    public function findByUser(int $id, int $userId): ?array
    {
        $sql = 'SELECT d.*, p.nom, p.prenom
                FROM DEMANDE_ASSISTANCE d
                INNER JOIN PATIENT p
                    ON p.idpatient = d.idpatient
                WHERE d.iddemande = ?
                  AND p.iduser = ?
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $userId]);

        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Créer une demande uniquement pour un patient du compte connecté.
     */
    public function createForUser($d, int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT idpatient
             FROM PATIENT
             WHERE idpatient = ?
               AND iduser = ?
             LIMIT 1'
        );

        $stmt->execute([
            (int)$d['idpatient'],
            $userId
        ]);

        if (!$stmt->fetch()) {
            return 0;
        }

        return $this->create($d);
    }

    /**
     * Modifier une demande uniquement si elle appartient au compte.
     */
    public function updateByUser(int $id, $d, int $userId): bool
    {
        // Vérifier le propriétaire de la demande.
        if (!$this->findByUser($id, $userId)) {
            return false;
        }

        // Vérifier le propriétaire du patient sélectionné.
        $stmt = $this->db->prepare(
            'SELECT idpatient
             FROM PATIENT
             WHERE idpatient = ?
               AND iduser = ?
             LIMIT 1'
        );

        $stmt->execute([
            (int)$d['idpatient'],
            $userId
        ]);

        if (!$stmt->fetch()) {
            return false;
        }

        $this->update($id, $d);

        return true;
    }

    /**
     * Supprimer une demande uniquement si elle appartient au compte.
     */
    public function deleteByUser(int $id, int $userId): bool
    {
        if (!$this->findByUser($id, $userId)) {
            return false;
        }

        $this->delete($id);

        return true;
    }

    /* =========================================================
       VÉRIFICATION DE COMPLÉTUDE
    ========================================================= */

    public static function checkCompleteness(
        array $d,
        ?array $patient = null
    ): array {
        $missing = [];
        $total = 4;

        if (
            mb_strlen(
                trim((string)($d['description'] ?? '')),
                'UTF-8'
            ) < 10
        ) {
            $missing[] = 'Description détaillée';
        }

        if (trim((string)($d['localisation'] ?? '')) === '') {
            $missing[] = 'Localisation';
        }

        if (empty($d['lat']) || empty($d['lon'])) {
            $missing[] = 'Position sur la carte';
        }

        if (empty($d['piece_jointe'])) {
            $missing[] = 'Pièce jointe';
        }

        if ($patient !== null) {
            $total += 2;

            if (trim((string)($patient['tel'] ?? '')) === '') {
                $missing[] = 'Téléphone patient';
            }

            if (
                trim((string)($patient['contact_urgence'] ?? '')) === ''
            ) {
                $missing[] = "Contact d'urgence";
            }
        }

        $score = (int)round(
            (($total - count($missing)) / $total) * 100
        );

        return [
            'complete' => empty($missing),
            'score' => max(0, min(100, $score)),
            'missing' => $missing,
        ];
    }

    /* =========================================================
       CONFIGURATION DES 7 TYPES D'ASSISTANCE
    ========================================================= */

    public static function typesConfig(): array
    {
        return [
            'Assistance à domicile' => [
                'icon' => '🏠',
                'short' => 'Domicile',
                'map_label' => "Adresse d'intervention",
                'fields' => [
                    ['key' => 'type_aide', 'label' => "Type d'aide souhaitée", 'type' => 'select', 'required' => true, 'options' => ['Aide à la toilette', 'Aide aux repas', 'Ménage et courses', 'Garde de jour', 'Garde de nuit', 'Aide polyvalente']],
                    ['key' => 'adresse_intervention', 'label' => "Adresse d'intervention", 'type' => 'map', 'required' => true, 'placeholder' => 'Choisissez sur la carte ou saisissez l’adresse...'],
                    ['key' => 'date_souhaitee', 'label' => 'Date souhaitée', 'type' => 'date', 'required' => true],
                    ['key' => 'heure_souhaitee', 'label' => 'Heure souhaitée', 'type' => 'time', 'required' => true],
                    ['key' => 'duree_intervention', 'label' => "Durée de l'intervention", 'type' => 'select', 'required' => true, 'options' => ['1 heure', '2 heures', '3 heures', 'Demi-journée (4h)', 'Journée complète (8h)', 'Nuit complète']],
                    ['key' => 'frequence', 'label' => "Fréquence de l'assistance", 'type' => 'select', 'required' => true, 'options' => ['Ponctuelle (une fois)', 'Quotidienne', '2 à 3 fois par semaine', 'Hebdomadaire', 'Mensuelle']],
                    ['key' => 'age_personne', 'label' => 'Âge de la personne concernée', 'type' => 'number', 'required' => true, 'min' => 0, 'max' => 120, 'placeholder' => 'Ex : 72'],
                    ['key' => 'aide_mobilite', 'label' => "Besoin d'aide à la mobilité", 'type' => 'yesno', 'required' => true],
                    ['key' => 'description_besoins', 'label' => 'Description des besoins', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Précisez les tâches ou besoins particuliers...'],
                ],
            ],

            'Accompagnement médical' => [
                'icon' => '🤝',
                'short' => 'Accomp.',
                'map_label' => 'Adresse de départ / Destination',
                'fields' => [
                    ['key' => 'type_rdv', 'label' => 'Type de rendez-vous médical', 'type' => 'select', 'required' => true, 'options' => ['Consultation spécialiste', 'Examen / Imagerie (Radio, IRM, Scanner)', 'Analyse médicale', 'Séance de traitement / Dialyse', 'Hospitalisation / Chirurgie', 'Autre']],
                    ['key' => 'nom_etablissement', 'label' => "Nom de l'établissement médical", 'type' => 'text', 'required' => true, 'placeholder' => 'Ex : Hôpital Charles Nicolle, Clinique...'],
                    ['key' => 'adresse_depart', 'label' => 'Adresse de départ', 'type' => 'map', 'required' => true, 'placeholder' => 'Choisissez l’adresse de départ sur la carte...'],
                    ['key' => 'destination', 'label' => 'Destination', 'type' => 'map', 'required' => true, 'placeholder' => 'Choisissez la destination sur la carte...'],
                    ['key' => 'date_rdv', 'label' => 'Date du rendez-vous', 'type' => 'date', 'required' => true],
                    ['key' => 'heure_rdv', 'label' => 'Heure du rendez-vous', 'type' => 'time', 'required' => true],
                    ['key' => 'accompagnement_retour', 'label' => "Besoin d'un accompagnement au retour", 'type' => 'yesno', 'required' => true],
                    ['key' => 'aide_mobilite', 'label' => "Besoin d'aide à la mobilité", 'type' => 'yesno', 'required' => true],
                    ['key' => 'infos_supplementaires', 'label' => 'Informations supplémentaires', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Service médical, étage, consignes...'],
                ],
            ],

            'Livraison de médicaments' => [
                'icon' => '💊',
                'short' => 'Médicaments',
                'map_label' => 'Adresse de livraison',
                'fields' => [
                    ['key' => 'type_service', 'label' => 'Type de service souhaité', 'type' => 'select', 'required' => true, 'options' => ['Livraison standard', 'Livraison urgente', "Renouvellement d'ordonnance", 'Récupération et livraison']],
                    ['key' => 'nom_pharmacie', 'label' => 'Nom de la pharmacie', 'type' => 'pharmacy_map', 'required' => true, 'placeholder' => 'Sélectionnez une pharmacie sur la carte de Tunisie...'],
                    ['key' => 'adresse_livraison', 'label' => 'Adresse de livraison', 'type' => 'map', 'required' => true, 'placeholder' => 'Choisissez l’adresse de livraison sur la carte...'],
                    ['key' => 'ordonnance_disponible', 'label' => 'Ordonnance disponible', 'type' => 'yesno', 'required' => true],
                    ['key' => 'ordonnance_fichier', 'label' => "Téléchargement de l'ordonnance", 'type' => 'file', 'required' => false],
                    ['key' => 'date_souhaitee', 'label' => 'Date souhaitée', 'type' => 'date', 'required' => true],
                    ['key' => 'heure_livraison', 'label' => 'Heure de livraison', 'type' => 'time', 'required' => true],
                    ['key' => 'instructions', 'label' => 'Instructions particulières', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Digicode, téléphone, conservation au frais...'],
                ],
            ],

            'Soins infirmiers à domicile' => [
                'icon' => '🩺',
                'short' => 'Soins inf.',
                'map_label' => "Adresse d'intervention",
                'fields' => [
                    ['key' => 'type_soin', 'label' => 'Type de soin souhaité', 'type' => 'select', 'required' => true, 'options' => ['Injection / Piqûre', 'Pansement / Soin de plaie', 'Prélèvement / Analyse sanguine', 'Perfusion', 'Surveillance tension / glycémie', 'Retrait de fils / agrafes', 'Autre']],
                    ['key' => 'adresse_intervention', 'label' => "Adresse d'intervention", 'type' => 'map', 'required' => true, 'placeholder' => 'Choisissez sur la carte ou saisissez l’adresse...'],
                    ['key' => 'date_souhaitee', 'label' => 'Date souhaitée', 'type' => 'date', 'required' => true],
                    ['key' => 'heure_souhaitee', 'label' => 'Heure souhaitée', 'type' => 'time', 'required' => true],
                    ['key' => 'frequence_soins', 'label' => 'Fréquence des soins', 'type' => 'select', 'required' => true, 'options' => ['Une seule fois', 'Plusieurs fois par semaine', 'Une fois par semaine', 'Toutes les deux semaines', 'Une fois par mois', 'Régulier / Permanent']],
                    ['key' => 'prescription_disponible', 'label' => 'Prescription médicale disponible', 'type' => 'yesno', 'required' => true],
                    ['key' => 'prescription_fichier', 'label' => 'Téléchargement de la prescription', 'type' => 'file', 'required' => false],
                    ['key' => 'duree_estimee', 'label' => "Durée estimée de l'intervention", 'type' => 'select', 'required' => true, 'options' => ['15 minutes', '30 minutes', '45 minutes', '1 heure', "Plus d'1 heure"]],
                    ['key' => 'description_besoins', 'label' => 'Description des besoins', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Matériel disponible, particularités médicales...'],
                ],
            ],

            'Transport médical' => [
                'icon' => '🚑',
                'short' => 'Transport',
                'map_label' => 'Adresse de départ / Destination',
                'fields' => [
                    ['key' => 'type_transport', 'label' => 'Type de transport souhaité', 'type' => 'select', 'required' => true, 'options' => ['Ambulance médicalisée', 'VSL (Véhicule Sanitaire Léger)', 'Transport adapté PMR', 'Transport assis simple']],
                    ['key' => 'adresse_depart', 'label' => 'Adresse de départ', 'type' => 'map', 'required' => true, 'placeholder' => 'Choisissez l’adresse de départ sur la carte...'],
                    ['key' => 'destination', 'label' => 'Destination', 'type' => 'map', 'required' => true, 'placeholder' => 'Choisissez la destination sur la carte...'],
                    ['key' => 'date_transport', 'label' => 'Date du transport', 'type' => 'date', 'required' => true],
                    ['key' => 'heure_depart', 'label' => 'Heure de départ', 'type' => 'time', 'required' => true],
                    ['key' => 'vehicule_adapte', 'label' => "Besoin d'un véhicule adapté", 'type' => 'yesno', 'required' => true],
                    ['key' => 'fauteuil_roulant', 'label' => "Besoin d'un fauteuil roulant", 'type' => 'yesno', 'required' => true],
                    ['key' => 'accompagnateur', 'label' => "Besoin d'un accompagnateur", 'type' => 'yesno', 'required' => true],
                    ['key' => 'aller_retour', 'label' => 'Transport aller-retour', 'type' => 'yesno', 'required' => true],
                    ['key' => 'infos_supplementaires', 'label' => 'Informations supplémentaires', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Étage, ascenseur, oxygène, état du patient...'],
                ],
            ],

            'Assistance à la rééducation' => [
                'icon' => '🦴',
                'short' => 'Rééducation',
                'map_label' => "Adresse d'intervention",
                'fields' => [
                    ['key' => 'type_reeducation', 'label' => 'Type de rééducation souhaité', 'type' => 'select', 'required' => true, 'options' => ['Kinésithérapie motrice', 'Rééducation respiratoire', 'Rééducation post-opératoire', 'Rééducation neurologique', 'Ergothérapie', 'Orthophonie', 'Autre']],
                    ['key' => 'professionnel_souhaite', 'label' => 'Professionnel souhaité', 'type' => 'select', 'required' => true, 'options' => ['Kinésithérapeute', 'Ergothérapeute', 'Orthophoniste', 'Psychomotricien', 'Indifférent']],
                    ['key' => 'adresse_intervention', 'label' => "Adresse d'intervention", 'type' => 'map', 'required' => true, 'placeholder' => 'Choisissez sur la carte ou saisissez l’adresse...'],
                    ['key' => 'date_debut', 'label' => 'Date de début souhaitée', 'type' => 'date', 'required' => true],
                    ['key' => 'heure_souhaitee', 'label' => 'Heure souhaitée', 'type' => 'time', 'required' => true],
                    ['key' => 'nb_seances', 'label' => 'Nombre de séances souhaitées', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 100, 'placeholder' => 'Ex : 10'],
                    ['key' => 'frequence_seances', 'label' => 'Fréquence des séances', 'type' => 'select', 'required' => true, 'options' => ['Quotidienne', '2 fois par semaine', '3 fois par semaine', 'Hebdomadaire', 'Selon bilan']],
                    ['key' => 'prescription_disponible', 'label' => 'Prescription médicale disponible', 'type' => 'yesno', 'required' => true],
                    ['key' => 'prescription_fichier', 'label' => 'Téléchargement de la prescription', 'type' => 'file', 'required' => false],
                    ['key' => 'description_besoins', 'label' => 'Description des besoins', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Pathologie, zone concernée, objectifs...'],
                ],
            ],

            'Assistance sociale et accompagnement' => [
                'icon' => '🤲',
                'short' => 'Sociale',
                'map_label' => 'Adresse de la personne concernée',
                'fields' => [
                    ['key' => 'type_accompagnement', 'label' => "Type d'accompagnement souhaité", 'type' => 'select', 'required' => true, 'options' => ['Démarches administratives (CNAM, dossier...)', 'Visite de compagnie / écoute', 'Soutien social et orientation', 'Accompagnement courses / sorties', 'Aide familiale', 'Autre']],
                    ['key' => 'adresse_personne', 'label' => 'Adresse de la personne concernée', 'type' => 'map', 'required' => true, 'placeholder' => 'Choisissez sur la carte ou saisissez l’adresse...'],
                    ['key' => 'date_souhaitee', 'label' => 'Date souhaitée', 'type' => 'date', 'required' => true],
                    ['key' => 'heure_souhaitee', 'label' => 'Heure souhaitée', 'type' => 'time', 'required' => true],
                    ['key' => 'duree_accompagnement', 'label' => "Durée de l'accompagnement", 'type' => 'select', 'required' => true, 'options' => ['1 heure', '2 heures', 'Demi-journée', 'Journée complète']],
                    ['key' => 'frequence_visites', 'label' => 'Fréquence des visites', 'type' => 'select', 'required' => true, 'options' => ['Ponctuelle', 'Hebdomadaire', 'Bi-mensuelle', 'Mensuelle']],
                    ['key' => 'aide_administrative', 'label' => "Besoin d'aide administrative", 'type' => 'yesno', 'required' => true],
                    ['key' => 'accompagnement_personnel', 'label' => "Besoin d'accompagnement personnel", 'type' => 'yesno', 'required' => true],
                    ['key' => 'description_situation', 'label' => 'Description de la situation', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Contexte social, isolement, démarches nécessaires...'],
                ],
            ],
        ];
    }

    public static function decodeDetails(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }

        $arr = json_decode($json, true);

        return is_array($arr) ? $arr : [];
    }

    /**
     * Retourne la liste ordonnée des champs dynamiques remplis.
     */
    public static function formatDetails(array $demande): array
    {
        $type = (string)($demande['type_assistance'] ?? '');
        $raw = self::decodeDetails($demande['details_json'] ?? null);

        if (empty($raw)) {
            return [];
        }

        $config = self::typesConfig();
        $fields = $config[$type]['fields'] ?? [];

        $out = [];
        $used = [];

        foreach ($fields as $f) {
            $k = $f['key'];

            if (isset($raw[$k]) && $raw[$k] !== '' && $raw[$k] !== null) {
                $out[] = [
                    'key' => $k,
                    'label' => $f['label'],
                    'type' => $f['type'],
                    'value' => (string)$raw[$k],
                ];

                $used[$k] = true;
            }
        }

        foreach ($raw as $k => $v) {
            if (!isset($used[$k]) && $v !== '' && $v !== null) {
                $out[] = [
                    'key' => (string)$k,
                    'label' => ucfirst(str_replace('_', ' ', (string)$k)),
                    'type' => 'text',
                    'value' => (string)$v,
                ];
            }
        }

        return $out;
    }
}
