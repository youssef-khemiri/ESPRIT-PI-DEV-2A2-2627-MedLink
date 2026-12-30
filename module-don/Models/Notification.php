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
                    WHERE ((target_token IS NULL AND id_user_dest IS NULL) OR target_token = ?';
            $params = [(string)$token];
            if ($userId !== null) {
                $sql .= ' OR id_user_dest = ?';
                $params[] = $userId;
            }
            $sql .= ')';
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
            $sql = 'SELECT COUNT(*) FROM notifications WHERE lu = 0 AND ((target_token IS NULL AND id_user_dest IS NULL) OR target_token = ?';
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
            $sql = 'UPDATE notifications SET lu = 1 WHERE lu = 0 AND ((target_token IS NULL AND id_user_dest IS NULL) OR target_token = ?';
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

    /** Prévient l'auteur d'un don ou d'une demande que l'administrateur l'a confirmé ou rejeté. */
    public static function decision(string $type, int $id, bool $ok): void
    {
        $row = $type === 'don' ? Don::find($id) : DemandeDon::find($id);
        if (!$row) {
            return;
        }
        $objet = $type === 'don' ? 'votre don' : 'votre demande de don';
        self::create([
            'id_dons'        => $type === 'don' ? $id : null,
            'type_notif'     => 'statut',
            'titre_don'      => $row['titre'],
            'nouveau_statut' => $ok ? 'accepte' : 'refuse',
            'message'        => ucfirst($objet) . " « {$row['titre']} » : " . ($ok ? 'confirmation effectuée.' : 'demande rejetée.'),
            'id_user_dest'   => $row['id_user'],
            'target_token'   => $row['owner_token'],
            'lien_url'       => url('front', $type, 'show', ['id' => $id]),
        ]);
    }

    /**
     * Nouvelle publication : prévient les membres concernés, c'est-à-dire ceux qui ont
     * une demande ouverte (pour un don) ou un don (pour une demande) dans la même catégorie.
     */
    public static function publication(string $type, int $id): void
    {
        $row = $type === 'don' ? Don::find($id) : DemandeDon::find($id);
        if (!$row) {
            return;
        }
        $sql = $type === 'don'
            ? "SELECT DISTINCT id_user, owner_token FROM demandes_dons WHERE id_cat = ? AND moderation_statut = 'approuve' AND statut NOT IN ('satisfaite','annulee')"
            : "SELECT DISTINCT id_user, owner_token FROM dons WHERE id_cat = ? AND statut NOT IN ('en_attente','refuse','cloture')";
        $st = Database::pdo()->prepare($sql);
        $st->execute([(int)$row['id_cat']]);

        $lien = url('front', $type, 'show', ['id' => $id]);
        $deja = Database::pdo()->prepare("SELECT 1 FROM notifications WHERE type_notif = 'publication' AND lien_url = ? AND target_token = ? LIMIT 1");
        $message = ($type === 'don' ? 'Nouveau don qui peut répondre à votre demande' : 'Nouvelle demande à laquelle votre don peut répondre')
            . " : « {$row['titre']} ».";

        foreach ($st->fetchAll() as $membre) {
            $token = (string)$membre['owner_token'];
            $estAuteur = $token === (string)$row['owner_token']
                || (!empty($row['id_user']) && (int)$membre['id_user'] === (int)$row['id_user']);
            if ($token === '' || $estAuteur) {
                continue;
            }
            $deja->execute([$lien, $token]);
            if ($deja->fetchColumn()) {
                continue;
            }
            self::create([
                'id_dons'        => $type === 'don' ? $id : null,
                'type_notif'     => 'publication',
                'titre_don'      => $row['titre'],
                'nouveau_statut' => 'accepte',
                'message'        => $message,
                'id_user_dest'   => $membre['id_user'],
                'target_token'   => $token,
                'lien_url'       => $lien,
            ]);
        }
    }

    public static function markRead(int $id): void
    {
        $st = Database::pdo()->prepare('UPDATE notifications SET lu = 1 WHERE id_notif = ?');
        $st->execute([$id]);
    }
}
