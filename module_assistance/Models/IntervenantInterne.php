<?php
/**
 * Gestion des intervenants internes (Back Office Admin) :
 * - Chauffeurs de transport médical avec ambulance privée
 * - Chauffeurs / livreurs médicaux pour la livraison de médicaments
 * - Accompagnants et assistant(e)s sociales
 */
class IntervenantInterne {
    private $db;

    public const CATEGORIES = [
        'transport_medical' => 'Transport médical (Ambulances privées)',
        'livraison_medicaments' => 'Livraison de médicaments',
        'assistance_sociale' => 'Assistance sociale & Accompagnement',
    ];

    public function __construct() {
        $this->db = Database::get();
        $this->ensureTable();
        $this->seedDefaults();
    }

    private function ensureTable(): void {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS INTERVENANT_INTERNE (
                idintervenant INT AUTO_INCREMENT PRIMARY KEY,
                categorie VARCHAR(50) NOT NULL,
                nom_complet VARCHAR(120) NOT NULL,
                telephone VARCHAR(30) NOT NULL,
                vehicule_ou_specialite VARCHAR(150) NOT NULL,
                zone VARCHAR(100) NOT NULL DEFAULT 'Grand Tunis',
                disponible TINYINT(1) NOT NULL DEFAULT 1,
                notes TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS INTERVENANT_INDISPO (
                idindispo INT AUTO_INCREMENT PRIMARY KEY,
                idintervenant INT NOT NULL,
                date_occupe DATE NOT NULL,
                heure_debut VARCHAR(10) NOT NULL DEFAULT '00:00',
                heure_fin VARCHAR(10) NOT NULL DEFAULT '23:59',
                motif VARCHAR(150) NULL,
                iddemande INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_indispo_iv FOREIGN KEY(idintervenant) REFERENCES INTERVENANT_INTERNE(idintervenant) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    private function seedDefaults(): void {
        $count = (int)$this->db->query('SELECT COUNT(*) FROM INTERVENANT_INTERNE')->fetchColumn();
        if ($count > 0) return;

        $defaults = [
            // Transport médical (ambulances privées)
            ['transport_medical', 'Karim Ben Youssef', '22 410 890', 'Ambulance privée équipée O₂ — Matricule 214 TU 4820', 'Tunis / Ariana', 1, 'Disponible 24h/24, brancard et fauteuil roulant inclus'],
            ['transport_medical', 'Mehdi Trabelsi', '55 320 140', 'Ambulance privée médicalisée — Matricule 198 TU 7112', 'Ben Arous / Tunis Sud', 1, 'Équipée rampe PMR et climatisation'],
            ['transport_medical', 'Sami Gharbi', '98 640 215', 'VSL / Ambulance privée — Matricule 205 TU 3390', 'Sousse / Sahel', 1, 'Trajets cliniques et hôpitaux'],

            // Livraison de médicaments
            ['livraison_medicaments', 'Yassine Mansouri', '24 780 510', 'Livreur médical — Véhicule réfrigéré', 'Tunis / Ariana / Manouba', 1, 'Livraison rapide avec respect chaîne du froid'],
            ['livraison_medicaments', 'Nabil Khelifi', '50 912 340', 'Coursier pharmacie agréé — Scooter médical', 'Grand Tunis', 1, 'Disponible urgences et pharmacies de garde'],
            ['livraison_medicaments', 'Rami Bouazizi', '92 145 670', 'Chauffeur livraison médicale — Utilitaire', 'Nabeul / Hammamet', 1, 'Livraison à domicile sur ordonnance'],

            // Assistance sociale & Accompagnement
            ['assistance_sociale', 'Amira Ben Salem', '21 630 480', 'Assistante sociale diplômée', 'Tunis / Ariana', 1, 'Dossiers CNAM, orientation sociale et visites'],
            ['assistance_sociale', 'Ines Jaziri', '54 810 920', 'Accompagnante médico-sociale', 'Grand Tunis', 1, 'Accompagnement personnalisé et aide administrative'],
            ['assistance_sociale', 'Walid Hammami', '97 230 615', 'Assistant social & accompagnateur', 'Sfax / Centre', 1, 'Visites de soutien et accompagnement sorties'],
        ];

        $stmt = $this->db->prepare(
            'INSERT INTO INTERVENANT_INTERNE (categorie, nom_complet, telephone, vehicule_ou_specialite, zone, disponible, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($defaults as $row) {
            $stmt->execute($row);
        }
    }

    public static function categoryForType(string $typeAssistance): ?string {
        switch (trim($typeAssistance)) {
            case 'Transport médical':
                return 'transport_medical';
            case 'Livraison de médicaments':
                return 'livraison_medicaments';
            case 'Assistance sociale et accompagnement':
            case 'Accompagnement médical':
                return 'assistance_sociale';
            default:
                return null;
        }
    }

    public function all(): array {
        return $this->db->query('SELECT * FROM INTERVENANT_INTERNE ORDER BY categorie ASC, disponible DESC, idintervenant DESC')->fetchAll();
    }

    public function byCategory(string $categorie, bool $onlyAvailable = false): array {
        $sql = 'SELECT * FROM INTERVENANT_INTERNE WHERE categorie = ?';
        if ($onlyAvailable) {
            $sql .= ' AND disponible = 1';
        }
        $sql .= ' ORDER BY disponible DESC, idintervenant DESC';
        $s = $this->db->prepare($sql);
        $s->execute([$categorie]);
        return $s->fetchAll();
    }

    public function find(int $id): ?array {
        $s = $this->db->prepare('SELECT * FROM INTERVENANT_INTERNE WHERE idintervenant = ?');
        $s->execute([$id]);
        $row = $s->fetch();
        return $row ?: null;
    }

    public function create(array $d): int {
        $cat = array_key_exists($d['categorie'] ?? '', self::CATEGORIES) ? $d['categorie'] : 'transport_medical';
        $s = $this->db->prepare(
            'INSERT INTO INTERVENANT_INTERNE (categorie, nom_complet, telephone, vehicule_ou_specialite, zone, disponible, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $s->execute([
            $cat,
            trim((string)($d['nom_complet'] ?? '')),
            trim((string)($d['telephone'] ?? '')),
            trim((string)($d['vehicule_ou_specialite'] ?? '')),
            trim((string)($d['zone'] ?? 'Grand Tunis')),
            !empty($d['disponible']) ? 1 : 0,
            trim((string)($d['notes'] ?? '')),
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function toggleDisponible(int $id): void {
        $s = $this->db->prepare('UPDATE INTERVENANT_INTERNE SET disponible = 1 - disponible WHERE idintervenant = ?');
        $s->execute([$id]);
    }

    public function findByName(string $nom): ?array {
        $s = $this->db->prepare('SELECT * FROM INTERVENANT_INTERNE WHERE LOWER(TRIM(nom_complet)) = LOWER(TRIM(?)) LIMIT 1');
        $s->execute([$nom]);
        $row = $s->fetch();
        return $row ?: null;
    }

    public function addBusySlot(int $idIntervenant, string $date, string $heureDebut = '00:00', string $heureFin = '23:59', string $motif = '', ?int $idDemande = null): int {
        $hStart = preg_match('/^\d{2}:\d{2}$/', $heureDebut) ? $heureDebut : '00:00';
        $hEnd   = preg_match('/^\d{2}:\d{2}$/', $heureFin) ? $heureFin : '23:59';
        if ($hEnd <= $hStart) {
            $hEnd = '23:59';
        }
        $s = $this->db->prepare(
            'INSERT INTO INTERVENANT_INDISPO (idintervenant, date_occupe, heure_debut, heure_fin, motif, iddemande)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $s->execute([$idIntervenant, $date, $hStart, $hEnd, trim($motif) ?: null, $idDemande]);
        return (int)$this->db->lastInsertId();
    }

    public function removeBusySlot(int $idIndispo): void {
        $s = $this->db->prepare('DELETE FROM INTERVENANT_INDISPO WHERE idindispo = ?');
        $s->execute([$idIndispo]);
    }

    public function busySlotsMap(bool $futureOnly = true): array {
        $sql = 'SELECT * FROM INTERVENANT_INDISPO';
        if ($futureOnly) {
            $sql .= ' WHERE date_occupe >= CURDATE()';
        }
        $sql .= ' ORDER BY date_occupe ASC, heure_debut ASC';
        $rows = $this->db->query($sql)->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['idintervenant']][] = $r;
        }
        return $map;
    }

    public function conflictsForSlot(int $idIntervenant, string $date, ?string $heure = null): array {
        if ($date === '') return [];
        $s = $this->db->prepare('SELECT * FROM INTERVENANT_INDISPO WHERE idintervenant = ? AND date_occupe = ? ORDER BY heure_debut ASC');
        $s->execute([$idIntervenant, $date]);
        $slots = $s->fetchAll();
        if (empty($slots) || $heure === null || !preg_match('/^\d{2}:\d{2}$/', $heure)) {
            return $slots;
        }
        $conflicts = [];
        foreach ($slots as $sl) {
            if ($heure >= $sl['heure_debut'] && $heure <= $sl['heure_fin']) {
                $conflicts[] = $sl;
            }
        }
        return $conflicts;
    }

    public function delete(int $id): void {
        $s = $this->db->prepare('DELETE FROM INTERVENANT_INTERNE WHERE idintervenant = ?');
        $s->execute([$id]);
    }
}
