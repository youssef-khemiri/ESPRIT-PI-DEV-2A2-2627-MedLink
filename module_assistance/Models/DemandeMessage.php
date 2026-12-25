<?php
class DemandeMessage {
    private $db;

    public function __construct() {
        $this->db = Database::get();
        $this->ensureTable();
    }

    private function ensureTable(): void {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS DEMANDE_MESSAGE (
                idmessage INT AUTO_INCREMENT PRIMARY KEY,
                iddemande INT NOT NULL,
                sender_role ENUM('client','admin') NOT NULL,
                message TEXT NOT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_demande_msg FOREIGN KEY(iddemande) REFERENCES DEMANDE_ASSISTANCE(iddemande) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function forDemande(int $idDemande): array {
        $stmt = $this->db->prepare('SELECT * FROM DEMANDE_MESSAGE WHERE iddemande = ? ORDER BY idmessage ASC');
        $stmt->execute([$idDemande]);
        return $stmt->fetchAll();
    }

    public function send(int $idDemande, string $senderRole, string $message): void {
        $role = $senderRole === 'admin' ? 'admin' : 'client';
        $message = trim($message);
        if ($idDemande <= 0 || $message === '') {
            return;
        }
        $stmt = $this->db->prepare('INSERT INTO DEMANDE_MESSAGE (iddemande, sender_role, message) VALUES (?, ?, ?)');
        $stmt->execute([$idDemande, $role, $message]);
    }

    public function markReadByRole(int $idDemande, string $viewerRole): void {
        $otherRole = $viewerRole === 'admin' ? 'client' : 'admin';
        $stmt = $this->db->prepare('UPDATE DEMANDE_MESSAGE SET is_read = 1 WHERE iddemande = ? AND sender_role = ? AND is_read = 0');
        $stmt->execute([$idDemande, $otherRole]);
    }

    public function unreadCountsForAdmin(): array {
        $rows = $this->db->query("SELECT iddemande, COUNT(*) AS total FROM DEMANDE_MESSAGE WHERE sender_role = 'client' AND is_read = 0 GROUP BY iddemande")->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['iddemande']] = (int)$r['total'];
        }
        return $map;
    }
}
