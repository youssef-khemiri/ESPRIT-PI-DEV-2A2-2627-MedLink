<?php
/**
 * Accès aux données de la table notifications (statuts, réservations, expirations, rendez-vous, messages).
 */
class Notification
{
    public static function create(array $d, ?PDO $pdo = null): void
    {
        $conn = $pdo ?? Database::pdo();
        $st = $conn->prepare(
            'INSERT INTO notifications
             (id_dons, type_notif, titre_don, ancien_statut, nouveau_statut, message, email_dest, email_statut, email_detail, id_user_dest, target_token, lien_url)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['id_dons'] ?? null,
            $d['type_notif'] ?? 'statut',
            $d['titre_don'],
            $d['ancien_statut'] ?? null,
            $d['nouveau_statut'],
            $d['message'],
            $d['email_dest'] ?? null,
            $d['email_statut'] ?? 'aucun_email',
            $d['email_detail'] ?? null,
            $d['id_user_dest'] ?? null,
            $d['target_token'] ?? null,
            $d['lien_url'] ?? null,
        ]);
    }

    public static function recent(int $limit = 15, ?int $userId = null, ?string $token = null): array
    {
        $limit = max(1, (int)$limit);
        if ($userId !== null || ($token !== null && $token !== '')) {
            $sql = 'SELECT * FROM notifications
                    WHERE target_token IS NULL OR target_token = ?';
            $params = [(string)$token];
            if ($userId !== null) {
                $sql .= ' OR id_user_dest = ?';
                $params[] = $userId;
            }
            $sql .= " ORDER BY date_creation DESC, id_notif DESC LIMIT $limit";
            $st = Database::pdo()->prepare($sql);
            $st->execute($params);
            return $st->fetchAll();
        }

        return Database::pdo()
            ->query("SELECT * FROM notifications ORDER BY date_creation DESC, id_notif DESC LIMIT $limit")
            ->fetchAll();
    }

    public static function unreadCount(?int $userId = null, ?string $token = null): int
    {
        if ($userId !== null || ($token !== null && $token !== '')) {
            $sql = 'SELECT COUNT(*) FROM notifications WHERE lu = 0 AND (target_token IS NULL OR target_token = ?';
            $params = [(string)$token];
            if ($userId !== null) {
                $sql .= ' OR id_user_dest = ?';
                $params[] = $userId;
            }
            $sql .= ')';
            $st = Database::pdo()->prepare($sql);
            $st->execute($params);
            return (int)$st->fetchColumn();
        }

        return (int)Database::pdo()
            ->query('SELECT COUNT(*) FROM notifications WHERE lu = 0')
            ->fetchColumn();
    }

    public static function markAllRead(?int $userId = null, ?string $token = null): void
    {
        if ($userId !== null || ($token !== null && $token !== '')) {
            $sql = 'UPDATE notifications SET lu = 1 WHERE lu = 0 AND (target_token IS NULL OR target_token = ?';
            $params = [(string)$token];
            if ($userId !== null) {
                $sql .= ' OR id_user_dest = ?';
                $params[] = $userId;
            }
            $sql .= ')';
            Database::pdo()->prepare($sql)->execute($params);
            return;
        }
        Database::pdo()->exec('UPDATE notifications SET lu = 1 WHERE lu = 0');
    }

    public static function markRead(int $id): void
    {
        $st = Database::pdo()->prepare('UPDATE notifications SET lu = 1 WHERE id_notif = ?');
        $st->execute([$id]);
    }
}
