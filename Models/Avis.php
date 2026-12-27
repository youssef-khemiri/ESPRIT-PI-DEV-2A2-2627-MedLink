<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Avis model.
 *
 * Reviews are stored in `avis` with one row per (product, user) pair. The
 * author name is stored as a snapshot (`auteur_nom`) so the review never depends
 * on a user table.
 */

require_once __DIR__ . '/../config.php';

final class Avis
{
    /**
     * Every review of one product, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forProduit(int $idProduit): array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_avis, id_produit, id_user, auteur_nom, note, commentaire, date_creation
             FROM avis
             WHERE id_produit = :id_produit
             ORDER BY date_creation DESC, id_avis DESC'
        );
        $stmt->execute([':id_produit' => $idProduit]);

        return $stmt->fetchAll();
    }

    /**
     * Find one review by id.
     *
     * @return array<string, mixed>|null
     */
    public static function find(int $idAvis): ?array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_avis, id_produit, id_user, auteur_nom, note, commentaire, date_creation
             FROM avis
             WHERE id_avis = :id_avis'
        );
        $stmt->execute([':id_avis' => $idAvis]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Find the review written by one user for one product.
     *
     * @return array<string, mixed>|null
     */
    public static function findByUserAndProduct(int $idUser, int $idProduit): ?array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_avis, id_produit, id_user, auteur_nom, note, commentaire, date_creation
             FROM avis
             WHERE id_user = :id_user AND id_produit = :id_produit'
        );
        $stmt->execute([
            ':id_user' => $idUser,
            ':id_produit' => $idProduit,
        ]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Create a review. The UNIQUE (id_produit, id_user) key is the final guard.
     */
    public static function create(
        int $idProduit,
        int $idUser,
        string $auteurNom,
        int $note,
        string $commentaire
    ): bool {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'INSERT INTO avis (id_produit, id_user, auteur_nom, note, commentaire)
             VALUES (:id_produit, :id_user, :auteur_nom, :note, :commentaire)'
        );

        return $stmt->execute([
            ':id_produit' => $idProduit,
            ':id_user' => $idUser,
            ':auteur_nom' => $auteurNom,
            ':note' => $note,
            ':commentaire' => $commentaire,
        ]);
    }

    /**
     * Update a review, only when it belongs to the given user.
     */
    public static function updateOwn(int $idAvis, int $idUser, int $note, string $commentaire): bool
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'UPDATE avis
             SET note = :note, commentaire = :commentaire
             WHERE id_avis = :id_avis AND id_user = :id_user'
        );
        $stmt->execute([
            ':id_avis' => $idAvis,
            ':id_user' => $idUser,
            ':note' => $note,
            ':commentaire' => $commentaire,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete a review, only when it belongs to the given user.
     */
    public static function removeOwn(int $idAvis, int $idUser): bool
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'DELETE FROM avis WHERE id_avis = :id_avis AND id_user = :id_user'
        );
        $stmt->execute([
            ':id_avis' => $idAvis,
            ':id_user' => $idUser,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete any review (back-office moderation).
     */
    public static function remove(int $idAvis): bool
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'DELETE FROM avis WHERE id_avis = :id_avis'
        );

        return $stmt->execute([':id_avis' => $idAvis]);
    }

    /**
     * Every review with its product, for the moderation page.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allWithProduit(): array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT a.id_avis, a.id_produit, a.id_user, a.auteur_nom, a.note, a.commentaire,
                    a.date_creation, p.nom_prod, p.image
             FROM avis a
             JOIN produit p ON p.id_prod = a.id_produit
             ORDER BY a.date_creation DESC, a.id_avis DESC'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Top rated products that have at least one review (homepage).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function topRatedProducts(int $limit = 4): array
    {
        $limit = max(1, min(24, $limit));

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT p.id_prod, p.nom_prod, p.description, p.prix, p.stock, p.categorie, p.image,
                    COALESCE(
                        (SELECT pm.chemin FROM produit_media pm WHERE pm.id_produit = p.id_prod ORDER BY pm.ordre ASC, pm.id_media ASC LIMIT 1),
                        p.image
                    ) AS cover_chemin,
                    COALESCE(
                        (SELECT pm.type FROM produit_media pm WHERE pm.id_produit = p.id_prod ORDER BY pm.ordre ASC, pm.id_media ASC LIMIT 1),
                        \'image\'
                    ) AS cover_type,
                    ROUND(AVG(a.note), 1) AS note_moyenne,
                    COUNT(a.id_avis) AS nb_avis
             FROM produit p
             JOIN avis a ON a.id_produit = p.id_prod
             GROUP BY p.id_prod, p.nom_prod, p.description, p.prix, p.stock, p.categorie, p.image
             HAVING COUNT(a.id_avis) >= 1
             ORDER BY AVG(a.note) DESC, COUNT(a.id_avis) DESC, p.id_prod DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Rating counts (1..5), total and average for a date period (dashboard).
     *
     * @return array{counts: array<int, int>, total: int, average: float}
     */
    public static function distribution(?string $from = null, ?string $to = null): array
    {
        [$where, $params] = self::buildDateRangeWhere($from, $to, 'date_creation');

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT note, COUNT(*) AS nb
             FROM avis'
            . $where
            . ' GROUP BY note'
        );
        $stmt->execute($params);

        $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $total = 0;
        $weightedSum = 0;

        foreach ($stmt->fetchAll() as $row) {
            $note = (int) ($row['note'] ?? 0);
            $nb = (int) ($row['nb'] ?? 0);
            if ($note >= 1 && $note <= 5 && $nb > 0) {
                $counts[$note] = $nb;
                $total += $nb;
                $weightedSum += $note * $nb;
            }
        }

        return [
            'counts' => $counts,
            'total' => $total,
            'average' => $total > 0 ? round($weightedSum / $total, 1) : 0.0,
        ];
    }

    /**
     * Latest reviews with product name, optionally scoped to a date period (dashboard).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function latest(int $limit = 5, ?string $from = null, ?string $to = null): array
    {
        $limit = max(1, min(50, $limit));
        [$where, $params] = self::buildDateRangeWhere($from, $to, 'a.date_creation');

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT a.id_avis, a.id_produit, a.id_user, a.auteur_nom, a.note,
                    a.commentaire, a.date_creation, p.nom_prod
             FROM avis a
             JOIN produit p ON p.id_prod = a.id_produit'
            . $where
            . ' ORDER BY a.date_creation DESC, a.id_avis DESC
             LIMIT :limit'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Build a safe inclusive TIMESTAMP range condition for YYYY-MM-DD bounds.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private static function buildDateRangeWhere(?string $from, ?string $to, string $column): array
    {
        $conditions = [];
        $params = [];

        if ($from !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $conditions[] = $column . ' >= :from_dt';
            $params[':from_dt'] = $from . ' 00:00:00';
        }
        if ($to !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $conditions[] = $column . ' <= :to_dt';
            $params[':to_dt'] = $to . ' 23:59:59';
        }

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $params];
    }
}
