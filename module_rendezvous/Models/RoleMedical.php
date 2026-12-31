<?php

class RoleMedical
{
    private PDO $db;

    public const ROLES_AUTORISES = [
        // Soins infirmiers
        'Infirmier',
        'Infirmier à domicile',
        'Aide-soignant',
        // Santé de la femme
        'Sage-femme',
        // Santé mentale
        'Psychologue',
        'Psychothérapeute',
        // Nutrition
        'Nutritionniste',
        'Diététicien',
        // Rééducation
        'Kinésithérapeute',
        'Orthophoniste',
        'Psychomotricien',
        // Autres professions
        'Biologiste',
        'Pharmacien',
        'Audioprothésiste',
    ];

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(array $filters = []): array
    {
        $sql = "SELECT * FROM roles_medicaux WHERE 1=1";
        $params = [];

        if (!empty($filters['localisation'])) {
            $sql .= " AND LOWER(localisation) LIKE :localisation";
            $params[':localisation'] = '%' . strtolower(trim($filters['localisation'])) . '%';
        }

        if (!empty($filters['role_type'])) {
            $sql .= " AND role_type = :role_type";
            $params[':role_type'] = $filters['role_type'];
        }

        if (isset($filters['disponible']) && $filters['disponible'] !== '') {
            $sql .= " AND disponible = :disponible";
            $params[':disponible'] = (int) $filters['disponible'];
        }

        if (!empty($filters['heure_souhaitee'])) {
            $h = strlen($filters['heure_souhaitee']) === 5 ? $filters['heure_souhaitee'] . ':00' : $filters['heure_souhaitee'];
            $sql .= " AND disponible = 1 AND :heure_souhaitee BETWEEN heure_debut AND heure_fin";
            $params[':heure_souhaitee'] = $h;
        }

        $sql .= " ORDER BY disponible DESC, role_type ASC, nom ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM roles_medicaux WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getLocalisations(): array
    {
        $stmt = $this->db->query("SELECT DISTINCT localisation FROM roles_medicaux ORDER BY localisation ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO roles_medicaux
                (nom, prenom, role_type, service, localisation, adresse, latitude, longitude, telephone, email, photo, disponible, jours_dispo, heure_debut, heure_fin, horaires, tarif, instructions_secretaire)
                VALUES
                (:nom, :prenom, :role_type, :service, :localisation, :adresse, :latitude, :longitude, :telephone, :email, :photo, :disponible, :jours_dispo, :heure_debut, :heure_fin, :horaires, :tarif, :instructions_secretaire)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nom'                     => $data['nom'],
            ':prenom'                  => $data['prenom'],
            ':role_type'               => $data['role_type'],
            ':service'                 => $data['service'],
            ':localisation'            => $data['localisation'],
            ':adresse'                 => $data['adresse'],
            ':latitude'                => $data['latitude'] !== '' && $data['latitude'] !== null ? (float) $data['latitude'] : null,
            ':longitude'               => $data['longitude'] !== '' && $data['longitude'] !== null ? (float) $data['longitude'] : null,
            ':telephone'               => $data['telephone'],
            ':email'                   => $data['email'],
            ':photo'                   => !empty($data['photo']) ? $data['photo'] : null,
            ':disponible'              => (int) $data['disponible'],
            ':jours_dispo'             => $data['jours_dispo'],
            ':heure_debut'             => $data['heure_debut'],
            ':heure_fin'               => $data['heure_fin'],
            ':horaires'                => $data['horaires'],
            ':tarif'                   => (float) $data['tarif'],
            ':instructions_secretaire' => $data['instructions_secretaire'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE roles_medicaux SET
                    nom = :nom,
                    prenom = :prenom,
                    role_type = :role_type,
                    service = :service,
                    localisation = :localisation,
                    adresse = :adresse,
                    latitude = :latitude,
                    longitude = :longitude,
                    telephone = :telephone,
                    email = :email,
                    photo = :photo,
                    disponible = :disponible,
                    jours_dispo = :jours_dispo,
                    heure_debut = :heure_debut,
                    heure_fin = :heure_fin,
                    horaires = :horaires,
                    tarif = :tarif,
                    instructions_secretaire = :instructions_secretaire
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'                      => $id,
            ':nom'                     => $data['nom'],
            ':prenom'                  => $data['prenom'],
            ':role_type'               => $data['role_type'],
            ':service'                 => $data['service'],
            ':localisation'            => $data['localisation'],
            ':adresse'                 => $data['adresse'],
            ':latitude'                => $data['latitude'] !== '' && $data['latitude'] !== null ? (float) $data['latitude'] : null,
            ':longitude'               => $data['longitude'] !== '' && $data['longitude'] !== null ? (float) $data['longitude'] : null,
            ':telephone'               => $data['telephone'],
            ':email'                   => $data['email'],
            ':photo'                   => !empty($data['photo']) ? $data['photo'] : null,
            ':disponible'              => (int) $data['disponible'],
            ':jours_dispo'             => $data['jours_dispo'],
            ':heure_debut'             => $data['heure_debut'],
            ':heure_fin'               => $data['heure_fin'],
            ':horaires'                => $data['horaires'],
            ':tarif'                   => (float) $data['tarif'],
            ':instructions_secretaire' => $data['instructions_secretaire'],
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM roles_medicaux WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function toggleDisponibilite(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE roles_medicaux SET disponible = IF(disponible = 1, 0, 1) WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function countAll(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM roles_medicaux")->fetchColumn();
    }

    public function countDisponibles(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM roles_medicaux WHERE disponible = 1")->fetchColumn();
    }
}
