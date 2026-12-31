<?php
/**
 * Réservations temporaires 24h avec gestion transactionnelle, expiration serveur et notifications.
 */
class Reservation
{
    public const STATUTS = [
        'active'    => 'Active',
        'confirmee' => 'Confirmée (récupérée)',
        'expiree'   => 'Expirée',
        'annulee'   => 'Annulée',
    ];

    /** Décision de l'administrateur, ajoutée à la table à la première visite. */
    public static function ensureValidationColumn(): void
    {
        $pdo = Database::pdo();
        if (!$pdo->query("SHOW COLUMNS FROM reservations LIKE 'validation_admin'")->fetch()) {
            $pdo->exec("ALTER TABLE reservations ADD validation_admin ENUM('en_attente','confirmee','rejetee') NOT NULL DEFAULT 'en_attente'");
        }
    }

    public static function decideByAdmin(int $idReservation, bool $ok, array $actor): void
    {
        if (!$ok) {
            self::cancel($idReservation, $actor);   // libère la quantité
            Database::pdo()->prepare("UPDATE reservations SET validation_admin = 'rejetee' WHERE id_reservation = ?")->execute([$idReservation]);
            return;
        }
        // Les 24 h pour récupérer le don commencent à la confirmation.
        $st = Database::pdo()->prepare(
            "UPDATE reservations SET validation_admin = 'confirmee', date_expiration = DATE_ADD(NOW(), INTERVAL 24 HOUR), notifie_avant_expiration = 0
             WHERE id_reservation = ? AND statut = 'active'"
        );
        $st->execute([$idReservation]);
        if (!$st->rowCount()) {
            throw new RuntimeException('Cette réservation n\'est plus active.');
        }
    }

    /**
     * Exécute côté serveur :
     * 1) Libération automatique des réservations expirées (> 24h)
     * 2) Envoi d'une notification de rappel avant expiration (< 3h restantes)
     */
    public static function processLifecycle(): void
    {
        $pdo = Database::pdo();

        // 1. Expiration automatique
        $expiredIds = $pdo->query(
            "SELECT id_reservation FROM reservations WHERE statut = 'active' AND date_expiration <= NOW()"
        )->fetchAll(PDO::FETCH_COLUMN);

        foreach ($expiredIds as $idRes) {
            self::expireOne((int)$idRes);
        }

        // 2. Notification avant expiration (dans les 3 dernières heures avant expiration)
        $soonRows = $pdo->query(
            "SELECT r.*, d.titre AS don_titre
             FROM reservations r
             INNER JOIN dons d ON d.id_dons = r.id_dons
             WHERE r.statut = 'active'
               AND r.notifie_avant_expiration = 0
               AND r.date_expiration > NOW()
               AND r.date_expiration <= DATE_ADD(NOW(), INTERVAL 3 HOUR)"
        )->fetchAll();

        foreach ($soonRows as $r) {
            $upd = $pdo->prepare('UPDATE reservations SET notifie_avant_expiration = 1 WHERE id_reservation = ? AND notifie_avant_expiration = 0');
            $upd->execute([(int)$r['id_reservation']]);
            if ($upd->rowCount() > 0) {
                $msg = "Votre réservation pour « {$r['don_titre']} » ({$r['quantite_reservee']} unité(s)) expire bientôt (" . date('d/m H:i', strtotime($r['date_expiration'])) . '). Pensez à confirmer la récupération.';
                $emailStatut = 'aucun_email';
                $emailDetail = null;
                if (!empty($r['email_beneficiaire']) && class_exists('Mailer')) {
                    $mailRes = Mailer::sendStatusNotification(
                        $r['email_beneficiaire'],
                        $r['don_titre'],
                        'en_attente',
                        'Rappel expiration réservation',
                        $msg
                    );
                    $emailStatut = $mailRes['statut'];
                    $emailDetail = $mailRes['detail'];
                }
                Notification::create([
                    'id_dons'        => (int)$r['id_dons'],
                    'type_notif'     => 'expiration',
                    'titre_don'      => $r['don_titre'],
                    'ancien_statut'  => 'reserve',
                    'nouveau_statut' => 'reserve',
                    'message'        => $msg,
                    'email_dest'     => $r['email_beneficiaire'] ?? null,
                    'email_statut'   => $emailStatut,
                    'email_detail'   => $emailDetail,
                    'id_user_dest'   => $r['id_user_beneficiaire'] ?? null,
                    'target_token'   => $r['claimer_token'],
                    'lien_url'       => url('front', 'don', 'show', ['id' => (int)$r['id_dons']]),
                ]);
            }
        }
    }

    private static function expireOne(int $idReservation): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM reservations WHERE id_reservation = ? FOR UPDATE');
            $st->execute([$idReservation]);
            $res = $st->fetch();
            if (!$res || $res['statut'] !== 'active') {
                $pdo->rollBack();
                return;
            }

            $pdo->prepare("UPDATE reservations SET statut = 'expiree', date_liberation = NOW() WHERE id_reservation = ?")
                ->execute([$idReservation]);

            $calc = Don::recalculateQuantitiesAndStatus($pdo, (int)$res['id_dons']);
            $don  = Don::find((int)$res['id_dons']);

            DonHistorique::log(
                (int)$res['id_dons'],
                'reservation_expiree',
                $calc['ancien_statut'] ?? 'reserve',
                $calc['nouveau_statut'] ?? 'accepte',
                ['id_user' => null, 'name' => 'Système (expiration 24h)', 'role' => 'system'],
                "Réservation #{$idReservation} expirée automatiquement : {$res['quantite_reservee']} unité(s) remise(s) en disponibilité.",
                $pdo
            );

            if ($don) {
                Notification::create([
                    'id_dons'        => (int)$res['id_dons'],
                    'type_notif'     => 'expiration',
                    'titre_don'      => $don['titre'],
                    'ancien_statut'  => $calc['ancien_statut'] ?? 'reserve',
                    'nouveau_statut' => $calc['nouveau_statut'] ?? 'accepte',
                    'message'        => "La réservation de {$res['nom_beneficiaire']} pour « {$don['titre']} » a expiré après 24h. La quantité est de nouveau disponible.",
                    'email_dest'     => $don['email_donateur'] ?? null,
                    'email_statut'   => 'aucun_email',
                    'id_user_dest'   => $don['id_user'] ?? null,
                    'target_token'   => $don['owner_token'] ?? null,
                    'lien_url'       => url('front', 'don', 'show', ['id' => (int)$res['id_dons']]),
                ], $pdo);
            }

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    /**
     * Crée une réservation temporaire de 24h dans une transaction SQL avec verrouillage FOR UPDATE.
     */
    public static function reserve(int $idDon, int $quantite, array $claimer): int
    {
        if ($quantite < 1) {
            throw new RuntimeException('La quantité à réserver doit être au moins de 1.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            // Verrouiller la ligne du don contre les accès concurrents
            $stDon = $pdo->prepare('SELECT * FROM dons WHERE id_dons = ? FOR UPDATE');
            $stDon->execute([$idDon]);
            $don = $stDon->fetch();
            if (!$don) {
                throw new RuntimeException('Don introuvable.');
            }

            // Libérer d'abord toute réservation expirée sur ce don
            $stExp = $pdo->prepare("SELECT id_reservation FROM reservations WHERE id_dons = ? AND statut = 'active' AND date_expiration <= NOW() FOR UPDATE");
            $stExp->execute([$idDon]);
            $expRows = $stExp->fetchAll(PDO::FETCH_COLUMN);
            if ($expRows) {
                $pdo->prepare("UPDATE reservations SET statut = 'expiree', date_liberation = NOW() WHERE id_dons = ? AND statut = 'active' AND date_expiration <= NOW()")
                    ->execute([$idDon]);
            }

            $calc = Don::recalculateQuantitiesAndStatus($pdo, $idDon);
            $available = (int)($calc['quantite_disponible'] ?? 0);
            $currentStatut = (string)($calc['nouveau_statut'] ?? $don['statut']);

            if (in_array($currentStatut, ['en_attente', 'refuse', 'distribue', 'cloture'], true)) {
                throw new RuntimeException('Ce don n\'est pas disponible à la réservation (statut actuel : ' . (Don::STATUTS[$currentStatut] ?? $currentStatut) . ').');
            }

            if ((string)$don['moderation_statut'] === 'en_attente_moderation' || (string)$don['moderation_statut'] === 'rejete') {
                throw new RuntimeException('Ce don est actuellement en attente de modération.');
            }

            if ($available <= 0) {
                throw new RuntimeException('Aucune quantité disponible pour ce don : une réservation active couvre déjà la quantité restante.');
            }

            if ($quantite > $available) {
                throw new RuntimeException("Quantité demandée ({$quantite}) supérieure à la quantité disponible ({$available}).");
            }

            $stIns = $pdo->prepare(
                "INSERT INTO reservations (
                    id_dons, id_user_beneficiaire, claimer_token, nom_beneficiaire,
                    email_beneficiaire, telephone_beneficiaire, quantite_reservee,
                    statut, commentaire, date_reservation, date_expiration
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW(), DATE_ADD(NOW(), INTERVAL 24 HOUR))"
            );
            $stIns->execute([
                $idDon,
                $claimer['id_user'] ?? null,
                $claimer['token'],
                $claimer['nom_beneficiaire'],
                $claimer['email_beneficiaire'] ?? null,
                $claimer['telephone_beneficiaire'] ?? null,
                $quantite,
                $claimer['commentaire'] ?? null,
            ]);
            $resId = (int)$pdo->lastInsertId();

            $after = Don::recalculateQuantitiesAndStatus($pdo, $idDon);

            DonHistorique::log(
                $idDon,
                'don_reserve',
                $currentStatut,
                $after['nouveau_statut'] ?? 'reserve',
                ['id_user' => $claimer['id_user'] ?? null, 'name' => $claimer['nom_beneficiaire'], 'role' => 'beneficiaire'],
                "Réservation #{$resId} de {$quantite} unité(s) pour 24h.",
                $pdo
            );

            Notification::create([
                'id_dons'        => $idDon,
                'type_notif'     => 'reservation',
                'titre_don'      => $don['titre'],
                'ancien_statut'  => $currentStatut,
                'nouveau_statut' => $after['nouveau_statut'] ?? 'reserve',
                'message'        => "{$claimer['nom_beneficiaire']} a réservé {$quantite} unité(s) de « {$don['titre']} » pour 24h.",
                'email_dest'     => $don['email_donateur'] ?? null,
                'email_statut'   => 'aucun_email',
                'id_user_dest'   => $don['id_user'] ?? null,
                'target_token'   => $don['owner_token'] ?? null,
                'lien_url'       => url('front', 'don', 'show', ['id' => $idDon]),
            ], $pdo);

            $pdo->commit();
            return $resId;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    /**
     * Confirme la récupération du don (totale ou partielle sur la quantité réservée) dans une transaction SQL.
     */
    public static function confirmPickup(int $idReservation, ?int $qtyConfirmed, array $actor): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM reservations WHERE id_reservation = ? FOR UPDATE');
            $st->execute([$idReservation]);
            $res = $st->fetch();
            if (!$res) {
                throw new RuntimeException('Réservation introuvable.');
            }
            if ($res['statut'] !== 'active') {
                throw new RuntimeException('Cette réservation n\'est plus active.');
            }
            if (($res['validation_admin'] ?? '') !== 'confirmee') {
                throw new RuntimeException('Cette réservation est en attente de confirmation.');
            }
            if (strtotime($res['date_expiration']) <= time()) {
                throw new RuntimeException('Cette réservation a expiré.');
            }

            $qte = $qtyConfirmed !== null ? max(1, $qtyConfirmed) : (int)$res['quantite_reservee'];
            if ($qte > (int)$res['quantite_reservee']) {
                throw new RuntimeException('La quantité confirmée dépasse la quantité réservée.');
            }

            $pdo->prepare("UPDATE reservations SET statut = 'confirmee', date_confirmation = NOW() WHERE id_reservation = ?")
                ->execute([$idReservation]);

            $pdo->prepare(
                'INSERT INTO distributions (id_dons, id_reservation, id_user_beneficiaire, beneficiaire_nom, quantite_distribuee, remarque, effectue_par)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                (int)$res['id_dons'],
                $idReservation,
                $res['id_user_beneficiaire'] ?? null,
                $res['nom_beneficiaire'],
                $qte,
                'Récupération confirmée suite à réservation #' . $idReservation,
                $actor['name'] ?? $res['nom_beneficiaire'],
            ]);

            $after = Don::recalculateQuantitiesAndStatus($pdo, (int)$res['id_dons']);
            $newStatut = $after['nouveau_statut'] ?? 'distribue';
            $oldStatut = $after['ancien_statut'] ?? 'reserve';

            DonHistorique::log(
                (int)$res['id_dons'],
                'don_recupere',
                $oldStatut,
                $newStatut,
                $actor,
                "Récupération confirmée : {$qte} unité(s) remise(s) à {$res['nom_beneficiaire']}.",
                $pdo
            );

            $distAction = ($newStatut === 'distribue') ? 'don_distribue' : 'distribution_partielle';
            DonHistorique::log(
                (int)$res['id_dons'],
                $distAction,
                $oldStatut,
                $newStatut,
                $actor,
                "Distribution de {$qte} unité(s) (reste disponible : " . (int)($after['quantite_disponible'] ?? 0) . ').',
                $pdo
            );

            $don = Don::find((int)$res['id_dons']);
            if ($don) {
                Notification::create([
                    'id_dons'        => (int)$res['id_dons'],
                    'type_notif'     => 'distribution',
                    'titre_don'      => $don['titre'],
                    'ancien_statut'  => $oldStatut,
                    'nouveau_statut' => $newStatut,
                    'message'        => "Récupération confirmée ({$qte} unité(s)) pour « {$don['titre']} ».",
                    'email_dest'     => $don['email_donateur'] ?? null,
                    'email_statut'   => 'aucun_email',
                    'id_user_dest'   => $don['id_user'] ?? null,
                    'target_token'   => $don['owner_token'] ?? null,
                    'lien_url'       => url('front', 'don', 'show', ['id' => (int)$res['id_dons']]),
                ], $pdo);
            }

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function cancel(int $idReservation, array $actor): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM reservations WHERE id_reservation = ? FOR UPDATE');
            $st->execute([$idReservation]);
            $res = $st->fetch();
            if (!$res || $res['statut'] !== 'active') {
                throw new RuntimeException('Réservation introuvable ou déjà clôturée.');
            }

            $pdo->prepare("UPDATE reservations SET statut = 'annulee', date_liberation = NOW() WHERE id_reservation = ?")
                ->execute([$idReservation]);

            $after = Don::recalculateQuantitiesAndStatus($pdo, (int)$res['id_dons']);

            DonHistorique::log(
                (int)$res['id_dons'],
                'reservation_annulee',
                $after['ancien_statut'] ?? 'reserve',
                $after['nouveau_statut'] ?? 'accepte',
                $actor,
                "Réservation #{$idReservation} annulée : {$res['quantite_reservee']} unité(s) libérée(s).",
                $pdo
            );

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function find(int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT r.*, d.titre AS don_titre, d.id_user AS don_id_user, d.owner_token AS don_owner_token, d.localisation AS don_localisation
             FROM reservations r
             INNER JOIN dons d ON d.id_dons = r.id_dons
             WHERE r.id_reservation = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function byDon(int $idDon): array
    {
        $st = Database::pdo()->prepare(
            'SELECT * FROM reservations WHERE id_dons = ? ORDER BY date_reservation DESC, id_reservation DESC'
        );
        $st->execute([$idDon]);
        return $st->fetchAll();
    }

    public static function byBeneficiary(?int $userId, string $token): array
    {
        $where  = ['r.claimer_token = ?'];
        $params = [$token];
        if ($userId !== null && $userId > 0) {
            $where[]  = 'r.id_user_beneficiaire = ?';
            $params[] = $userId;
        }
        $sql = 'SELECT r.*, d.titre AS don_titre, d.localisation AS don_localisation, d.statut AS don_statut,
                       d.photo AS don_photo, d.id_user AS don_id_user, d.owner_token AS don_owner_token
                FROM reservations r
                INNER JOIN dons d ON d.id_dons = r.id_dons
                WHERE (' . implode(' OR ', $where) . ')
                ORDER BY r.date_reservation DESC, r.id_reservation DESC';
        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function byDonor(?int $userId, string $token): array
    {
        $where  = ['d.owner_token = ?'];
        $params = [$token];
        if ($userId !== null && $userId > 0) {
            $where[]  = 'd.id_user = ?';
            $params[] = $userId;
        }
        $sql = 'SELECT r.*, d.titre AS don_titre, d.localisation AS don_localisation, d.statut AS don_statut
                FROM reservations r
                INNER JOIN dons d ON d.id_dons = r.id_dons
                WHERE (' . implode(' OR ', $where) . ')
                ORDER BY r.date_reservation DESC, r.id_reservation DESC';
        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }
}
