<?php

class Consultation
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Lecture avec JOINTURES vers medecins et roles_medicaux
     */
    public function getAllWithPraticiens(array $filters = []): array
    {
        $sql = "SELECT
                    c.*,
                    m.nom AS medecin_nom,
                    m.prenom AS medecin_prenom,
                    m.specialite AS medecin_specialite,
                    m.localisation AS medecin_localisation,
                    m.adresse_cabinet AS medecin_adresse,
                    m.telephone AS medecin_telephone,
                    m.email AS medecin_email,
                    m.photo AS medecin_photo,
                    r.nom AS role_nom,
                    r.prenom AS role_prenom,
                    r.role_type AS role_type,
                    r.service AS role_service,
                    r.localisation AS role_localisation,
                    r.adresse AS role_adresse,
                    r.telephone AS role_telephone,
                    r.email AS role_email,
                    r.photo AS role_photo,
                    u.first_name AS user_first_name,
                    u.last_name AS user_last_name,
                    u.email AS user_email
                FROM consultations c
                LEFT JOIN medecins m ON c.medecin_id = m.id
                LEFT JOIN roles_medicaux r ON c.role_medical_id = r.id
                LEFT JOIN users u ON c.user_id = u.id
                WHERE 1=1";

        $params = [];

        // Rendez-vous d'un seul compte (« Mes consultations » du Front Office)
        if (array_key_exists('user_id', $filters)) {
            $sql .= " AND c.user_id = :user_id";
            $params[':user_id'] = (int) $filters['user_id'];
        }

        if (!empty($filters['type_consultation'])) {
            $sql .= " AND c.type_consultation = :type_consultation";
            $params[':type_consultation'] = $filters['type_consultation'];
        }

        if (!empty($filters['statut'])) {
            $sql .= " AND c.statut = :statut";
            $params[':statut'] = $filters['statut'];
        }

        if (!empty($filters['localisation'])) {
            $sql .= " AND LOWER(c.patient_localisation) LIKE :localisation";
            $params[':localisation'] = '%' . strtolower(trim($filters['localisation'])) . '%';
        }

        $sql .= " ORDER BY c.date_rdv DESC, c.heure_rdv DESC, c.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $sql = "SELECT
                    c.*,
                    m.nom AS medecin_nom,
                    m.prenom AS medecin_prenom,
                    m.specialite AS medecin_specialite,
                    m.localisation AS medecin_localisation,
                    m.adresse_cabinet AS medecin_adresse,
                    m.latitude AS medecin_latitude,
                    m.longitude AS medecin_longitude,
                    m.telephone AS medecin_telephone,
                    m.email AS medecin_email,
                    m.photo AS medecin_photo,
                    m.instructions_secretaire AS medecin_instructions,
                    r.nom AS role_nom,
                    r.prenom AS role_prenom,
                    r.role_type AS role_type,
                    r.service AS role_service,
                    r.localisation AS role_localisation,
                    r.adresse AS role_adresse,
                    r.latitude AS role_latitude,
                    r.longitude AS role_longitude,
                    r.telephone AS role_telephone,
                    r.email AS role_email,
                    r.photo AS role_photo,
                    r.instructions_secretaire AS role_instructions
                FROM consultations c
                LEFT JOIN medecins m ON c.medecin_id = m.id
                LEFT JOIN roles_medicaux r ON c.role_medical_id = r.id
                WHERE c.id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Retourne les créneaux déjà réservés (HH:MM) pour un praticien et une date donnée
     */
    public function getBookedSlots(string $dateRdv, ?int $medecinId, ?int $roleMedicalId, ?int $excludeId = null): array
    {
        $sql = "SELECT SUBSTR(heure_rdv, 1, 5) AS slot
                FROM consultations
                WHERE date_rdv = :date_rdv
                  AND statut != 'annulee'";
        $params = [':date_rdv' => $dateRdv];

        if ($medecinId !== null) {
            $sql .= " AND medecin_id = :medecin_id";
            $params[':medecin_id'] = $medecinId;
        } elseif ($roleMedicalId !== null) {
            $sql .= " AND role_medical_id = :role_medical_id";
            $params[':role_medical_id'] = $roleMedicalId;
        } else {
            return [];
        }

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Empêcher la double réservation du même créneau
     */
    public function hasConflict(
        ?int $medecinId,
        ?int $roleMedicalId,
        string $dateRdv,
        string $heureRdv,
        ?int $excludeId = null
    ): bool {
        $sql = "SELECT COUNT(*) FROM consultations
                WHERE date_rdv = :date_rdv
                  AND heure_rdv = :heure_rdv
                  AND statut != 'annulee'";
        $params = [
            ':date_rdv'  => $dateRdv,
            ':heure_rdv' => $heureRdv,
        ];

        if ($medecinId !== null) {
            $sql .= " AND medecin_id = :medecin_id";
            $params[':medecin_id'] = $medecinId;
        } elseif ($roleMedicalId !== null) {
            $sql .= " AND role_medical_id = :role_medical_id";
            $params[':role_medical_id'] = $roleMedicalId;
        }

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO consultations
                (user_id, medecin_id, role_medical_id, patient_nom, patient_telephone, patient_email, patient_localisation, date_rdv, heure_rdv, type_consultation, motif, statut, whatsapp_message, whatsapp_envoye)
                VALUES
                (:user_id, :medecin_id, :role_medical_id, :patient_nom, :patient_telephone, :patient_email, :patient_localisation, :date_rdv, :heure_rdv, :type_consultation, :motif, :statut, :whatsapp_message, :whatsapp_envoye)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'              => $data['user_id'] ?? null,   // compte du projet Utilisateurs
            ':medecin_id'           => $data['medecin_id'],
            ':role_medical_id'      => $data['role_medical_id'],
            ':patient_nom'          => $data['patient_nom'],
            ':patient_telephone'    => $data['patient_telephone'],
            ':patient_email'        => $data['patient_email'],
            ':patient_localisation' => $data['patient_localisation'],
            ':date_rdv'             => $data['date_rdv'],
            ':heure_rdv'            => $data['heure_rdv'],
            ':type_consultation'    => $data['type_consultation'],
            ':motif'                => $data['motif'],
            ':statut'               => $data['statut'] ?? 'en_attente',
            ':whatsapp_message'     => $data['whatsapp_message'],
            ':whatsapp_envoye'      => (int) ($data['whatsapp_envoye'] ?? 1),
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE consultations SET
                    medecin_id = :medecin_id,
                    role_medical_id = :role_medical_id,
                    patient_nom = :patient_nom,
                    patient_telephone = :patient_telephone,
                    patient_email = :patient_email,
                    patient_localisation = :patient_localisation,
                    date_rdv = :date_rdv,
                    heure_rdv = :heure_rdv,
                    type_consultation = :type_consultation,
                    motif = :motif,
                    whatsapp_message = :whatsapp_message
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'                   => $id,
            ':medecin_id'           => $data['medecin_id'],
            ':role_medical_id'      => $data['role_medical_id'],
            ':patient_nom'          => $data['patient_nom'],
            ':patient_telephone'    => $data['patient_telephone'],
            ':patient_email'        => $data['patient_email'],
            ':patient_localisation' => $data['patient_localisation'],
            ':date_rdv'             => $data['date_rdv'],
            ':heure_rdv'            => $data['heure_rdv'],
            ':type_consultation'    => $data['type_consultation'],
            ':motif'                => $data['motif'],
            ':whatsapp_message'     => $data['whatsapp_message'],
        ]);
    }

    public function updateStatut(int $id, string $statut): bool
    {
        $allowed = ['en_attente', 'confirmee', 'annulee', 'terminee'];
        if (!in_array($statut, $allowed, true)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE consultations SET statut = :statut WHERE id = :id");
        return $stmt->execute([':id' => $id, ':statut' => $statut]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM consultations WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function countAll(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM consultations")->fetchColumn();
    }

    public function countByType(string $type): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM consultations WHERE type_consultation = :type");
        $stmt->execute([':type' => $type]);
        return (int) $stmt->fetchColumn();
    }

    public function countThisMonth(): int
    {
        $ym = date('Y-m');
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM consultations WHERE DATE_FORMAT(date_rdv, '%Y-%m') = :ym");
        $stmt->execute([':ym' => $ym]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Statistiques mensuelles pour le graphique Back Office
     */
    public function getStatsByMonth(): array
    {
        $sql = "SELECT DATE_FORMAT(date_rdv, '%Y-%m') AS mois, COUNT(*) AS total
                FROM consultations
                GROUP BY mois
                ORDER BY mois ASC
                LIMIT 6";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Répartition par statut pour le graphique Donut Back Office
     */
    public function getStatsByStatut(): array
    {
        $sql = "SELECT statut, COUNT(*) AS total FROM consultations GROUP BY statut";
        return $this->db->query($sql)->fetchAll();
    }
}
