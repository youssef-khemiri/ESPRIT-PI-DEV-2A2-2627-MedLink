<?php
/**
 * Messagerie interne sécurisée (donateur <-> bénéficiaire et utilisateur <-> administrateur).
 */
class Messagerie
{
    public const SUPPORT_CATEGORIES = [
        'question'    => 'Question générale',
        'probleme'    => 'Problème technique / litige',
        'signalement' => 'Signalement d\'une annonce',
        'assistance'  => 'Demande d\'assistance',
    ];

    public const STATUTS = [
        'ouvert'   => 'Ouvert',
        'en_cours' => 'En cours',
        'resolu'   => 'Résolu',
        'ferme'    => 'Fermé',
    ];

    public static function startOrReuseExchange(array $data): int
    {
        $pdo  = Database::pdo();
        $type = $data['type']; // 'don_echange' ou 'demande_echange'
        $idDon = !empty($data['id_dons']) ? (int)$data['id_dons'] : null;
        $idDem = !empty($data['id_demande']) ? (int)$data['id_demande'] : null;

        // Réutiliser une conversation existante entre mêmes parties sur le même objet
        $sql = 'SELECT id_conv FROM conversations WHERE type = ? AND initiateur_token = ?';
        $params = [$type, $data['initiateur_token']];
        if ($idDon) {
            $sql .= ' AND id_dons = ?';
            $params[] = $idDon;
        } elseif ($idDem) {
            $sql .= ' AND id_demande = ?';
            $params[] = $idDem;
        }
        $sql .= ' LIMIT 1';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $existingId = $st->fetchColumn();
        if ($existingId) {
            self::addMessage((int)$existingId, [
                'role'    => $data['expediteur_role'] ?? 'utilisateur',
                'token'   => $data['initiateur_token'],
                'id_user' => $data['initiateur_id_user'] ?? null,
                'name'    => $data['initiateur_nom'],
                'contenu' => $data['message'],
            ]);
            return (int)$existingId;
        }

        $pdo->beginTransaction();
        try {
            $stIns = $pdo->prepare(
                'INSERT INTO conversations (
                    type, id_dons, id_demande, sujet, categorie_support,
                    initiateur_token, initiateur_id_user, initiateur_nom,
                    destinataire_token, destinataire_id_user, destinataire_nom, statut
                ) VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stIns->execute([
                $type,
                $idDon,
                $idDem,
                $data['sujet'],
                $data['initiateur_token'],
                $data['initiateur_id_user'] ?? null,
                $data['initiateur_nom'],
                $data['destinataire_token'] ?? null,
                $data['destinataire_id_user'] ?? null,
                $data['destinataire_nom'] ?? 'Membre MEDLink',
                'ouvert',
            ]);
            $convId = (int)$pdo->lastInsertId();

            self::insertMessage($pdo, $convId, [
                'role'    => $data['expediteur_role'] ?? 'utilisateur',
                'token'   => $data['initiateur_token'],
                'id_user' => $data['initiateur_id_user'] ?? null,
                'name'    => $data['initiateur_nom'],
                'contenu' => $data['message'],
            ], true, false, false);

            Notification::create([
                'id_dons'        => $idDon,
                'type_notif'     => 'message',
                'titre_don'      => $data['sujet'],
                'ancien_statut'  => null,
                'nouveau_statut' => 'ouvert',
                'message'        => "Nouveau message de {$data['initiateur_nom']} concernant « {$data['sujet']} ».",
                'id_user_dest'   => $data['destinataire_id_user'] ?? null,
                'target_token'   => $data['destinataire_token'] ?? null,
                'lien_url'       => url('front', 'messagerie', 'show', ['id' => $convId]),
            ], $pdo);

            $pdo->commit();
            return $convId;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function createSupportTicket(array $data): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stIns = $pdo->prepare(
                "INSERT INTO conversations (
                    type, id_dons, id_demande, sujet, categorie_support,
                    initiateur_token, initiateur_id_user, initiateur_nom,
                    destinataire_token, destinataire_id_user, destinataire_nom, statut
                ) VALUES ('support_admin', ?, ?, ?, ?, ?, ?, ?, NULL, NULL, 'Administration MEDLink', 'ouvert')"
            );
            $stIns->execute([
                !empty($data['id_dons']) ? (int)$data['id_dons'] : null,
                !empty($data['id_demande']) ? (int)$data['id_demande'] : null,
                $data['sujet'],
                $data['categorie_support'] ?? 'question',
                $data['initiateur_token'],
                $data['initiateur_id_user'] ?? null,
                $data['initiateur_nom'],
            ]);
            $convId = (int)$pdo->lastInsertId();

            self::insertMessage($pdo, $convId, [
                'role'    => 'utilisateur',
                'token'   => $data['initiateur_token'],
                'id_user' => $data['initiateur_id_user'] ?? null,
                'name'    => $data['initiateur_nom'],
                'contenu' => $data['message'],
            ], true, true, false);

            $pdo->commit();
            return $convId;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function addMessage(int $idConv, array $msg): void
    {
        $pdo  = Database::pdo();
        $conv = self::findConversation($idConv);
        if (!$conv) {
            throw new RuntimeException('Conversation introuvable.');
        }

        $isAdminSender = ($msg['role'] ?? '') === 'admin';
        $isInitSender  = !$isAdminSender && AuthContext::owns(
            $conv['initiateur_id_user'] !== null ? (int)$conv['initiateur_id_user'] : null,
            $conv['initiateur_token']
        );

        self::insertMessage($pdo, $idConv, $msg, $isInitSender, !$isInitSender && !$isAdminSender, $isAdminSender);

        $newStatut = ($isAdminSender && $conv['statut'] === 'ouvert') ? 'en_cours' : $conv['statut'];
        $pdo->prepare('UPDATE conversations SET date_dernier_msg = NOW(), statut = ? WHERE id_conv = ?')
            ->execute([$newStatut, $idConv]);

        if ($isAdminSender) {
            Notification::create([
                'id_dons'        => $conv['id_dons'] ? (int)$conv['id_dons'] : null,
                'type_notif'     => 'message',
                'titre_don'      => $conv['sujet'],
                'ancien_statut'  => $conv['statut'],
                'nouveau_statut' => $newStatut,
                'message'        => "Réponse de l'administrateur sur « {$conv['sujet']} ».",
                'id_user_dest'   => $conv['initiateur_id_user'] ?? null,
                'target_token'   => $conv['initiateur_token'],
                'lien_url'       => url('front', 'messagerie', 'show', ['id' => $idConv]),
            ], $pdo);
        } else {
            $targetToken = $isInitSender ? $conv['destinataire_token'] : $conv['initiateur_token'];
            $targetUid   = $isInitSender ? $conv['destinataire_id_user'] : $conv['initiateur_id_user'];
            if ($targetToken || $targetUid) {
                Notification::create([
                    'id_dons'        => $conv['id_dons'] ? (int)$conv['id_dons'] : null,
                    'type_notif'     => 'message',
                    'titre_don'      => $conv['sujet'],
                    'ancien_statut'  => null,
                    'nouveau_statut' => $conv['statut'],
                    'message'        => "Nouveau message de {$msg['name']} dans « {$conv['sujet']} ».",
                    'id_user_dest'   => $targetUid ? (int)$targetUid : null,
                    'target_token'   => $targetToken,
                    'lien_url'       => url('front', 'messagerie', 'show', ['id' => $idConv]),
                ], $pdo);
            }
        }
    }

    private static function insertMessage(PDO $pdo, int $idConv, array $msg, bool $luInit, bool $luDest, bool $luAdmin): void
    {
        $st = $pdo->prepare(
            'INSERT INTO messages (id_conv, expediteur_role, expediteur_token, expediteur_id_user, expediteur_nom, contenu, lu_initiateur, lu_destinataire, lu_admin)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $idConv,
            $msg['role'] ?? 'utilisateur',
            $msg['token'] ?? null,
            $msg['id_user'] ?? null,
            mb_strimwidth((string)($msg['name'] ?? 'Utilisateur'), 0, 120, ''),
            trim((string)$msg['contenu']),
            $luInit ? 1 : 0,
            $luDest ? 1 : 0,
            $luAdmin ? 1 : 0,
        ]);
    }

    public static function findConversation(int $idConv): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT c.*, d.titre AS don_titre, dm.titre AS demande_titre
             FROM conversations c
             LEFT JOIN dons d ON d.id_dons = c.id_dons
             LEFT JOIN demandes_dons dm ON dm.id_demande = c.id_demande
             WHERE c.id_conv = ?'
        );
        $st->execute([$idConv]);
        return $st->fetch() ?: null;
    }

    public static function canAccess(array $conv, ?int $userId, string $token, bool $isAdmin): bool
    {
        if ($isAdmin) {
            return true;
        }
        $isInit = ($conv['initiateur_token'] !== '' && hash_equals((string)$conv['initiateur_token'], $token))
            || ($userId !== null && !empty($conv['initiateur_id_user']) && (int)$conv['initiateur_id_user'] === $userId);
        $isDest = (!empty($conv['destinataire_token']) && hash_equals((string)$conv['destinataire_token'], $token))
            || ($userId !== null && !empty($conv['destinataire_id_user']) && (int)$conv['destinataire_id_user'] === $userId);
        return $isInit || $isDest;
    }

    public static function messages(int $idConv): array
    {
        $st = Database::pdo()->prepare(
            'SELECT * FROM messages WHERE id_conv = ? ORDER BY date_envoi ASC, id_msg ASC'
        );
        $st->execute([$idConv]);
        return $st->fetchAll();
    }

    public static function markConversationRead(array $conv, ?int $userId, string $token, bool $isAdmin): void
    {
        $idConv = (int)$conv['id_conv'];
        $pdo = Database::pdo();
        if ($isAdmin) {
            $pdo->prepare('UPDATE messages SET lu_admin = 1 WHERE id_conv = ? AND lu_admin = 0')->execute([$idConv]);
            return;
        }
        $isInit = ($conv['initiateur_token'] !== '' && hash_equals((string)$conv['initiateur_token'], $token))
            || ($userId !== null && !empty($conv['initiateur_id_user']) && (int)$conv['initiateur_id_user'] === $userId);
        if ($isInit) {
            $pdo->prepare('UPDATE messages SET lu_initiateur = 1 WHERE id_conv = ? AND lu_initiateur = 0')->execute([$idConv]);
        } else {
            $pdo->prepare('UPDATE messages SET lu_destinataire = 1 WHERE id_conv = ? AND lu_destinataire = 0')->execute([$idConv]);
        }
    }

    public static function userConversations(?int $userId, string $token): array
    {
        $where  = ['c.initiateur_token = ?', 'c.destinataire_token = ?'];
        $params = [$token, $token];
        if ($userId !== null && $userId > 0) {
            $where[]  = 'c.initiateur_id_user = ?';
            $params[] = $userId;
            $where[]  = 'c.destinataire_id_user = ?';
            $params[] = $userId;
        }
        $sql = 'SELECT c.*, d.titre AS don_titre, dm.titre AS demande_titre,
                       (SELECT m.contenu FROM messages m WHERE m.id_conv = c.id_conv ORDER BY m.date_envoi DESC, m.id_msg DESC LIMIT 1) AS dernier_message
                FROM conversations c
                LEFT JOIN dons d ON d.id_dons = c.id_dons
                LEFT JOIN demandes_dons dm ON dm.id_demande = c.id_demande
                WHERE (' . implode(' OR ', $where) . ')
                ORDER BY c.date_dernier_msg DESC, c.id_conv DESC';
        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function adminConversations(?string $type = null): array
    {
        $where = '';
        $params = [];
        if ($type !== null && in_array($type, ['support_admin', 'don_echange', 'demande_echange'], true)) {
            $where = 'WHERE c.type = ?';
            $params[] = $type;
        }
        $sql = "SELECT c.*, d.titre AS don_titre, dm.titre AS demande_titre,
                       (SELECT COUNT(*) FROM messages m WHERE m.id_conv = c.id_conv AND m.lu_admin = 0) AS non_lus_admin,
                       (SELECT m.contenu FROM messages m WHERE m.id_conv = c.id_conv ORDER BY m.date_envoi DESC, m.id_msg DESC LIMIT 1) AS dernier_message
                FROM conversations c
                LEFT JOIN dons d ON d.id_dons = c.id_dons
                LEFT JOIN demandes_dons dm ON dm.id_demande = c.id_demande
                {$where}
                ORDER BY non_lus_admin DESC, c.date_dernier_msg DESC, c.id_conv DESC";
        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function updateStatut(int $idConv, string $statut): void
    {
        if (!isset(self::STATUTS[$statut])) {
            return;
        }
        Database::pdo()->prepare('UPDATE conversations SET statut = ? WHERE id_conv = ?')
            ->execute([$statut, $idConv]);
    }

    public static function adminUnreadCount(): int
    {
        return (int)Database::pdo()
            ->query("SELECT COUNT(*) FROM messages m INNER JOIN conversations c ON c.id_conv = m.id_conv WHERE c.type = 'support_admin' AND m.lu_admin = 0")
            ->fetchColumn();
    }
}
