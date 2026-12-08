<?php
/**
 * Accès aux données de la table notifications (changements de statut et suivi email).
 *
 * Chaque notification est adressée au compte qui a publié le don (id_user -> users.id) :
 * un utilisateur ne voit et ne marque comme lues que ses propres notifications.
 * Sans $idUser (back office), les méthodes portent sur toutes les notifications.
 */
class Notification
{
    public static function create(array $d): void
    {
        $st = Database::pdo()->prepare(
            'INSERT INTO notifications (id_dons, id_user, titre_don, ancien_statut, nouveau_statut, message, email_dest, email_statut, email_detail)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['id_dons'],
            !empty($d['id_user']) ? (int)$d['id_user'] : null,
            $d['titre_don'],
            $d['ancien_statut'],
            $d['nouveau_statut'],
            $d['message'],
            $d['email_dest'],
            $d['email_statut'],
            $d['email_detail'],
        ]);
    }

    public static function recent(int $limit = 15, ?int $idUser = null): array
    {
        $limit = max(1, (int)$limit);
        if ($idUser === null) {
            return Database::pdo()
                ->query("SELECT * FROM notifications ORDER BY date_creation DESC, id_notif DESC LIMIT $limit")
                ->fetchAll();
        }
        $st = Database::pdo()->prepare(
            "SELECT * FROM notifications WHERE id_user = ? ORDER BY date_creation DESC, id_notif DESC LIMIT $limit"
        );
        $st->execute([$idUser]);
        return $st->fetchAll();
    }

    public static function unreadCount(?int $idUser = null): int
    {
        if ($idUser === null) {
            return (int)Database::pdo()
                ->query('SELECT COUNT(*) FROM notifications WHERE lu = 0')
                ->fetchColumn();
        }
        $st = Database::pdo()->prepare('SELECT COUNT(*) FROM notifications WHERE lu = 0 AND id_user = ?');
        $st->execute([$idUser]);
        return (int)$st->fetchColumn();
    }

    public static function markAllRead(?int $idUser = null): void
    {
        if ($idUser === null) {
            Database::pdo()->exec('UPDATE notifications SET lu = 1 WHERE lu = 0');
            return;
        }
        $st = Database::pdo()->prepare('UPDATE notifications SET lu = 1 WHERE lu = 0 AND id_user = ?');
        $st->execute([$idUser]);
    }

    public static function markRead(int $id): void
    {
        $st = Database::pdo()->prepare('UPDATE notifications SET lu = 1 WHERE id_notif = ?');
        $st->execute([$id]);
    }
}
