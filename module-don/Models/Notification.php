<?php
/**
 * Accès aux données de la table notifications (changements de statut et suivi email).
 */
class Notification
{
    public static function create(array $d): void
    {
        $st = Database::pdo()->prepare(
            'INSERT INTO notifications (id_dons, titre_don, ancien_statut, nouveau_statut, message, email_dest, email_statut, email_detail)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['id_dons'],
            $d['titre_don'],
            $d['ancien_statut'],
            $d['nouveau_statut'],
            $d['message'],
            $d['email_dest'],
            $d['email_statut'],
            $d['email_detail'],
        ]);
    }

    public static function recent(int $limit = 15): array
    {
        $limit = max(1, (int)$limit);
        return Database::pdo()
            ->query("SELECT * FROM notifications ORDER BY date_creation DESC, id_notif DESC LIMIT $limit")
            ->fetchAll();
    }

    public static function unreadCount(): int
    {
        return (int)Database::pdo()
            ->query('SELECT COUNT(*) FROM notifications WHERE lu = 0')
            ->fetchColumn();
    }

    public static function markAllRead(): void
    {
        Database::pdo()->exec('UPDATE notifications SET lu = 1 WHERE lu = 0');
    }

    public static function markRead(int $id): void
    {
        $st = Database::pdo()->prepare('UPDATE notifications SET lu = 1 WHERE id_notif = ?');
        $st->execute([$id]);
    }
}
