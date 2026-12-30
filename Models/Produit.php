<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Produit model.
 *
 * Owns every database access for the `produit` table and the storage of the
 * uploaded product images. No HTML and no request handling happens here:
 * controllers pass plain values in and receive rows or booleans back.
 *
 * Reads return associative arrays (the shape the views expect), while
 * writes use the entity object built by the constructor.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/ProduitMedia.php';

final class Produit
{
    private int $idProd;
    private string $nomProd;
    private string $description;
    private float $prix;
    private int $stock;
    private string $categorie;
    private ?string $image;

    public function __construct(
        int $idProd,
        string $nomProd,
        string $description,
        float $prix,
        int $stock,
        string $categorie,
        ?string $image = null
    ) {
        $this->idProd = $idProd;
        $this->nomProd = $nomProd;
        $this->description = $description;
        $this->prix = $prix;
        $this->stock = $stock;
        $this->categorie = $categorie;
        $this->image = $image;
    }

    public function getIdProd(): int
    {
        return $this->idProd;
    }

    public function getNomProd(): string
    {
        return $this->nomProd;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getPrix(): float
    {
        return $this->prix;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function getCategorie(): string
    {
        return $this->categorie;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setIdProd(int $idProd): void
    {
        $this->idProd = $idProd;
    }

    public function setNomProd(string $nomProd): void
    {
        $this->nomProd = $nomProd;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function setPrix(float $prix): void
    {
        $this->prix = $prix;
    }

    public function setStock(int $stock): void
    {
        $this->stock = $stock;
    }

    public function setCategorie(string $categorie): void
    {
        $this->categorie = $categorie;
    }

    public function setImage(?string $image): void
    {
        $this->image = $image;
    }

    /**
     * Return every product, newest first, optionally filtered by category.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(?string $categorie = null): array
    {
        $sql = 'SELECT p.id_prod, p.nom_prod, p.description, p.prix, p.stock, p.categorie, p.image,
                       COALESCE(
                           (SELECT pm.chemin FROM produit_media pm WHERE pm.id_produit = p.id_prod ORDER BY pm.ordre ASC, pm.id_media ASC LIMIT 1),
                           p.image
                       ) AS cover_chemin,
                       COALESCE(
                           (SELECT pm.type FROM produit_media pm WHERE pm.id_produit = p.id_prod ORDER BY pm.ordre ASC, pm.id_media ASC LIMIT 1),
                           \'image\'
                       ) AS cover_type
                FROM produit p';
        $params = [];

        if ($categorie !== null && $categorie !== '') {
            $sql .= ' WHERE p.categorie = :categorie';
            $params[':categorie'] = $categorie;
        }

        $sql .= ' ORDER BY p.id_prod DESC';

        $stmt = MarketplaceConfig::getConnexion()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Dynamic catalogue search: keyword, category, price range, availability,
     * sorting and pagination. A single prepared statement is built from the
     * active filters, and every value stays bound.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function search(array $filters): array
    {
        $pdo = MarketplaceConfig::getConnexion();
        [$where, $params] = self::buildSearchWhere($filters);

        $perPage = max(1, min(48, (int) ($filters['per_page'] ?? 9)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        $orderBy = self::buildOrderBy((string) ($filters['tri'] ?? 'recent'));

        $sql = 'SELECT p.id_prod, p.nom_prod, p.description, p.prix, p.stock, p.categorie, p.image,
                       COALESCE(
                           (SELECT pm.chemin FROM produit_media pm WHERE pm.id_produit = p.id_prod ORDER BY pm.ordre ASC, pm.id_media ASC LIMIT 1),
                           p.image
                       ) AS cover_chemin,
                       COALESCE(
                           (SELECT pm.type FROM produit_media pm WHERE pm.id_produit = p.id_prod ORDER BY pm.ordre ASC, pm.id_media ASC LIMIT 1),
                           \'image\'
                       ) AS cover_type,
                       COALESCE(ROUND(AVG(a.note), 1), 0) AS note_moyenne,
                       COUNT(a.id_avis) AS nb_avis
                FROM produit p
                LEFT JOIN avis a ON a.id_produit = p.id_prod'
             . $where
             . ' GROUP BY p.id_prod, p.nom_prod, p.description, p.prix, p.stock, p.categorie, p.image'
             . ' ORDER BY ' . $orderBy
             . ' LIMIT :limit OFFSET :offset';

        $stmt = $pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Count the rows matching the catalogue filters (pagination).
     *
     * @param array<string, mixed> $filters
     */
    public static function countSearch(array $filters): int
    {
        [$where, $params] = self::buildSearchWhere($filters);

        $stmt = MarketplaceConfig::getConnexion()->prepare('SELECT COUNT(*) FROM produit p' . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Return the distinct categories, sorted alphabetically.
     *
     * @return array<int, string>
     */
    public static function categories(): array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            // Les catégories utilisées par les produits et celles déclarées dans la table `categories`.
            'SELECT categorie FROM produit
             UNION SELECT nom_cat COLLATE utf8mb4_unicode_ci FROM categories
             ORDER BY categorie'
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Return a single product row with its rating summary, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function find(int $idProd): ?array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT p.id_prod, p.nom_prod, p.description, p.prix, p.stock, p.categorie, p.image,
                    COALESCE(ROUND(AVG(a.note), 1), 0) AS note_moyenne,
                    COUNT(a.id_avis) AS nb_avis
             FROM produit p
             LEFT JOIN avis a ON a.id_produit = p.id_prod
             WHERE p.id_prod = :id_prod
             GROUP BY p.id_prod, p.nom_prod, p.description, p.prix, p.stock, p.categorie, p.image'
        );
        $stmt->execute([':id_prod' => $idProd]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Return several products keyed by their id (used by the cart).
     *
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public static function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($ids as $index => $id) {
            $key = ':id' . $index;
            $placeholders[] = $key;
            $params[$key] = $id;
        }

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_prod, nom_prod, description, prix, stock, categorie, image
             FROM produit
             WHERE id_prod IN (' . implode(', ', $placeholders) . ')'
        );
        $stmt->execute($params);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[(int) $row['id_prod']] = $row;
        }

        return $rows;
    }

    /**
     * Return the product as an entity, or null when it does not exist.
     */
    public static function findEntity(int $idProd): ?self
    {
        $row = self::find($idProd);

        if ($row === null) {
            return null;
        }

        return new self(
            (int) $row['id_prod'],
            (string) $row['nom_prod'],
            (string) $row['description'],
            (float) $row['prix'],
            (int) $row['stock'],
            (string) $row['categorie'],
            $row['image'] !== null ? (string) $row['image'] : null
        );
    }

    /**
     * Tell whether a product exists.
     */
    public static function exists(int $idProd): bool
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT 1 FROM produit WHERE id_prod = :id_prod'
        );
        $stmt->execute([':id_prod' => $idProd]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Delete a product by id, including its uploaded image file.
     */
    public static function remove(int $idProd): bool
    {
        $image = null;
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT image FROM produit WHERE id_prod = :id_prod'
        );
        $stmt->execute([':id_prod' => $idProd]);
        $stored = $stmt->fetchColumn();
        if (is_string($stored) && $stored !== '') {
            $image = $stored;
        }

        ProduitMedia::deleteForProduit($idProd);

        $delete = MarketplaceConfig::getConnexion()->prepare(
            'DELETE FROM produit WHERE id_prod = :id_prod'
        );
        $removed = $delete->execute([':id_prod' => $idProd]);

        if ($removed) {
            self::deleteImageFile($image);
        }

        return $removed;
    }

    /**
     * Insert the current entity and store the generated id.
     */
    public function create(): bool
    {
        $pdo = MarketplaceConfig::getConnexion();

        $stmt = $pdo->prepare(
            'INSERT INTO produit (nom_prod, description, prix, stock, categorie, image)
             VALUES (:nom_prod, :description, :prix, :stock, :categorie, :image)'
        );

        $created = $stmt->execute([
            ':nom_prod' => $this->nomProd,
            ':description' => $this->description,
            ':prix' => $this->prix,
            ':stock' => $this->stock,
            ':categorie' => $this->categorie,
            ':image' => $this->image,
        ]);

        $this->idProd = (int) $pdo->lastInsertId();

        return $created;
    }

    /**
     * Update the current entity.
     */
    public function update(): bool
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'UPDATE produit
             SET nom_prod = :nom_prod,
                 description = :description,
                 prix = :prix,
                 stock = :stock,
                 categorie = :categorie,
                 image = :image
             WHERE id_prod = :id_prod'
        );

        return $stmt->execute([
            ':id_prod' => $this->idProd,
            ':nom_prod' => $this->nomProd,
            ':description' => $this->description,
            ':prix' => $this->prix,
            ':stock' => $this->stock,
            ':categorie' => $this->categorie,
            ':image' => $this->image,
        ]);
    }

    /**
     * Delete the current entity.
     */
    public function delete(): bool
    {
        return self::remove($this->idProd);
    }

    /**
     * Public URL of a product image, or the shared placeholder.
     */
    public static function imageUrl(?string $image): string
    {
        if ($image === null || trim($image) === '') {
            return self::placeholderUrl();
        }

        $clean = ltrim(str_replace('\\', '/', trim($image)), '/');
        if (str_starts_with($clean, 'Views/')) {
            $path = $clean;
        } elseif (str_starts_with($clean, 'uploads/')) {
            $path = 'Views/assets/' . $clean;
        } else {
            $path = 'Views/assets/img/' . $clean;
        }

        return function_exists('marketplace_asset_url') ? marketplace_asset_url($path) : $path;
    }

    /**
     * URL of the placeholder shown when a product has no image.
     */
    public static function placeholderUrl(): string
    {
        return function_exists('marketplace_asset_url')
            ? marketplace_asset_url('Views/assets/img/placeholder-product.svg')
            : 'Views/assets/img/placeholder-product.svg';
    }

    /**
     * Remove an uploaded image file from disk (never the placeholder).
     */
    public static function deleteImageFile(?string $image): void
    {
        if ($image === null || trim($image) === '') {
            return;
        }

        ProduitMedia::deleteFile($image);
    }

    /**
     * Build the WHERE clause shared by search() and countSearch().
     *
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private static function buildSearchWhere(array $filters): array
    {
        $conditions = [];
        $params = [];

        $keyword = trim((string) ($filters['q'] ?? ''));
        // Chaque mot doit se trouver dans le nom, la description ou la catégorie, dans n'importe quel ordre.
        // Le « s » ou « x » final est ignoré : « couche bébé » trouve « Couches bébé ».
        $words = preg_split('/[\s\-\']+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach (array_slice($words, 0, 8) as $i => $word) {
            if (mb_strlen($word) > 3) {
                $word = preg_replace('/[sx]$/iu', '', $word);
            }
            $like = '%' . addcslashes($word, '%_\\') . '%';
            $conditions[] = "(p.nom_prod LIKE :n$i OR p.description LIKE :d$i OR p.categorie LIKE :c$i)";
            $params[":n$i"] = $params[":d$i"] = $params[":c$i"] = $like;
        }

        $categorie = trim((string) ($filters['categorie'] ?? ''));
        if ($categorie !== '') {
            $conditions[] = 'p.categorie = :categorie';
            $params[':categorie'] = $categorie;
        }

        $prixMin = $filters['prix_min'] ?? '';
        if ($prixMin !== '' && is_numeric($prixMin)) {
            $conditions[] = 'p.prix >= :prix_min';
            $params[':prix_min'] = (float) $prixMin;
        }

        $prixMax = $filters['prix_max'] ?? '';
        if ($prixMax !== '' && is_numeric($prixMax)) {
            $conditions[] = 'p.prix <= :prix_max';
            $params[':prix_max'] = (float) $prixMax;
        }

        if (!empty($filters['dispo'])) {
            $conditions[] = 'p.stock > 0';
        }

        return [
            $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions),
            $params,
        ];
    }

    /**
     * Latest products with cover media and rating summary (homepage).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function latest(int $limit = 8): array
    {
        $limit = max(1, min(48, $limit));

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
                    COALESCE(ROUND(AVG(a.note), 1), 0) AS note_moyenne,
                    COUNT(a.id_avis) AS nb_avis
             FROM produit p
             LEFT JOIN avis a ON a.id_produit = p.id_prod
             GROUP BY p.id_prod, p.nom_prod, p.description, p.prix, p.stock, p.categorie, p.image
             ORDER BY p.id_prod DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Number of products per category (homepage).
     *
     * @return array<int, array{categorie: string, nb_produits: int}>
     */
    public static function countByCategory(): array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT categorie, COUNT(*) AS nb_produits
             FROM produit
             GROUP BY categorie
             ORDER BY nb_produits DESC, categorie ASC'
        );
        $stmt->execute();

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'categorie' => (string) ($row['categorie'] ?? ''),
                'nb_produits' => (int) ($row['nb_produits'] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Products at or below the low-stock threshold (back office dashboard).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function lowStock(int $threshold = MARKETPLACE_STOCK_FAIBLE, int $limit = 5): array
    {
        $threshold = max(0, $threshold);
        $limit = max(1, min(50, $limit));

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_prod, nom_prod, categorie, stock, prix
             FROM produit
             WHERE stock <= :threshold
             ORDER BY stock ASC, id_prod DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':threshold', $threshold, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Aggregated stock state breakdown (back office dashboard).
     *
     * @return array{total: int, in_stock: int, low_stock: int, out_of_stock: int}
     */
    public static function stockSummary(int $threshold = MARKETPLACE_STOCK_FAIBLE): array
    {
        $threshold = max(0, $threshold);

        // Native prepared statements forbid reusing the same named marker twice.
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN stock > :threshold_in THEN 1 ELSE 0 END), 0) AS in_stock,
                    COALESCE(SUM(CASE WHEN stock > 0 AND stock <= :threshold_low THEN 1 ELSE 0 END), 0) AS low_stock,
                    COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END), 0) AS out_of_stock
             FROM produit'
        );
        $stmt->bindValue(':threshold_in', $threshold, PDO::PARAM_INT);
        $stmt->bindValue(':threshold_low', $threshold, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'in_stock' => (int) ($row['in_stock'] ?? 0),
            'low_stock' => (int) ($row['low_stock'] ?? 0),
            'out_of_stock' => (int) ($row['out_of_stock'] ?? 0),
        ];
    }

    /**
     * Map the sort key sent by the catalogue to a safe ORDER BY clause.
     */
    private static function buildOrderBy(string $tri): string
    {
        return match ($tri) {
            'prix_asc'  => 'p.prix ASC, p.id_prod DESC',
            'prix_desc' => 'p.prix DESC, p.id_prod DESC',
            'note'      => 'note_moyenne DESC, nb_avis DESC, p.id_prod DESC',
            'recent'    => 'p.id_prod DESC',
            default     => 'p.id_prod DESC',
        };
    }
}
