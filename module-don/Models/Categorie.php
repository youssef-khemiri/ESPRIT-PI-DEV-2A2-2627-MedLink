<?php
/**
 * Accès aux données de la table categories.
 */
class Categorie
{
    /** Toutes les catégories + nombre de dons (jointure LEFT JOIN), « Autre » en dernier */
    public static function all(bool $includeAutre = true): array
    {
        $where = $includeAutre ? '' : "WHERE c.est_systeme = 0 AND LOWER(TRIM(c.nom_cat)) <> 'autre'";
        $sql = "SELECT c.id_cat, c.nom_cat, c.description, c.est_systeme, COUNT(d.id_dons) AS nb_dons
                FROM categories c
                LEFT JOIN dons d ON d.id_cat = c.id_cat
                $where
                GROUP BY c.id_cat, c.nom_cat, c.description, c.est_systeme
                ORDER BY c.est_systeme ASC, c.nom_cat ASC";
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM categories WHERE id_cat = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function findByName(string $name): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM categories WHERE LOWER(TRIM(nom_cat)) = LOWER(TRIM(?)) LIMIT 1');
        $st->execute([$name]);
        return $st->fetch() ?: null;
    }

    public static function existsName(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM categories WHERE LOWER(TRIM(nom_cat)) = LOWER(TRIM(?))';
        $params = [$name];
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id_cat <> ?';
            $params[] = $excludeId;
        }
        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return (int)$st->fetchColumn() > 0;
    }

    public static function isAutre(array $cat): bool
    {
        return !empty($cat['est_systeme']) || mb_strtolower(trim((string)($cat['nom_cat'] ?? '')), 'UTF-8') === 'autre';
    }

    public static function ensureAutreExists(): int
    {
        $existing = self::findByName('Autre');
        if ($existing) {
            if (empty($existing['est_systeme'])) {
                Database::pdo()->prepare('UPDATE categories SET est_systeme = 1 WHERE id_cat = ?')
                    ->execute([(int)$existing['id_cat']]);
            }
            return (int)$existing['id_cat'];
        }

        $pdo = Database::pdo();
        $st = $pdo->prepare("INSERT INTO categories (nom_cat, description, est_systeme) VALUES ('Autre', 'Catégorie personnalisée précisée par le publiant', 1)");
        $st->execute();
        return (int)$pdo->lastInsertId();
    }

    public static function create(array $d): void
    {
        $st = Database::pdo()->prepare('INSERT INTO categories (nom_cat, description) VALUES (?, ?)');
        $st->execute([$d['nom_cat'], $d['description']]);
    }

    public static function update(int $id, array $d): void
    {
        $st = Database::pdo()->prepare('UPDATE categories SET nom_cat = ?, description = ? WHERE id_cat = ?');
        $st->execute([$d['nom_cat'], $d['description'], $id]);
    }

    public static function delete(int $id): void
    {
        $cat = self::find($id);
        if ($cat && self::isAutre($cat)) {
            throw new RuntimeException('La catégorie système « Autre » ne peut pas être supprimée.');
        }
        $st = Database::pdo()->prepare('DELETE FROM categories WHERE id_cat = ?');
        $st->execute([$id]);
    }
}
