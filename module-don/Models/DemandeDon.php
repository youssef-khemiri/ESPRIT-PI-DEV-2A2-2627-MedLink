<?php
/**
 * Accès aux données des demandes de dons publiées par les bénéficiaires.
 */
class DemandeDon
{
    public const PRIORITES = [
        'faible' => 'Faible',
        'moyen'  => 'Moyen',
        'urgent' => 'Urgent',
    ];

    public const STATUTS = [
        'en_attente'               => 'En attente',
        'en_cours'                 => 'En cours',
        'partiellement_satisfaite' => 'Partiellement satisfaite',
        'satisfaite'               => 'Satisfaite',
        'annulee'                  => 'Annulée',
    ];

    private const SELECT = "SELECT dm.*,
                                   c.nom_cat,
                                   c.nom_cat AS nom_cat_affiche
                            FROM demandes_dons dm
                            INNER JOIN categories c ON c.id_cat = dm.id_cat";

    public static function all(bool $includeHidden = false): array
    {
        $sql = self::SELECT;
        if (!$includeHidden) {
            $sql .= " WHERE dm.moderation_statut = 'approuve' AND dm.statut <> 'annulee'";
        }
        $sql .= " ORDER BY FIELD(dm.priorite, 'urgent', 'moyen', 'faible'), dm.date_publication DESC, dm.id_demande DESC";
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function filter(array $f, bool $includeHidden = false): array
    {
        $where  = [];
        $params = [];

        if (!$includeHidden) {
            $where[] = "dm.moderation_statut = 'approuve' AND dm.statut <> 'annulee'";
        }

        $q = trim((string)($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(dm.titre LIKE ? OR dm.description LIKE ? OR dm.ville LIKE ? OR dm.localisation LIKE ? OR c.nom_cat LIKE ? OR dm.categorie_personnalisee LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $idCat = (int)($f['id_cat'] ?? 0);
        if ($idCat > 0) {
            $where[]  = 'dm.id_cat = ?';
            $params[] = $idCat;
        }

        $priorite = (string)($f['priorite'] ?? '');
        if ($priorite !== '' && isset(self::PRIORITES[$priorite])) {
            $where[]  = 'dm.priorite = ?';
            $params[] = $priorite;
        }

        $statut = (string)($f['statut'] ?? '');
        if ($statut !== '' && isset(self::STATUTS[$statut])) {
            $where[]  = 'dm.statut = ?';
            $params[] = $statut;
        }

        $ville = trim((string)($f['ville'] ?? ''));
        if ($ville !== '') {
            $where[]  = 'dm.ville LIKE ?';
            $params[] = '%' . $ville . '%';
        }

        $sql = self::SELECT;
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY FIELD(dm.priorite, 'urgent', 'moyen', 'faible'), dm.date_publication DESC, dm.id_demande DESC";

        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function byOwner(?int $userId, string $ownerToken): array
    {
        $where  = [];
        $params = [];
        if ($userId !== null && $userId > 0) {
            $where[]  = 'dm.id_user = ?';
            $params[] = $userId;
        }
        if ($ownerToken !== '') {
            $where[]  = 'dm.owner_token = ?';
            $params[] = $ownerToken;
        }
        if (!$where) {
            return [];
        }
        $sql = self::SELECT . ' WHERE (' . implode(' OR ', $where) . ') ORDER BY dm.date_publication DESC, dm.id_demande DESC';
        $st  = Database::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = Database::pdo()->prepare(self::SELECT . ' WHERE dm.id_demande = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function create(array $d): int
    {
        $pdo = Database::pdo();
        $st  = $pdo->prepare(
            'INSERT INTO demandes_dons (
                titre, description, id_cat, categorie_personnalisee, quantite_necessaire,
                ville, adresse, localisation, geo_lat, geo_lng,
                nom_contact, prenom_contact, telephone, afficher_telephone, email_beneficiaire,
                type_utilisateur, priorite, photo, file_hash, id_user, owner_token
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['titre'],
            $d['description'],
            (int)$d['id_cat'],
            $d['categorie_personnalisee'] ?? null,
            max(1, (int)$d['quantite_necessaire']),
            $d['ville'],
            $d['adresse'] ?? null,
            $d['localisation'],
            $d['geo_lat'] ?? null,
            $d['geo_lng'] ?? null,
            $d['nom_contact'] ?? null,
            $d['prenom_contact'] ?? null,
            $d['telephone'],
            !empty($d['afficher_telephone']) ? 1 : 0,
            $d['email_beneficiaire'] ?? null,
            $d['type_utilisateur'] ?? 'beneficiaire',
            $d['priorite'] ?? 'moyen',
            $d['photo'] ?? null,
            $d['file_hash'] ?? null,
            $d['id_user'] ?? null,
            $d['owner_token'] ?? null,
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $st = Database::pdo()->prepare(
            'UPDATE demandes_dons
             SET titre = ?, description = ?, id_cat = ?, categorie_personnalisee = ?, quantite_necessaire = ?,
                 ville = ?, adresse = ?, localisation = ?, geo_lat = ?, geo_lng = ?,
                 nom_contact = ?, prenom_contact = ?, telephone = ?, afficher_telephone = ?, email_beneficiaire = ?,
                 type_utilisateur = ?, priorite = ?, photo = ?, file_hash = ?
             WHERE id_demande = ?'
        );
        $st->execute([
            $d['titre'],
            $d['description'],
            (int)$d['id_cat'],
            $d['categorie_personnalisee'] ?? null,
            max(1, (int)$d['quantite_necessaire']),
            $d['ville'],
            $d['adresse'] ?? null,
            $d['localisation'],
            $d['geo_lat'] ?? null,
            $d['geo_lng'] ?? null,
            $d['nom_contact'] ?? null,
            $d['prenom_contact'] ?? null,
            $d['telephone'],
            !empty($d['afficher_telephone']) ? 1 : 0,
            $d['email_beneficiaire'] ?? null,
            $d['type_utilisateur'] ?? 'beneficiaire',
            $d['priorite'] ?? 'moyen',
            $d['photo'] ?? null,
            $d['file_hash'] ?? null,
            $id,
        ]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        if (!isset(self::STATUTS[$statut])) {
            return;
        }
        if ($statut === 'annulee') {
            Database::pdo()->prepare("UPDATE demandes_dons SET statut = ?, moderation_statut = 'rejete' WHERE id_demande = ?")
                ->execute([$statut, $id]);
            return;
        }
        Database::pdo()->prepare("UPDATE demandes_dons SET statut = ?, moderation_statut = 'approuve' WHERE id_demande = ?")
            ->execute([$statut, $id]);
    }

    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM demandes_dons WHERE id_demande = ?')->execute([$id]);
    }

    // ===== Propositions de dons pour répondre à une demande =====

    public static function addProposition(array $p): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stDem = $pdo->prepare('SELECT * FROM demandes_dons WHERE id_demande = ? FOR UPDATE');
            $stDem->execute([(int)$p['id_demande']]);
            $dem = $stDem->fetch();
            if (!$dem || in_array($dem['statut'], ['satisfaite', 'annulee'], true)) {
                throw new RuntimeException('Cette demande n\'est plus ouverte aux propositions.');
            }

            $st = $pdo->prepare(
                'INSERT INTO demande_propositions
                 (id_demande, id_dons, id_user_donateur, donor_token, nom_donateur, telephone_donateur, email_donateur, quantite_proposee, message)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                (int)$p['id_demande'],
                !empty($p['id_dons']) ? (int)$p['id_dons'] : null,
                $p['id_user_donateur'] ?? null,
                $p['donor_token'],
                $p['nom_donateur'],
                $p['telephone_donateur'] ?? null,
                $p['email_donateur'] ?? null,
                max(1, (int)$p['quantite_proposee']),
                $p['message'],
            ]);
            $propId = (int)$pdo->lastInsertId();

            if ($dem['statut'] === 'en_attente') {
                $pdo->prepare("UPDATE demandes_dons SET statut = 'en_cours' WHERE id_demande = ?")
                    ->execute([(int)$p['id_demande']]);
            }

            Notification::create([
                'id_dons'        => !empty($p['id_dons']) ? (int)$p['id_dons'] : null,
                'type_notif'     => 'demande',
                'titre_don'      => $dem['titre'],
                'ancien_statut'  => $dem['statut'],
                'nouveau_statut' => 'en_cours',
                'message'        => "{$p['nom_donateur']} propose {$p['quantite_proposee']} unité(s) pour votre demande « {$dem['titre']} ».",
                'email_dest'     => $dem['email_beneficiaire'] ?? null,
                'email_statut'   => 'aucun_email',
                'id_user_dest'   => $dem['id_user'] ?? null,
                'target_token'   => $dem['owner_token'] ?? null,
                'lien_url'       => url('front', 'demande', 'show', ['id' => (int)$p['id_demande']]),
            ], $pdo);

            $pdo->commit();
            return $propId;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function propositionsByDemande(int $idDemande): array
    {
        $st = Database::pdo()->prepare(
            'SELECT p.*, d.titre AS don_titre
             FROM demande_propositions p
             LEFT JOIN dons d ON d.id_dons = p.id_dons
             WHERE p.id_demande = ?
             ORDER BY p.date_creation DESC'
        );
        $st->execute([$idDemande]);
        return $st->fetchAll();
    }

    public static function findProposition(int $idProp): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM demande_propositions WHERE id_proposition = ?');
        $st->execute([$idProp]);
        return $st->fetch() ?: null;
    }

    public static function updatePropositionStatut(int $idProp, string $newStatut): void
    {
        if (!in_array($newStatut, ['acceptee', 'refusee', 'remise'], true)) {
            return;
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stProp = $pdo->prepare('SELECT * FROM demande_propositions WHERE id_proposition = ? FOR UPDATE');
            $stProp->execute([$idProp]);
            $prop = $stProp->fetch();
            if (!$prop) {
                throw new RuntimeException('Proposition introuvable.');
            }

            $pdo->prepare('UPDATE demande_propositions SET statut = ? WHERE id_proposition = ?')
                ->execute([$newStatut, $idProp]);

            $stDem = $pdo->prepare('SELECT * FROM demandes_dons WHERE id_demande = ? FOR UPDATE');
            $stDem->execute([(int)$prop['id_demande']]);
            $dem = $stDem->fetch();

            if ($dem && $dem['statut'] !== 'annulee') {
                $stSum = $pdo->prepare(
                    "SELECT COALESCE(SUM(quantite_proposee), 0)
                     FROM demande_propositions
                     WHERE id_demande = ? AND statut = 'remise'"
                );
                $stSum->execute([(int)$dem['id_demande']]);
                $satisfaite = (int)$stSum->fetchColumn();
                $needed = max(1, (int)$dem['quantite_necessaire']);

                $stAcc = $pdo->prepare(
                    "SELECT COUNT(*) FROM demande_propositions WHERE id_demande = ? AND statut IN ('proposee','acceptee')"
                );
                $stAcc->execute([(int)$dem['id_demande']]);
                $hasOngoing = (int)$stAcc->fetchColumn() > 0;

                if ($satisfaite >= $needed) {
                    $demStatut = 'satisfaite';
                } elseif ($satisfaite > 0) {
                    $demStatut = 'partiellement_satisfaite';
                } elseif ($hasOngoing) {
                    $demStatut = 'en_cours';
                } else {
                    $demStatut = 'en_attente';
                }

                $pdo->prepare('UPDATE demandes_dons SET quantite_satisfaite = ?, statut = ? WHERE id_demande = ?')
                    ->execute([$satisfaite, $demStatut, (int)$dem['id_demande']]);
            }

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function searchByTerms(array $terms, int $limit = 5): array
    {
        $where  = ["dm.moderation_statut <> 'en_attente_moderation'", "dm.moderation_statut <> 'rejete'", "dm.statut <> 'annulee'"];
        $params = [];

        $termParts = [];
        foreach ($terms as $term) {
            $like = '%' . $term . '%';
            $termParts[] = '(dm.titre LIKE ? OR dm.description LIKE ? OR dm.ville LIKE ? OR c.nom_cat LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if ($termParts) {
            $where[] = '(' . implode(' OR ', $termParts) . ')';
        }

        $sql = self::SELECT . ' WHERE ' . implode(' AND ', $where)
            . " ORDER BY FIELD(dm.priorite,'urgent','moyen','faible'), dm.date_publication DESC LIMIT " . max(1, (int)$limit);
        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }
}
