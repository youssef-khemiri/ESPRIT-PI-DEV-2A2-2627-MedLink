
<?php
class Notification {
    private $db;

    public function __construct() {
        $this->db = Database::get();
        $this->ensureTable();
    }

    private function ensureTable(): void {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS NOTIFICATION (
                idnotification INT AUTO_INCREMENT PRIMARY KEY,
                iddemande INT NOT NULL,
                idpatient INT NOT NULL,
                titre VARCHAR(150) NOT NULL,
                message TEXT NOT NULL,
                ancien_statut VARCHAR(30) NULL,
                nouveau_statut VARCHAR(30) NOT NULL,
                type_notif ENUM('accepted','status_change','admin_message') NOT NULL DEFAULT 'status_change',
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_demande_notif FOREIGN KEY(iddemande) REFERENCES DEMANDE_ASSISTANCE(iddemande) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        try {
            $col = $this->db->query("SHOW COLUMNS FROM NOTIFICATION LIKE 'type_notif'")->fetch();
            if ($col && strpos((string)($col['Type'] ?? ''), 'admin_message') === false) {
                $this->db->exec("ALTER TABLE NOTIFICATION MODIFY type_notif ENUM('accepted','status_change','admin_message') NOT NULL DEFAULT 'status_change'");
            }
        } catch (Throwable $e) {
            // Ne pas interrompre l'affichage si la vérification échoue.
        }
    }

    private function userNotificationQuery(): string {
        return "SELECT n.*, d.type_assistance, p.nom, p.prenom
                FROM NOTIFICATION n
                INNER JOIN PATIENT p ON p.idpatient = n.idpatient
                INNER JOIN DEMANDE_ASSISTANCE d ON d.iddemande = n.iddemande
                WHERE p.iduser = ?";
    }

    public function createForAdminMessage(array $demande, string $messageText): void {
        $idDemande = (int)$demande['iddemande'];
        $idPatient = (int)$demande['idpatient'];
        $titre = "Nouveau message (#$idDemande)";

        $preview = mb_strlen($messageText, 'UTF-8') > 110
            ? mb_substr($messageText, 0, 110, 'UTF-8') . '…'
            : $messageText;

        $message = "L'administration vous a répondu concernant votre demande #$idDemande : « $preview »";

        $stmt = $this->db->prepare(
            'INSERT INTO NOTIFICATION
             (iddemande, idpatient, titre, message, ancien_statut, nouveau_statut, type_notif)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $idDemande,
            $idPatient,
            $titre,
            $message,
            (string)$demande['statut'],
            (string)$demande['statut'],
            'admin_message'
        ]);
    }

    public function createForStatusChange(array $demande, string $oldStatus, string $newStatus): void {
        $idDemande = (int)$demande['iddemande'];
        $idPatient = (int)$demande['idpatient'];
        $type = $demande['type_assistance'] ?? 'Assistance';

        if ($newStatus === 'En cours') {
            $typeNotif = 'accepted';
            $titre = "Demande #$idDemande acceptée";
            $message = "Bonne nouvelle ! Votre demande d'assistance ($type) #$idDemande a été acceptée et est maintenant en cours de prise en charge.";
        } elseif ($newStatus === 'Traitée') {
            $typeNotif = 'accepted';
            $titre = "Demande #$idDemande traitée";
            $message = "Votre demande d'assistance ($type) #$idDemande a été entièrement traitée par notre équipe.";
        } elseif ($newStatus === 'Refusée') {
            $typeNotif = 'status_change';
            $titre = "Demande #$idDemande refusée";
            $message = "Le statut de votre demande ($type) #$idDemande est passé de « $oldStatus » à « Refusée ».";
        } else {
            $typeNotif = 'status_change';
            $titre = "Statut mis à jour (#$idDemande)";
            $message = "Le statut de votre demande ($type) #$idDemande est passé de « $oldStatus » à « $newStatus ».";
        }

        $stmt = $this->db->prepare(
            'INSERT INTO NOTIFICATION
             (iddemande, idpatient, titre, message, ancien_statut, nouveau_statut, type_notif)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $idDemande,
            $idPatient,
            $titre,
            $message,
            $oldStatus,
            $newStatus,
            $typeNotif
        ]);
    }

    public function createForWorkflow(
        int $idDemande,
        int $idPatient,
        string $titre,
        string $message,
        string $newStatus,
        string $typeNotif = 'status_change'
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO NOTIFICATION
             (iddemande, idpatient, titre, message, ancien_statut, nouveau_statut, type_notif)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $idDemande,
            $idPatient,
            $titre,
            $message,
            '',
            mb_substr($newStatus, 0, 30, 'UTF-8'),
            $typeNotif
        ]);
    }

    // =====================================================
    // MÉTHODES BACK OFFICE : accès global réservé aux admins
    // =====================================================

    public function all(int $limit = 50): array {
        $limit = max(1, min(200, $limit));

        $sql = "SELECT n.*, d.type_assistance, p.nom, p.prenom
                FROM NOTIFICATION n
                JOIN DEMANDE_ASSISTANCE d ON d.iddemande = n.iddemande
                JOIN PATIENT p ON p.idpatient = n.idpatient
                ORDER BY n.idnotification DESC
                LIMIT $limit";

        return $this->db->query($sql)->fetchAll();
    }

    public function unreadCount(): int {
        return (int)$this->db
            ->query('SELECT COUNT(*) FROM NOTIFICATION WHERE is_read = 0')
            ->fetchColumn();
    }

    public function latestUnread(int $limit = 3): array {
        $limit = max(1, min(10, $limit));

        $sql = "SELECT n.idnotification, n.iddemande, n.titre, n.message,
                       n.nouveau_statut, n.type_notif, n.created_at
                FROM NOTIFICATION n
                WHERE n.is_read = 0
                ORDER BY n.idnotification DESC
                LIMIT $limit";

        return $this->db->query($sql)->fetchAll();
    }

    public function markAsRead(int $id): void {
        $stmt = $this->db->prepare(
            'UPDATE NOTIFICATION SET is_read = 1 WHERE idnotification = ?'
        );
        $stmt->execute([$id]);
    }

    public function markAllAsRead(): void {
        $this->db->exec(
            'UPDATE NOTIFICATION SET is_read = 1 WHERE is_read = 0'
        );
    }

    // =====================================================
    // MÉTHODES FRONT OFFICE : accès limité à l'utilisateur
    // =====================================================

    public function allByUser(int $userId, int $limit = 50): array {
        $limit = max(1, min(200, $limit));

        $stmt = $this->db->prepare(
            $this->userNotificationQuery() .
            " ORDER BY n.idnotification DESC LIMIT $limit"
        );

        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    public function unreadCountByUser(int $userId): int {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM NOTIFICATION n
             INNER JOIN PATIENT p ON p.idpatient = n.idpatient
             WHERE p.iduser = ? AND n.is_read = 0"
        );

        $stmt->execute([$userId]);

        return (int)$stmt->fetchColumn();
    }

    public function latestUnreadByUser(int $userId, int $limit = 3): array {
        $limit = max(1, min(10, $limit));

        $stmt = $this->db->prepare(
            "SELECT n.idnotification, n.iddemande, n.titre, n.message,
                    n.nouveau_statut, n.type_notif, n.created_at
             FROM NOTIFICATION n
             INNER JOIN PATIENT p ON p.idpatient = n.idpatient
             WHERE p.iduser = ? AND n.is_read = 0
             ORDER BY n.idnotification DESC
             LIMIT $limit"
        );

        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    public function markAsReadByUser(int $id, int $userId): void {
        $stmt = $this->db->prepare(
            "UPDATE NOTIFICATION n
             INNER JOIN PATIENT p ON p.idpatient = n.idpatient
             SET n.is_read = 1
             WHERE n.idnotification = ? AND p.iduser = ?"
        );

        $stmt->execute([$id, $userId]);
    }

    public function markAllAsReadByUser(int $userId): void {
        $stmt = $this->db->prepare(
            "UPDATE NOTIFICATION n
             INNER JOIN PATIENT p ON p.idpatient = n.idpatient
             SET n.is_read = 1
             WHERE p.iduser = ? AND n.is_read = 0"
        );

        $stmt->execute([$userId]);
    }
}
