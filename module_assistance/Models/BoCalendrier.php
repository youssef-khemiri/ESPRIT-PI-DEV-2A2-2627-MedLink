<?php
/**
 * Calendrier Back Office des rendez-vous et interventions internes.
 */
class BoCalendrier {
    private $db;

    public function __construct() {
        $this->db = Database::get();
        $this->ensureTable();
    }

    private function ensureTable(): void {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS BO_CALENDRIER (
                idcal INT AUTO_INCREMENT PRIMARY KEY,
                iddemande INT NULL,
                titre VARCHAR(150) NOT NULL,
                categorie VARCHAR(60) NOT NULL DEFAULT 'Rendez-vous',
                intervenant_nom VARCHAR(120) NULL,
                intervenant_tel VARCHAR(30) NULL,
                patient_nom VARCHAR(120) NULL,
                date_event DATE NOT NULL,
                heure_event VARCHAR(20) NULL,
                statut VARCHAR(40) NOT NULL DEFAULT 'Planifié',
                notes TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_cal_demande FOREIGN KEY(iddemande) REFERENCES DEMANDE_ASSISTANCE(iddemande) ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function forMonth(int $year, int $month): array {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));
        $s = $this->db->prepare('SELECT * FROM BO_CALENDRIER WHERE date_event BETWEEN ? AND ? ORDER BY date_event ASC, heure_event ASC');
        $s->execute([$start, $end]);
        return $s->fetchAll();
    }

    public function upcoming(int $limit = 30): array {
        $limit = max(1, min(100, $limit));
        return $this->db->query("SELECT * FROM BO_CALENDRIER ORDER BY date_event ASC, heure_event ASC LIMIT $limit")->fetchAll();
    }

    public function create(array $d): int {
        $s = $this->db->prepare(
            'INSERT INTO BO_CALENDRIER (iddemande, titre, categorie, intervenant_nom, intervenant_tel, patient_nom, date_event, heure_event, statut, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $idDem = !empty($d['iddemande']) ? (int)$d['iddemande'] : null;
        $s->execute([
            $idDem,
            trim((string)($d['titre'] ?? 'Rendez-vous')),
            trim((string)($d['categorie'] ?? 'Rendez-vous')),
            trim((string)($d['intervenant_nom'] ?? '')) ?: null,
            trim((string)($d['intervenant_tel'] ?? '')) ?: null,
            trim((string)($d['patient_nom'] ?? '')) ?: null,
            trim((string)($d['date_event'] ?? date('Y-m-d'))),
            trim((string)($d['heure_event'] ?? '')) ?: null,
            trim((string)($d['statut'] ?? 'Planifié')),
            trim((string)($d['notes'] ?? '')) ?: null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $statut): void {
        if (!in_array($statut, ['Planifié', 'Confirmé', 'Terminé', 'Annulé'], true)) return;
        $s = $this->db->prepare('UPDATE BO_CALENDRIER SET statut = ? WHERE idcal = ?');
        $s->execute([$statut, $id]);
    }

    public function delete(int $id): void {
        $s = $this->db->prepare('DELETE FROM BO_CALENDRIER WHERE idcal = ?');
        $s->execute([$id]);
    }
}
