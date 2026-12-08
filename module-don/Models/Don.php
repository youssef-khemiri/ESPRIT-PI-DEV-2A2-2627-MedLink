<?php
/**
 * Accès aux données de la table dons.
 */
class Don
{
    public const STATUTS = [
        'en_attente' => 'En attente',
        'accepte'    => 'Accepté',
        'refuse'     => 'Refusé',
        'distribue'  => 'Distribué',
    ];

    public const ETATS = [
        'neuf'     => 'Neuf',
        'bon_etat' => 'Bon état',
        'usage'    => 'Usagé',
    ];

    // Jointure avec users (projet Utilisateurs) : nom et e-mail du compte qui a publié le don
    private const SELECT = 'SELECT d.*, c.nom_cat,
                                   u.first_name AS donateur_prenom, u.last_name AS donateur_nom, u.email AS donateur_email
                            FROM dons d
                            INNER JOIN categories c ON c.id_cat = d.id_cat
                            LEFT JOIN users u ON u.id = d.id_user';

    public static function all(): array
    {
        $rows = Database::pdo()
            ->query(self::SELECT . ' ORDER BY d.urgent DESC, d.date_publication DESC, d.id_dons DESC')
            ->fetchAll();
        return self::attachPhotos($rows);
    }

    /** Dons d'une catégorie (jointure dons + categories), urgents en tête */
    public static function byCategorie(int $idCat): array
    {
        $st = Database::pdo()->prepare(
            self::SELECT . ' WHERE d.id_cat = ? ORDER BY d.urgent DESC, d.date_publication DESC, d.id_dons DESC'
        );
        $st->execute([$idCat]);
        return self::attachPhotos($st->fetchAll());
    }

    /**
     * Filtrage avancé : mot-clé, catégorie, état du produit, urgence.
     */
    public static function filter(array $f): array
    {
        $where  = [];
        $params = [];

        $q = trim((string)($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(d.titre LIKE ? OR d.description LIKE ? OR d.localisation LIKE ? OR c.nom_cat LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $idCat = (int)($f['id_cat'] ?? 0);
        if ($idCat > 0) {
            $where[] = 'd.id_cat = ?';
            $params[] = $idCat;
        }

        $etat = (string)($f['etat'] ?? '');
        if ($etat !== '' && isset(self::ETATS[$etat])) {
            $where[] = 'd.etat_produit = ?';
            $params[] = $etat;
        }

        if (!empty($f['urgent'])) {
            $where[] = 'd.urgent = 1';
        }

        // « Mes dons » : uniquement les dons du compte connecté
        $idUser = (int)($f['id_user'] ?? 0);
        if ($idUser > 0) {
            $where[] = 'd.id_user = ?';
            $params[] = $idUser;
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

    /**
     * date_publication est remplie automatiquement par MySQL, statut = 'en_attente' par défaut.
     * id_user = compte connecté qui publie le don (clé étrangère vers users.id).
     */
    public static function create(array $d): int
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare(
            'INSERT INTO dons (titre, description, quantite, etat_produit, urgent, photo, localisation, email_donateur, id_cat, id_user)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['titre'],
            $d['description'],
            $d['quantite'],
            $d['etat_produit'],
            !empty($d['urgent']) ? 1 : 0,
            $d['photo'],
            $d['localisation'],
            $d['email_donateur'],
            $d['id_cat'],
            !empty($d['id_user']) ? (int)$d['id_user'] : null,
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $st = Database::pdo()->prepare(
            'UPDATE dons
             SET titre = ?, description = ?, quantite = ?, etat_produit = ?, urgent = ?,
                 photo = ?, localisation = ?, email_donateur = ?, id_cat = ?
             WHERE id_dons = ?'
        );
        $st->execute([
            $d['titre'],
            $d['description'],
            $d['quantite'],
            $d['etat_produit'],
            !empty($d['urgent']) ? 1 : 0,
            $d['photo'],
            $d['localisation'],
            $d['email_donateur'],
            $d['id_cat'],
            $id,
        ]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        if ($statut === 'en_attente') {
            $st = Database::pdo()->prepare('UPDATE dons SET statut = ?, date_validation = NULL WHERE id_dons = ?');
            $st->execute([$statut, $id]);
            return;
        }

        $st = Database::pdo()->prepare(
            'UPDATE dons SET statut = ?, date_validation = COALESCE(date_validation, NOW()) WHERE id_dons = ?'
        );
        $st->execute([$statut, $id]);
    }

    public static function delete(int $id): void
    {
        $st = Database::pdo()->prepare('DELETE FROM dons WHERE id_dons = ?');
        $st->execute([$id]);
    }

    /**
     * Recherche de dons par mots-clés (titre, description, localisation, catégorie)
     * avec filtre optionnel sur le statut, classée par urgence puis pertinence et date.
     */
    public static function searchByTerms(array $terms, ?string $statut = null, int $limit = 5): array
    {
        $where  = [];
        $params = [];

        if ($statut !== null && isset(self::STATUTS[$statut])) {
            $where[]  = 'd.statut = ?';
            $params[] = $statut;
        }

        $scoreParts = [];
        $termParts  = [];

        foreach ($terms as $term) {
            $like = '%' . $term . '%';
            $termParts[] = '(d.titre LIKE ? OR d.description LIKE ? OR d.localisation LIKE ? OR c.nom_cat LIKE ?)';
            array_push($params, $like, $like, $like, $like);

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
        $sql = 'SELECT statut, COUNT(*) AS total, COALESCE(SUM(quantite), 0) AS total_qte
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

    /** Statistiques détaillées pour le Dashboard Back Office (graphiques et KPI) */
    public static function dashboardStats(): array
    {
        $pdo   = Database::pdo();
        $basic = self::stats();

        $urgents = (int)$pdo->query('SELECT COUNT(*) FROM dons WHERE urgent = 1')->fetchColumn();

        // Taux d'acceptation sur les dons déjà traités (accepte + distribue) / (accepte + distribue + refuse)
        $positifs = $basic['par_statut']['accepte'] + $basic['par_statut']['distribue'];
        $traites  = $positifs + $basic['par_statut']['refuse'];
        $tauxAcceptation = $traites > 0 ? round(($positifs / $traites) * 100, 1) : null;

        // Délai moyen de validation en minutes (entre date_publication et date_validation)
        $avgMin = $pdo->query(
            'SELECT AVG(TIMESTAMPDIFF(MINUTE, date_publication, date_validation))
             FROM dons
             WHERE date_validation IS NOT NULL AND date_validation >= date_publication'
        )->fetchColumn();
        $delaiMoyenMinutes = $avgMin !== null ? (int)round((float)$avgMin) : null;

        // Répartition par état du produit
        $parEtat = array_fill_keys(array_keys(self::ETATS), 0);
        $etatRows = $pdo->query('SELECT etat_produit, COUNT(*) AS nb FROM dons GROUP BY etat_produit')->fetchAll();
        foreach ($etatRows as $r) {
            if (isset($parEtat[$r['etat_produit']])) {
                $parEtat[$r['etat_produit']] = (int)$r['nb'];
            }
        }

        // Dons par mois sur les 6 derniers mois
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
            $moisMap[$ym] = ['label' => ($nomsMois[$m] ?? $m) . ' ' . $y, 'count' => 0];
        }

        $moisRows = $pdo->query(
            "SELECT DATE_FORMAT(date_publication, '%Y-%m') AS ym, COUNT(*) AS nb
             FROM dons
             WHERE date_publication >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY ym
             ORDER BY ym ASC"
        )->fetchAll();

        foreach ($moisRows as $r) {
            if (isset($moisMap[$r['ym']])) {
                $moisMap[$r['ym']]['count'] = (int)$r['nb'];
            }
        }

        return [
            'total'               => $basic['total'],
            'total_qte'           => $basic['total_qte'],
            'urgents'             => $urgents,
            'par_statut'          => $basic['par_statut'],
            'taux_acceptation'    => $tauxAcceptation,
            'traites'             => $traites,
            'delai_moyen_minutes' => $delaiMoyenMinutes,
            'par_etat'            => $parEtat,
            'par_mois'            => array_values($moisMap),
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
