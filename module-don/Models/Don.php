<?php
/**
 * Accès aux données de la table dons (offres, quantités partielles, filtres, statistiques sociales).
 */
class Don
{
    public const STATUTS = [
        'en_attente'              => 'En attente',
        'accepte'                 => 'Accepté',
        'reserve'                 => 'Réservé',
        'partiellement_distribue' => 'Partiellement distribué',
        'distribue'               => 'Distribué',
        'refuse'                  => 'Refusé',
        'cloture'                 => 'Clôturé',
    ];

    public const ETATS = [
        'neuf'     => 'Neuf',
        'bon_etat' => 'Bon état',
        'usage'    => 'Usagé',
    ];

    public const TYPES_UTILISATEUR = [
        'particulier'         => 'Particulier',
        'donateur'            => 'Donateur',
        'beneficiaire'        => 'Bénéficiaire',
        'association'         => 'Association / ONG',
        'professionnel_sante' => 'Professionnel de santé',
    ];

    private const SELECT = "SELECT d.*,
                                   c.nom_cat AS nom_cat_affiche,
                                   c.nom_cat,
                                   c.est_systeme AS cat_est_systeme
                            FROM dons d
                            INNER JOIN categories c ON c.id_cat = d.id_cat";

    public static function all(bool $includeHidden = false): array
    {
        $sql = self::SELECT;
        if (!$includeHidden) {
            $sql .= " WHERE d.statut IN ('accepte','reserve','partiellement_distribue','distribue','cloture')
                        AND d.moderation_statut NOT IN ('en_attente_moderation','rejete')";
        }
        $sql .= ' ORDER BY d.urgent DESC, d.date_publication DESC, d.id_dons DESC';
        $rows = Database::pdo()->query($sql)->fetchAll();
        return self::attachPhotos($rows);
    }

    /** Dons publiés par l'utilisateur courant (« Mes dons ») */
    public static function byOwner(?int $userId, string $ownerToken): array
    {
        $where  = [];
        $params = [];
        if ($userId !== null && $userId > 0) {
            $where[]  = 'd.id_user = ?';
            $params[] = $userId;
        }
        if ($ownerToken !== '') {
            $where[]  = 'd.owner_token = ?';
            $params[] = $ownerToken;
        }
        if (!$where) {
            return [];
        }
        $sql = self::SELECT . ' WHERE (' . implode(' OR ', $where) . ') ORDER BY d.date_publication DESC, d.id_dons DESC';
        $st  = Database::pdo()->prepare($sql);
        $st->execute($params);
        return self::attachPhotos($st->fetchAll());
    }

    /** Dons d'une catégorie (jointure dons + categories), urgents en tête */
    public static function byCategorie(int $idCat): array
    {
        $st = Database::pdo()->prepare(
            self::SELECT . " WHERE d.id_cat = ?
                               AND d.statut IN ('accepte','reserve','partiellement_distribue','distribue','cloture')
                               AND d.moderation_statut NOT IN ('en_attente_moderation','rejete')
                             ORDER BY d.urgent DESC, d.date_publication DESC, d.id_dons DESC"
        );
        $st->execute([$idCat]);
        return self::attachPhotos($st->fetchAll());
    }

    /**
     * Filtrage avancé : mot-clé, catégorie, état du produit, statut, ville, urgence.
     */
    public static function filter(array $f, bool $includeHidden = false): array
    {
        $where  = [];
        $params = [];

        if (!$includeHidden) {
            $where[] = "d.statut IN ('accepte','reserve','partiellement_distribue','distribue','cloture')
                        AND d.moderation_statut NOT IN ('en_attente_moderation','rejete')";
        }

        $q = trim((string)($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(d.titre LIKE ? OR d.description LIKE ? OR d.localisation LIKE ? OR d.ville LIKE ? OR c.nom_cat LIKE ? OR d.categorie_personnalisee LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $idCat = (int)($f['id_cat'] ?? 0);
        if ($idCat > 0) {
            $where[]  = 'd.id_cat = ?';
            $params[] = $idCat;
        }

        $etat = (string)($f['etat'] ?? '');
        if ($etat !== '' && isset(self::ETATS[$etat])) {
            $where[]  = 'd.etat_produit = ?';
            $params[] = $etat;
        }

        $statut = (string)($f['statut'] ?? '');
        if ($statut !== '' && isset(self::STATUTS[$statut])) {
            $where[]  = 'd.statut = ?';
            $params[] = $statut;
        }

        $ville = trim((string)($f['ville'] ?? ''));
        if ($ville !== '') {
            $where[]  = 'd.ville LIKE ?';
            $params[] = '%' . $ville . '%';
        }

        if (!empty($f['urgent'])) {
            $where[] = 'd.urgent = 1';
        }

        $sql = self::SELECT;
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY d.urgent DESC, d.date_publication DESC, d.id_dons DESC';

        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return self::attachPhotos($st->fetchAll());
    }

    public static function find(int $id): ?array
    {
        $st = Database::pdo()->prepare(self::SELECT . ' WHERE d.id_dons = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) {
            return null;
        }
        return self::attachPhotos([$row])[0];
    }

    public static function create(array $d): int
    {
        $pdo = Database::pdo();
        $qty = max(1, (int)$d['quantite']);
        $st = $pdo->prepare(
            'INSERT INTO dons (
                titre, description, quantite, quantite_initiale, quantite_reservee, quantite_distribuee, quantite_disponible,
                etat_produit, urgent, photo, localisation, ville, adresse, geo_lat, geo_lng,
                nom_contact, prenom_contact, telephone, afficher_telephone, type_utilisateur,
                email_donateur, id_cat, categorie_personnalisee, id_user, owner_token
            ) VALUES (?, ?, ?, ?, 0, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['titre'],
            $d['description'],
            $qty,
            $qty,
            $qty,
            $d['etat_produit'],
            !empty($d['urgent']) ? 1 : 0,
            $d['photo'] ?? null,
            $d['localisation'],
            $d['ville'] ?? null,
            $d['adresse'] ?? null,
            $d['geo_lat'] ?? null,
            $d['geo_lng'] ?? null,
            $d['nom_contact'] ?? null,
            $d['prenom_contact'] ?? null,
            $d['telephone'] ?? null,
            !empty($d['afficher_telephone']) ? 1 : 0,
            $d['type_utilisateur'] ?? 'donateur',
            $d['email_donateur'] ?? null,
            (int)$d['id_cat'],
            $d['categorie_personnalisee'] ?? null,
            $d['id_user'] ?? null,
            $d['owner_token'] ?? null,
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $pdo = Database::pdo();
        $old = self::find($id);
        $newQty = max(1, (int)$d['quantite']);
        $reserved = (int)($old['quantite_reservee'] ?? 0);
        $distrib  = (int)($old['quantite_distribuee'] ?? 0);
        $minInit  = max(1, $reserved + $distrib);
        $initQty  = max($newQty, $minInit);
        $dispQty  = max(0, $initQty - $reserved - $distrib);

        $st = $pdo->prepare(
            'UPDATE dons
             SET titre = ?, description = ?, quantite = ?, quantite_initiale = ?, quantite_disponible = ?,
                 etat_produit = ?, urgent = ?, photo = ?, localisation = ?, ville = ?, adresse = ?,
                 geo_lat = ?, geo_lng = ?, nom_contact = ?, prenom_contact = ?, telephone = ?,
                 afficher_telephone = ?, type_utilisateur = ?, email_donateur = ?, id_cat = ?, categorie_personnalisee = ?
             WHERE id_dons = ?'
        );
        $st->execute([
            $d['titre'],
            $d['description'],
            $initQty,
            $initQty,
            $dispQty,
            $d['etat_produit'],
            !empty($d['urgent']) ? 1 : 0,
            $d['photo'] ?? null,
            $d['localisation'],
            $d['ville'] ?? null,
            $d['adresse'] ?? null,
            $d['geo_lat'] ?? null,
            $d['geo_lng'] ?? null,
            $d['nom_contact'] ?? null,
            $d['prenom_contact'] ?? null,
            $d['telephone'] ?? null,
            !empty($d['afficher_telephone']) ? 1 : 0,
            $d['type_utilisateur'] ?? 'donateur',
            $d['email_donateur'] ?? null,
            (int)$d['id_cat'],
            $d['categorie_personnalisee'] ?? null,
            $id,
        ]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $pdo = Database::pdo();
        if ($statut === 'en_attente') {
            $st = $pdo->prepare('UPDATE dons SET statut = ?, date_validation = NULL WHERE id_dons = ?');
            $st->execute([$statut, $id]);
            return;
        }

        if ($statut === 'distribue') {
            $don = self::find($id);
            if ($don) {
                $init = max(1, (int)($don['quantite_initiale'] ?? $don['quantite']));
                $st = $pdo->prepare(
                    "UPDATE dons SET statut = ?, moderation_statut = 'approuve', quantite_distribuee = ?, quantite_reservee = 0, quantite_disponible = 0,
                                     date_validation = COALESCE(date_validation, NOW()) WHERE id_dons = ?"
                );
                $st->execute([$statut, $init, $id]);
                return;
            }
        }

        if ($statut === 'refuse') {
            $st = $pdo->prepare(
                "UPDATE dons SET statut = ?, moderation_statut = 'rejete', date_validation = COALESCE(date_validation, NOW()) WHERE id_dons = ?"
            );
            $st->execute([$statut, $id]);
            return;
        }

        $st = $pdo->prepare(
            "UPDATE dons SET statut = ?, moderation_statut = 'approuve', date_validation = COALESCE(date_validation, NOW()) WHERE id_dons = ?"
        );
        $st->execute([$statut, $id]);
    }

    /**
     * Recalcule les quantités (initiale, réservée, distribuée, disponible) et met à jour le statut automatiquement.
     * Doit être appelée à l'intérieur d'une transaction SQL avec verrou FOR UPDATE.
     */
    public static function recalculateQuantitiesAndStatus(PDO $pdo, int $idDon): array
    {
        $stDon = $pdo->prepare('SELECT * FROM dons WHERE id_dons = ? FOR UPDATE');
        $stDon->execute([$idDon]);
        $don = $stDon->fetch();
        if (!$don) {
            return [];
        }

        $stRes = $pdo->prepare("SELECT COALESCE(SUM(quantite_reservee), 0) FROM reservations WHERE id_dons = ? AND statut = 'active'");
        $stRes->execute([$idDon]);
        $reserved = (int)$stRes->fetchColumn();

        $stDist = $pdo->prepare('SELECT COALESCE(SUM(quantite_distribuee), 0) FROM distributions WHERE id_dons = ?');
        $stDist->execute([$idDon]);
        $distributed = (int)$stDist->fetchColumn();

        $initial = max(1, (int)$don['quantite_initiale'], (int)$don['quantite']);
        if ($distributed + $reserved > $initial) {
            $initial = $distributed + $reserved;
        }
        $available = max(0, $initial - $reserved - $distributed);

        $currentStatus = (string)$don['statut'];
        $newStatus     = $currentStatus;

        if (!in_array($currentStatus, ['refuse', 'cloture'], true)) {
            if ($available === 0 && $reserved === 0 && $distributed > 0) {
                $newStatus = 'distribue';
            } elseif ($available === 0 && $reserved > 0) {
                $newStatus = 'reserve';
            } elseif ($distributed > 0) {
                $newStatus = 'partiellement_distribue';
            } elseif ($reserved > 0) {
                $newStatus = 'reserve';
            } elseif ($currentStatus === 'reserve' || $currentStatus === 'partiellement_distribue' || $currentStatus === 'distribue') {
                $newStatus = 'accepte';
            }
        }

        $upd = $pdo->prepare(
            'UPDATE dons
             SET quantite = ?, quantite_initiale = ?, quantite_reservee = ?, quantite_distribuee = ?, quantite_disponible = ?, statut = ?
             WHERE id_dons = ?'
        );
        $upd->execute([$initial, $initial, $reserved, $distributed, $available, $newStatus, $idDon]);

        return [
            'ancien_statut'       => $currentStatus,
            'nouveau_statut'      => $newStatus,
            'quantite_initiale'   => $initial,
            'quantite_reservee'   => $reserved,
            'quantite_distribuee' => $distributed,
            'quantite_disponible' => $available,
        ];
    }

    public static function delete(int $id): void
    {
        $st = Database::pdo()->prepare('DELETE FROM dons WHERE id_dons = ?');
        $st->execute([$id]);
    }

    /**
     * Recherche de dons par mots-clés (titre, description, localisation, ville, catégorie)
     * pour le chatbot.
     */
    public static function searchByTerms(array $terms, ?string $statut = null, int $limit = 5): array
    {
        $where  = [
            "d.statut IN ('accepte','reserve','partiellement_distribue','distribue','cloture')",
            "d.moderation_statut NOT IN ('en_attente_moderation','rejete')",
        ];
        $params = [];

        if ($statut !== null && isset(self::STATUTS[$statut])) {
            $where[]  = 'd.statut = ?';
            $params[] = $statut;
        }

        $scoreParts = [];
        $termParts  = [];

        foreach ($terms as $term) {
            $like = '%' . $term . '%';
            $termParts[] = '(d.titre LIKE ? OR d.description LIKE ? OR d.localisation LIKE ? OR d.ville LIKE ? OR c.nom_cat LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);

            $scoreParts[] = '(CASE WHEN d.titre LIKE ? THEN 3 ELSE 0 END'
                . ' + CASE WHEN c.nom_cat LIKE ? THEN 2 ELSE 0 END'
                . ' + CASE WHEN d.localisation LIKE ? THEN 2 ELSE 0 END'
                . ' + CASE WHEN d.description LIKE ? THEN 1 ELSE 0 END)';
        }

        if ($termParts) {
            $where[] = '(' . implode(' OR ', $termParts) . ')';
        }

        $scoreSql = $scoreParts ? implode(' + ', $scoreParts) : '0';
        $scoreParams = [];
        foreach ($terms as $term) {
            $like = '%' . $term . '%';
            array_push($scoreParams, $like, $like, $like, $like);
        }

        $sql = 'SELECT d.*, c.nom_cat, (' . $scoreSql . ') AS relevance
                FROM dons d
                INNER JOIN categories c ON c.id_cat = d.id_cat';

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY d.urgent DESC, relevance DESC, d.date_publication DESC, d.id_dons DESC LIMIT ' . max(1, (int)$limit);

        $st = Database::pdo()->prepare($sql);
        $st->execute(array_merge($scoreParams, $params));
        return $st->fetchAll();
    }

    /** Statistiques globales des dons par statut */
    public static function stats(): array
    {
        $sql = 'SELECT statut, COUNT(*) AS total, COALESCE(SUM(quantite_initiale), 0) AS total_qte
                FROM dons
                GROUP BY statut';
        $rows = Database::pdo()->query($sql)->fetchAll();

        $res = [
            'total'      => 0,
            'total_qte'  => 0,
            'par_statut' => array_fill_keys(array_keys(self::STATUTS), 0),
        ];

        foreach ($rows as $r) {
            $st = $r['statut'];
            $count = (int)$r['total'];
            $res['total'] += $count;
            $res['total_qte'] += (int)$r['total_qte'];
            if (isset($res['par_statut'][$st])) {
                $res['par_statut'][$st] = $count;
            }
        }

        return $res;
    }

    /**
     * Tableau de bord d'impact social (Phase 2.7) avec filtres par période, catégorie et ville.
     */
    public static function dashboardStats(array $filters = []): array
    {
        $pdo = Database::pdo();

        $periode = (string)($filters['periode'] ?? 'all');
        $idCat   = (int)($filters['id_cat'] ?? 0);
        $ville   = trim((string)($filters['ville'] ?? ''));

        $whereDon  = [];
        $paramsDon = [];
        $whereDem  = [];
        $paramsDem = [];

        $dateCutoff = match ($periode) {
            '7d'  => date('Y-m-d H:i:s', strtotime('-7 days')),
            '30d' => date('Y-m-d H:i:s', strtotime('-30 days')),
            '6m'  => date('Y-m-d H:i:s', strtotime('-6 months')),
            '12m' => date('Y-m-d H:i:s', strtotime('-12 months')),
            default => null,
        };

        if ($dateCutoff !== null) {
            $whereDon[]  = 'd.date_publication >= ?';
            $paramsDon[] = $dateCutoff;
            $whereDem[]  = 'dm.date_publication >= ?';
            $paramsDem[] = $dateCutoff;
        }
        if ($idCat > 0) {
            $whereDon[]  = 'd.id_cat = ?';
            $paramsDon[] = $idCat;
            $whereDem[]  = 'dm.id_cat = ?';
            $paramsDem[] = $idCat;
        }
        if ($ville !== '') {
            $whereDon[]  = '(d.ville = ? OR d.localisation LIKE ?)';
            $paramsDon[] = $ville;
            $paramsDon[] = '%' . $ville . '%';
            $whereDem[]  = '(dm.ville = ? OR dm.localisation LIKE ?)';
            $paramsDem[] = $ville;
            $paramsDem[] = '%' . $ville . '%';
        }

        $sqlWhereDon = $whereDon ? (' WHERE ' . implode(' AND ', $whereDon)) : '';
        $sqlWhereDem = $whereDem ? (' WHERE ' . implode(' AND ', $whereDem)) : '';

        // 1. Par statut filtré
        $parStatut = array_fill_keys(array_keys(self::STATUTS), 0);
        $stStat = $pdo->prepare("SELECT d.statut, COUNT(*) AS nb, COALESCE(SUM(d.quantite_initiale),0) AS qte, COALESCE(SUM(d.quantite_distribuee),0) AS dist FROM dons d{$sqlWhereDon} GROUP BY d.statut");
        $stStat->execute($paramsDon);
        $total = 0;
        $totalQte = 0;
        $totalDistQte = 0;
        foreach ($stStat->fetchAll() as $r) {
            $total += (int)$r['nb'];
            $totalQte += (int)$r['qte'];
            $totalDistQte += (int)$r['dist'];
            if (isset($parStatut[$r['statut']])) {
                $parStatut[$r['statut']] = (int)$r['nb'];
            }
        }

        $stUrg = $pdo->prepare('SELECT COUNT(*) FROM dons d' . ($whereDon ? $sqlWhereDon . ' AND d.urgent = 1' : ' WHERE d.urgent = 1'));
        $stUrg->execute($paramsDon);
        $urgents = (int)$stUrg->fetchColumn();

        // Nombre de dons distribués (complets + partiels)
        $donsDistribues = $parStatut['distribue'] + $parStatut['partiellement_distribue'];

        // Quantité totale distribuée depuis table distributions (fallback sur dons.quantite_distribuee)
        $stDistSum = $pdo->prepare(
            "SELECT COALESCE(SUM(dist.quantite_distribuee), 0)
             FROM distributions dist
             INNER JOIN dons d ON d.id_dons = dist.id_dons
             {$sqlWhereDon}"
        );
        $stDistSum->execute($paramsDon);
        $qtyFromDist = (int)$stDistSum->fetchColumn();
        $quantiteTotaleDistribuee = max($qtyFromDist, $totalDistQte);

        // Bénéficiaires aidés (distributions distinctes + réservations confirmées + demandes satisfaites)
        $stBenDist = $pdo->prepare(
            "SELECT COUNT(DISTINCT COALESCE(CAST(dist.id_user_beneficiaire AS CHAR), dist.beneficiaire_nom))
             FROM distributions dist
             INNER JOIN dons d ON d.id_dons = dist.id_dons
             {$sqlWhereDon}"
        );
        $stBenDist->execute($paramsDon);
        $benFromDist = (int)$stBenDist->fetchColumn();

        $stDemSat = $pdo->prepare(
            "SELECT COUNT(*) FROM demandes_dons dm" . ($whereDem ? $sqlWhereDem . " AND dm.statut IN ('satisfaite','partiellement_satisfaite')" : " WHERE dm.statut IN ('satisfaite','partiellement_satisfaite')")
        );
        $stDemSat->execute($paramsDem);
        $demandesSatisfaitesCount = (int)$stDemSat->fetchColumn();
        $beneficiairesAides = $benFromDist + $demandesSatisfaitesCount;

        // Donateurs actifs (donateurs distincts ayant au moins un don non refusé)
        $stDonors = $pdo->prepare(
            "SELECT COUNT(DISTINCT COALESCE(NULLIF(CAST(d.id_user AS CHAR), ''), NULLIF(d.email_donateur, ''), NULLIF(d.owner_token, ''), CONCAT('don_', d.id_dons)))
             FROM dons d" . ($whereDon ? $sqlWhereDon . " AND d.statut <> 'refuse'" : " WHERE d.statut <> 'refuse'")
        );
        $stDonors->execute($paramsDon);
        $donateursActifs = (int)$stDonors->fetchColumn();

        // Taux d'acceptation & Taux de réussite des distributions
        $positifs = $parStatut['accepte'] + $parStatut['reserve'] + $parStatut['partiellement_distribue'] + $parStatut['distribue'] + $parStatut['cloture'];
        $traites  = $positifs + $parStatut['refuse'];
        $tauxAcceptation = $traites > 0 ? round(($positifs / $traites) * 100, 1) : null;
        $tauxReussite    = $positifs > 0 ? round(($donsDistribues / $positifs) * 100, 1) : 0.0;

        // Délai moyen validation
        $stAvg = $pdo->prepare(
            "SELECT AVG(TIMESTAMPDIFF(MINUTE, d.date_publication, d.date_validation))
             FROM dons d" . ($whereDon ? $sqlWhereDon . ' AND d.date_validation IS NOT NULL AND d.date_validation >= d.date_publication' : ' WHERE d.date_validation IS NOT NULL AND d.date_validation >= d.date_publication')
        );
        $stAvg->execute($paramsDon);
        $avgMin = $stAvg->fetchColumn();
        $delaiMoyenMinutes = $avgMin !== null ? (int)round((float)$avgMin) : null;

        // Répartition par état
        $parEtat = array_fill_keys(array_keys(self::ETATS), 0);
        $stEtat = $pdo->prepare("SELECT d.etat_produit, COUNT(*) AS nb FROM dons d{$sqlWhereDon} GROUP BY d.etat_produit");
        $stEtat->execute($paramsDon);
        foreach ($stEtat->fetchAll() as $r) {
            if (isset($parEtat[$r['etat_produit']])) {
                $parEtat[$r['etat_produit']] = (int)$r['nb'];
            }
        }

        // Catégories les plus demandées (dons + demandes)
        $stCats = $pdo->prepare(
            "SELECT c.nom_cat,
                    (SELECT COUNT(*) FROM dons d WHERE d.id_cat = c.id_cat" . ($dateCutoff ? " AND d.date_publication >= ?" : "") . ($ville !== '' ? " AND (d.ville = ? OR d.localisation LIKE ?)" : "") . ") AS nb_dons,
                    (SELECT COUNT(*) FROM demandes_dons dm WHERE dm.id_cat = c.id_cat" . ($dateCutoff ? " AND dm.date_publication >= ?" : "") . ($ville !== '' ? " AND (dm.ville = ? OR dm.localisation LIKE ?)" : "") . ") AS nb_demandes
             FROM categories c
             ORDER BY (nb_demandes + nb_dons) DESC, c.nom_cat ASC
             LIMIT 6"
        );
        $catParams = [];
        if ($dateCutoff) { $catParams[] = $dateCutoff; }
        if ($ville !== '') { $catParams[] = $ville; $catParams[] = '%' . $ville . '%'; }
        if ($dateCutoff) { $catParams[] = $dateCutoff; }
        if ($ville !== '') { $catParams[] = $ville; $catParams[] = '%' . $ville . '%'; }
        $stCats->execute($catParams);
        $categoriesDemandees = $stCats->fetchAll();

        // Villes les plus actives
        $stVilles = $pdo->prepare(
            "SELECT ville_clean, COUNT(*) AS total
             FROM (
                SELECT COALESCE(NULLIF(TRIM(d.ville), ''), TRIM(SUBSTRING_INDEX(d.localisation, ',', 1))) AS ville_clean
                FROM dons d{$sqlWhereDon}
                UNION ALL
                SELECT COALESCE(NULLIF(TRIM(dm.ville), ''), TRIM(SUBSTRING_INDEX(dm.localisation, ',', 1))) AS ville_clean
                FROM demandes_dons dm{$sqlWhereDem}
             ) AS t
             WHERE ville_clean IS NOT NULL AND ville_clean <> ''
             GROUP BY ville_clean
             ORDER BY total DESC
             LIMIT 6"
        );
        $stVilles->execute(array_merge($paramsDon, $paramsDem));
        $villesActives = $stVilles->fetchAll();

        // Évolution mensuelle des dons & demandes satisfaites (6 derniers mois)
        $moisMap = [];
        $nomsMois = [
            '01' => 'Jan', '02' => 'Fév', '03' => 'Mar', '04' => 'Avr',
            '05' => 'Mai', '06' => 'Juin', '07' => 'Juil', '08' => 'Août',
            '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Déc',
        ];
        for ($i = 5; $i >= 0; $i--) {
            $ts  = strtotime("-$i months");
            $ym  = date('Y-m', $ts);
            $m   = date('m', $ts);
            $y   = date('Y', $ts);
            $moisMap[$ym] = ['label' => ($nomsMois[$m] ?? $m) . ' ' . $y, 'count' => 0, 'demandes_satisfaites' => 0];
        }

        $stMois = $pdo->prepare(
            "SELECT DATE_FORMAT(d.date_publication, '%Y-%m') AS ym, COUNT(*) AS nb
             FROM dons d" . ($whereDon ? $sqlWhereDon . ' AND d.date_publication >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)' : ' WHERE d.date_publication >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)') . "
             GROUP BY ym ORDER BY ym ASC"
        );
        $stMois->execute($paramsDon);
        foreach ($stMois->fetchAll() as $r) {
            if (isset($moisMap[$r['ym']])) {
                $moisMap[$r['ym']]['count'] = (int)$r['nb'];
            }
        }

        $stMoisDem = $pdo->prepare(
            "SELECT DATE_FORMAT(dm.date_publication, '%Y-%m') AS ym, COUNT(*) AS nb
             FROM demandes_dons dm" . ($whereDem ? $sqlWhereDem . " AND dm.statut IN ('satisfaite','partiellement_satisfaite') AND dm.date_publication >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)" : " WHERE dm.statut IN ('satisfaite','partiellement_satisfaite') AND dm.date_publication >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)") . "
             GROUP BY ym ORDER BY ym ASC"
        );
        $stMoisDem->execute($paramsDem);
        foreach ($stMoisDem->fetchAll() as $r) {
            if (isset($moisMap[$r['ym']])) {
                $moisMap[$r['ym']]['demandes_satisfaites'] = (int)$r['nb'];
            }
        }

        // Réservations expirées
        $stExp = $pdo->prepare(
            "SELECT COUNT(*) FROM reservations r
             INNER JOIN dons d ON d.id_dons = r.id_dons" . ($whereDon ? $sqlWhereDon . " AND r.statut = 'expiree'" : " WHERE r.statut = 'expiree'")
        );
        $stExp->execute($paramsDon);
        $reservationsExpirees = (int)$stExp->fetchColumn();

        // Liste de toutes les villes connues pour le filtre
        $allVilles = $pdo->query(
            "SELECT DISTINCT v FROM (
                SELECT TRIM(ville) AS v FROM dons WHERE ville IS NOT NULL AND ville <> ''
                UNION
                SELECT TRIM(ville) AS v FROM demandes_dons WHERE ville IS NOT NULL AND ville <> ''
             ) x ORDER BY v ASC"
        )->fetchAll(PDO::FETCH_COLUMN);

        return [
            'total'                      => $total,
            'total_qte'                  => $totalQte,
            'urgents'                    => $urgents,
            'par_statut'                 => $parStatut,
            'taux_acceptation'           => $tauxAcceptation,
            'traites'                    => $traites,
            'delai_moyen_minutes'        => $delaiMoyenMinutes,
            'par_etat'                   => $parEtat,
            'par_mois'                   => array_values($moisMap),
            'dons_distribues'            => $donsDistribues,
            'quantite_totale_distribuee' => $quantiteTotaleDistribuee,
            'beneficiaires_aides'        => $beneficiairesAides,
            'donateurs_actifs'           => $donateursActifs,
            'taux_reussite'              => $tauxReussite,
            'categories_demandees'       => $categoriesDemandees,
            'villes_actives'             => $villesActives,
            'reservations_expirees'      => $reservationsExpirees,
            'villes_list'                => $allVilles,
        ];
    }

    /** Attache le tableau 'photos' à chaque don sans requête N+1 */
    public static function attachPhotos(array $dons): array
    {
        if (!$dons || !class_exists('DonPhoto')) {
            return $dons;
        }

        $ids = array_column($dons, 'id_dons');
        $grouped = DonPhoto::byDons($ids);

        foreach ($dons as &$d) {
            $id = (int)$d['id_dons'];
            $list = $grouped[$id] ?? [];
            if (!$list && !empty($d['photo'])) {
                $list = [['id_photo' => 0, 'id_dons' => $id, 'fichier' => $d['photo'], 'ordre' => 0]];
            }
            $d['photos'] = $list;
        }
        unset($d);

        return $dons;
    }
}
