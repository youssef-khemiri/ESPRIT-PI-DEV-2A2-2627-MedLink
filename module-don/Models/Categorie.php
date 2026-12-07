<?php
/**
 * Accès aux données de la table categories.
 */
class Categorie
{
    /** Toutes les catégories + nombre de dons (jointure LEFT JOIN) */
    public static function all(): array
    {
        $sql = 'SELECT c.id_cat, c.nom_cat, c.description, COUNT(d.id_dons) AS nb_dons
                FROM categories c
                LEFT JOIN dons d ON d.id_cat = c.id_cat
                GROUP BY c.id_cat, c.nom_cat, c.description
                ORDER BY c.nom_cat';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM categories WHERE id_cat = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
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
        $st = Database::pdo()->prepare('DELETE FROM categories WHERE id_cat = ?');
        $st->execute([$id]);
    }
}
