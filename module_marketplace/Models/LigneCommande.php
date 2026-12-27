<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * LigneCommande model.
 *
 * One row per product in an order. The product name and unit price are
 * snapshotted so the order history and the invoice keep the price paid at
 * purchase time, even if the product is edited or deleted later.
 */

require_once __DIR__ . '/../config.php';

final class LigneCommande
{
    /**
     * Insert one order line.
     */
    public static function insert(
        int $idCommande,
        int $idProduit,
        string $nomProduit,
        int $quantite,
        float $prixUnitaire
    ): bool {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'INSERT INTO ligne_commande (id_commande, id_produit, nom_produit, quantite, prix_unitaire)
             VALUES (:id_commande, :id_produit, :nom_produit, :quantite, :prix_unitaire)'
        );

        return $stmt->execute([
            ':id_commande' => $idCommande,
            ':id_produit' => $idProduit,
            ':nom_produit' => $nomProduit,
            ':quantite' => $quantite,
            ':prix_unitaire' => $prixUnitaire,
        ]);
    }

    /**
     * Every line of an order, oldest product first.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forCommande(int $idCommande): array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT l.id_ligne, l.id_commande, l.id_produit, l.nom_produit,
                    l.quantite, l.prix_unitaire, p.image
             FROM ligne_commande l
             LEFT JOIN produit p ON p.id_prod = l.id_produit
             WHERE l.id_commande = :id_commande
             ORDER BY l.id_ligne ASC'
        );
        $stmt->execute([':id_commande' => $idCommande]);

        return $stmt->fetchAll();
    }

    /**
     * Best-selling active products ordered by units sold, excluding cancelled orders (homepage).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function topSoldProducts(int $limit = 4): array
    {
        $limit = max(1, min(24, $limit));

        // Aggregate order lines first so joining reviews never multiplies quantities.
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT p.id_prod, p.nom_prod, p.description, p.prix, p.stock, p.categorie, p.image,
                    sales.total_vendus,
                    COALESCE(
                        (SELECT pm.chemin FROM produit_media pm WHERE pm.id_produit = p.id_prod ORDER BY pm.ordre ASC, pm.id_media ASC LIMIT 1),
                        p.image
                    ) AS cover_chemin,
                    COALESCE(
                        (SELECT pm.type FROM produit_media pm WHERE pm.id_produit = p.id_prod ORDER BY pm.ordre ASC, pm.id_media ASC LIMIT 1),
                        \'image\'
                    ) AS cover_type,
                    COALESCE((SELECT ROUND(AVG(a.note), 1) FROM avis a WHERE a.id_produit = p.id_prod), 0) AS note_moyenne,
                    (SELECT COUNT(*) FROM avis a WHERE a.id_produit = p.id_prod) AS nb_avis
             FROM (
                 SELECT l.id_produit, SUM(l.quantite) AS total_vendus
                 FROM ligne_commande l
                 JOIN commande c ON c.id_cmd = l.id_commande
                 WHERE l.id_produit IS NOT NULL
                   AND c.status <> \'Annulée\'
                 GROUP BY l.id_produit
             ) sales
             JOIN produit p ON p.id_prod = sales.id_produit
             ORDER BY sales.total_vendus DESC, p.id_prod DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Top sold products by quantity in a date period, excluding cancelled orders (dashboard).
     *
     * @return array<int, array{id_produit: int|null, nom_produit: string, quantite_vendue: int, ca_lignes: float}>
     */
    public static function topProducts(int $limit = 5, ?string $from = null, ?string $to = null): array
    {
        $limit = max(1, min(25, $limit));
        [$conditions, $params] = self::buildCommandeDateConditions($from, $to);

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT MAX(l.id_produit) AS id_produit,
                    MAX(COALESCE(p.nom_prod, l.nom_produit)) AS nom_produit,
                    COALESCE(SUM(l.quantite), 0) AS quantite_vendue,
                    COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS ca_lignes
             FROM ligne_commande l
             JOIN commande c ON c.id_cmd = l.id_commande
             LEFT JOIN produit p ON p.id_prod = l.id_produit
             WHERE c.status <> \'Annulée\''
            . ($conditions !== [] ? ' AND ' . implode(' AND ', $conditions) : '')
            . ' GROUP BY COALESCE(CAST(l.id_produit AS CHAR), CONCAT(\'deleted:\', l.nom_produit))
             ORDER BY quantite_vendue DESC, ca_lignes DESC
             LIMIT :limit'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'id_produit' => $row['id_produit'] !== null ? (int) $row['id_produit'] : null,
                'nom_produit' => (string) ($row['nom_produit'] ?? 'Produit'),
                'quantite_vendue' => (int) ($row['quantite_vendue'] ?? 0),
                'ca_lignes' => (float) ($row['ca_lignes'] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Line-item revenue and units sold grouped by category, excluding cancelled orders (dashboard).
     *
     * @return array<int, array{categorie: string, quantite_vendue: int, ca_lignes: float}>
     */
    public static function salesByCategory(?string $from = null, ?string $to = null): array
    {
        [$conditions, $params] = self::buildCommandeDateConditions($from, $to);

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT COALESCE(p.categorie, \'Other\') AS categorie,
                    COALESCE(SUM(l.quantite), 0) AS quantite_vendue,
                    COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS ca_lignes
             FROM ligne_commande l
             JOIN commande c ON c.id_cmd = l.id_commande
             LEFT JOIN produit p ON p.id_prod = l.id_produit
             WHERE c.status <> \'Annulée\''
            . ($conditions !== [] ? ' AND ' . implode(' AND ', $conditions) : '')
            . ' GROUP BY COALESCE(p.categorie, \'Other\')
             ORDER BY ca_lignes DESC, quantite_vendue DESC'
        );
        $stmt->execute($params);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'categorie' => (string) ($row['categorie'] ?? 'Autre'),
                'quantite_vendue' => (int) ($row['quantite_vendue'] ?? 0),
                'ca_lignes' => (float) ($row['ca_lignes'] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Safe YYYY-MM-DD conditions on `c.date_cmd`.
     *
     * @return array{0: array<int, string>, 1: array<string, string>}
     */
    private static function buildCommandeDateConditions(?string $from, ?string $to): array
    {
        $conditions = [];
        $params = [];

        if ($from !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $conditions[] = 'c.date_cmd >= :from_date';
            $params[':from_date'] = $from;
        }
        if ($to !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $conditions[] = 'c.date_cmd <= :to_date';
            $params[':to_date'] = $to;
        }

        return [$conditions, $params];
    }
}
