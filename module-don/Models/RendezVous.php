<?php
/**
 * Prise de rendez-vous et gestion des disponibilités entre donateur et bénéficiaire.
 */
class RendezVous
{
    public const STATUTS = [
        'en_attente' => 'En attente',
        'confirme'   => 'Confirmé',
        'termine'    => 'Terminé',
        'annule'     => 'Annulé',
        'non_honore' => 'Non honoré',
    ];

    public const CRENEAUX_DEFAUT = [
        '09:00-09:30', '09:30-10:00', '10:00-10:30', '10:30-11:00',
        '11:00-11:30', '14:00-14:30', '14:30-15:00', '15:00-15:30',
        '15:30-16:00', '16:00-16:30', '17:00-17:30',
    ];

    // ===== Disponibilités proposées par le donateur =====

    public static function addSlot(int $idDon, string $date, string $heureDebut, string $heureFin, ?string $lieu): int
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare(
            'INSERT INTO disponibilites_don (id_dons, date_dispo, heure_debut, heure_fin, lieu) VALUES (?, ?, ?, ?, ?)'
        );
        $st->execute([$idDon, $date, $heureDebut, $heureFin, $lieu]);
        return (int)$pdo->lastInsertId();
    }

    public static function slotsByDon(int $idDon): array
    {
        $st = Database::pdo()->prepare(
            'SELECT * FROM disponibilites_don WHERE id_dons = ? AND date_dispo >= CURDATE() ORDER BY date_dispo ASC, heure_debut ASC'
        );
        $st->execute([$idDon]);
        return $st->fetchAll();
    }

    public static function deleteSlot(int $idDispo, int $idDon): void
    {
        Database::pdo()->prepare('DELETE FROM disponibilites_don WHERE id_dispo = ? AND id_dons = ? AND est_reserve = 0')
            ->execute([$idDispo, $idDon]);
    }

    // ===== Rendez-vous =====

    public static function book(array $d): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $idDon = (int)$d['id_dons'];
            $stDon = $pdo->prepare('SELECT * FROM dons WHERE id_dons = ? FOR UPDATE');
            $stDon->execute([$idDon]);
            $don = $stDon->fetch();
            if (!$don) {
                throw new RuntimeException('Don introuvable.');
            }
            if (in_array($don['statut'], ['refuse', 'cloture', 'distribue'], true)) {
                throw new RuntimeException('Impossible de prendre rendez-vous pour ce don.');
            }

            $idDispo = !empty($d['id_dispo']) ? (int)$d['id_dispo'] : null;
            $dateRdv = $d['date_rdv'];
            $creneau = $d['creneau_horaire'];
            $lieu    = $d['lieu'];

            if ($idDispo !== null) {
                $stSlot = $pdo->prepare('SELECT * FROM disponibilites_don WHERE id_dispo = ? AND id_dons = ? FOR UPDATE');
                $stSlot->execute([$idDispo, $idDon]);
                $slot = $stSlot->fetch();
                if (!$slot || !empty($slot['est_reserve'])) {
                    throw new RuntimeException('Ce créneau de disponibilité est déjà réservé ou indisponible.');
                }
                $dateRdv = $slot['date_dispo'];
                $creneau = substr($slot['heure_debut'], 0, 5) . '-' . substr($slot['heure_fin'], 0, 5);
                if (!empty($slot['lieu']) && trim((string)$lieu) === '') {
                    $lieu = $slot['lieu'];
                }
                $pdo->prepare('UPDATE disponibilites_don SET est_reserve = 1 WHERE id_dispo = ?')->execute([$idDispo]);
            }

            // Anti double-réservation du même créneau sur ce don
            $stConflict = $pdo->prepare(
                "SELECT COUNT(*) FROM rendez_vous
                 WHERE id_dons = ? AND date_rdv = ? AND creneau_horaire = ? AND statut IN ('en_attente','confirme')
                 FOR UPDATE"
            );
            $stConflict->execute([$idDon, $dateRdv, $creneau]);
            if ((int)$stConflict->fetchColumn() > 0) {
                throw new RuntimeException('Ce créneau horaire est déjà pris pour cette date. Veuillez choisir un autre créneau.');
            }

            $stIns = $pdo->prepare(
                "INSERT INTO rendez_vous (
                    id_dons, id_reservation, id_dispo, id_user_beneficiaire, beneficiaire_token,
                    beneficiaire_nom, beneficiaire_tel, date_rdv, creneau_horaire, lieu, note, statut
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_attente')"
            );
            $stIns->execute([
                $idDon,
                !empty($d['id_reservation']) ? (int)$d['id_reservation'] : null,
                $idDispo,
                $d['id_user_beneficiaire'] ?? null,
                $d['beneficiaire_token'],
                $d['beneficiaire_nom'],
                $d['beneficiaire_tel'] ?? null,
                $dateRdv,
                $creneau,
                $lieu,
                $d['note'] ?? null,
            ]);
            $rdvId = (int)$pdo->lastInsertId();

            DonHistorique::log(
                $idDon,
                'rendez_vous_demande',
                $don['statut'],
                $don['statut'],
                ['id_user' => $d['id_user_beneficiaire'] ?? null, 'name' => $d['beneficiaire_nom'], 'role' => 'beneficiaire'],
                "Rendez-vous #{$rdvId} demandé pour le " . date('d/m/Y', strtotime($dateRdv)) . " ({$creneau}).",
                $pdo
            );

            Notification::create([
                'id_dons'        => $idDon,
                'type_notif'     => 'rdv',
                'titre_don'      => $don['titre'],
                'ancien_statut'  => $don['statut'],
                'nouveau_statut' => $don['statut'],
                'message'        => "Nouveau rendez-vous demandé par {$d['beneficiaire_nom']} le " . date('d/m/Y', strtotime($dateRdv)) . " ({$creneau}) pour « {$don['titre']} ».",
                'email_dest'     => $don['email_donateur'] ?? null,
                'email_statut'   => 'aucun_email',
                'id_user_dest'   => $don['id_user'] ?? null,
                'target_token'   => $don['owner_token'] ?? null,
                'lien_url'       => url('front', 'rdv', 'index'),
            ], $pdo);

            $pdo->commit();
            return $rdvId;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function updateStatus(int $idRdv, string $statut, array $actor, ?string $newDate = null, ?string $newSlot = null): void
    {
        if (!isset(self::STATUTS[$statut])) {
            throw new RuntimeException('Statut de rendez-vous invalide.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM rendez_vous WHERE id_rdv = ? FOR UPDATE');
            $st->execute([$idRdv]);
            $rdv = $st->fetch();
            if (!$rdv) {
                throw new RuntimeException('Rendez-vous introuvable.');
            }

            $dateFinal = $newDate && trim($newDate) !== '' ? trim($newDate) : $rdv['date_rdv'];
            $slotFinal = $newSlot && trim($newSlot) !== '' ? trim($newSlot) : $rdv['creneau_horaire'];
            $isRescheduled = ($dateFinal !== $rdv['date_rdv'] || $slotFinal !== $rdv['creneau_horaire']);

            if ($isRescheduled && in_array($statut, ['en_attente', 'confirme'], true)) {
                $stConf = $pdo->prepare(
                    "SELECT COUNT(*) FROM rendez_vous
                     WHERE id_dons = ? AND date_rdv = ? AND creneau_horaire = ? AND statut IN ('en_attente','confirme') AND id_rdv <> ?
                     FOR UPDATE"
                );
                $stConf->execute([(int)$rdv['id_dons'], $dateFinal, $slotFinal, $idRdv]);
                if ((int)$stConf->fetchColumn() > 0) {
                    throw new RuntimeException('Le nouveau créneau choisi est déjà réservé.');
                }
            }

            if ($statut === 'annule' && !empty($rdv['id_dispo'])) {
                $pdo->prepare('UPDATE disponibilites_don SET est_reserve = 0 WHERE id_dispo = ?')
                    ->execute([(int)$rdv['id_dispo']]);
            }

            $pdo->prepare(
                'UPDATE rendez_vous SET statut = ?, date_rdv = ?, creneau_horaire = ?, date_maj = NOW() WHERE id_rdv = ?'
            )->execute([$statut, $dateFinal, $slotFinal, $idRdv]);

            $don = Don::find((int)$rdv['id_dons']);
            $actionMap = [
                'confirme'   => 'rendez_vous_confirme',
                'termine'    => 'rendez_vous_termine',
                'annule'     => 'rendez_vous_annule',
                'non_honore' => 'rendez_vous_non_honore',
            ];
            $histAction = $actionMap[$statut] ?? 'rendez_vous_confirme';
            $comment = "Rendez-vous #{$idRdv} : " . (self::STATUTS[$statut] ?? $statut)
                . ' (' . date('d/m/Y', strtotime($dateFinal)) . " {$slotFinal})"
                . ($isRescheduled ? ' [reprogrammé]' : '');

            if ($don) {
                DonHistorique::log((int)$don['id_dons'], $histAction, $don['statut'], $don['statut'], $actor, $comment, $pdo);

                Notification::create([
                    'id_dons'        => (int)$don['id_dons'],
                    'type_notif'     => 'rdv',
                    'titre_don'      => $don['titre'],
                    'ancien_statut'  => $don['statut'],
                    'nouveau_statut' => $don['statut'],
                    'message'        => "Mise à jour du rendez-vous pour « {$don['titre']} » : " . (self::STATUTS[$statut] ?? $statut) . ' le ' . date('d/m/Y', strtotime($dateFinal)) . " ({$slotFinal}).",
                    'id_user_dest'   => $rdv['id_user_beneficiaire'] ?? null,
                    'target_token'   => $rdv['beneficiaire_token'],
                    'lien_url'       => url('front', 'rdv', 'index'),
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

    /**
     * Génère un rappel automatique pour les rendez-vous confirmés prévus dans les prochaines 24h.
     */
    public static function processReminders(): void
    {
        $rows = Database::pdo()->query(
            "SELECT rv.*, d.titre AS don_titre
             FROM rendez_vous rv
             INNER JOIN dons d ON d.id_dons = rv.id_dons
             WHERE rv.statut = 'confirme'
               AND rv.rappel_envoye = 0
               AND rv.date_rdv BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 DAY)"
        )->fetchAll();

        foreach ($rows as $r) {
            $upd = Database::pdo()->prepare('UPDATE rendez_vous SET rappel_envoye = 1 WHERE id_rdv = ? AND rappel_envoye = 0');
            $upd->execute([(int)$r['id_rdv']]);
            if ($upd->rowCount() > 0) {
                Notification::create([
                    'id_dons'        => (int)$r['id_dons'],
                    'type_notif'     => 'rappel_rdv',
                    'titre_don'      => $r['don_titre'],
                    'ancien_statut'  => 'confirme',
                    'nouveau_statut' => 'confirme',
                    'message'        => "Rappel : vous avez un rendez-vous confirmé le " . date('d/m/Y', strtotime($r['date_rdv'])) . " ({$r['creneau_horaire']}) à {$r['lieu']} pour « {$r['don_titre']} ».",
                    'id_user_dest'   => $r['id_user_beneficiaire'] ?? null,
                    'target_token'   => $r['beneficiaire_token'],
                    'lien_url'       => url('front', 'rdv', 'index'),
                ]);
            }
        }
    }

    public static function find(int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT rv.*, d.titre AS don_titre, d.id_user AS don_id_user, d.owner_token AS don_owner_token, d.localisation AS don_localisation
             FROM rendez_vous rv
             INNER JOIN dons d ON d.id_dons = rv.id_dons
             WHERE rv.id_rdv = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function byDon(int $idDon): array
    {
        $st = Database::pdo()->prepare(
            'SELECT * FROM rendez_vous WHERE id_dons = ? ORDER BY date_rdv ASC, creneau_horaire ASC'
        );
        $st->execute([$idDon]);
        return $st->fetchAll();
    }

    public static function forActor(?int $userId, string $token): array
    {
        $where  = ['rv.beneficiaire_token = ?', 'd.owner_token = ?'];
        $params = [$token, $token];
        if ($userId !== null && $userId > 0) {
            $where[]  = 'rv.id_user_beneficiaire = ?';
            $params[] = $userId;
            $where[]  = 'd.id_user = ?';
            $params[] = $userId;
        }
        $sql = 'SELECT rv.*, d.titre AS don_titre, d.id_user AS don_id_user, d.owner_token AS don_owner_token, d.localisation AS don_localisation
                FROM rendez_vous rv
                INNER JOIN dons d ON d.id_dons = rv.id_dons
                WHERE (' . implode(' OR ', $where) . ')
                ORDER BY rv.date_rdv DESC, rv.creneau_horaire ASC, rv.id_rdv DESC';
        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function all(): array
    {
        return Database::pdo()->query(
            'SELECT rv.*, d.titre AS don_titre, d.localisation AS don_localisation
             FROM rendez_vous rv
             INNER JOIN dons d ON d.id_dons = rv.id_dons
             ORDER BY rv.date_rdv DESC, rv.id_rdv DESC'
        )->fetchAll();
    }
}
