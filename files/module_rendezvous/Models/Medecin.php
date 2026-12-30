<?php

class Medecin
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(array $filters = []): array
    {
        $sql = "SELECT * FROM medecins WHERE 1=1";
        $params = [];

        if (!empty($filters['localisation'])) {
            $sql .= " AND LOWER(localisation) LIKE :localisation";
            $params[':localisation'] = '%' . strtolower(trim($filters['localisation'])) . '%';
        }

        if (!empty($filters['specialite'])) {
            $sql .= " AND LOWER(specialite) LIKE :specialite";
            $params[':specialite'] = '%' . strtolower(trim($filters['specialite'])) . '%';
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

        $sql .= " ORDER BY disponible DESC, nom ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM medecins WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getSpecialites(): array
    {
        $stmt = $this->db->query("SELECT DISTINCT specialite FROM medecins ORDER BY specialite ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getLocalisations(): array
    {
        $stmt = $this->db->query("SELECT DISTINCT localisation FROM medecins ORDER BY localisation ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO medecins
                (nom, prenom, specialite, localisation, adresse_cabinet, latitude, longitude, telephone, email, photo, disponible, jours_dispo, heure_debut, heure_fin, horaires, tarif, instructions_secretaire)
                VALUES
                (:nom, :prenom, :specialite, :localisation, :adresse_cabinet, :latitude, :longitude, :telephone, :email, :photo, :disponible, :jours_dispo, :heure_debut, :heure_fin, :horaires, :tarif, :instructions_secretaire)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nom'                     => $data['nom'],
            ':prenom'                  => $data['prenom'],
            ':specialite'              => $data['specialite'],
            ':localisation'            => $data['localisation'],
            ':adresse_cabinet'         => $data['adresse_cabinet'],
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
        $sql = "UPDATE medecins SET
                    nom = :nom,
                    prenom = :prenom,
                    specialite = :specialite,
                    localisation = :localisation,
                    adresse_cabinet = :adresse_cabinet,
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
            ':specialite'              => $data['specialite'],
            ':localisation'            => $data['localisation'],
            ':adresse_cabinet'         => $data['adresse_cabinet'],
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
        $stmt = $this->db->prepare("DELETE FROM medecins WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function toggleDisponibilite(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE medecins SET disponible = IF(disponible = 1, 0, 1) WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function countAll(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM medecins")->fetchColumn();
    }

    public function countDisponibles(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM medecins WHERE disponible = 1")->fetchColumn();
    }
}
