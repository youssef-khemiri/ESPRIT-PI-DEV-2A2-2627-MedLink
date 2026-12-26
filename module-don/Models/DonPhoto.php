<?php
/**
 * Accès aux données de la table don_photos (galerie multiple + hash anti-doublon).
 */
class DonPhoto
{
    public static function byDon(int $idDon): array
    {
        $st = Database::pdo()->prepare(
            'SELECT * FROM don_photos WHERE id_dons = ? ORDER BY ordre ASC, id_photo ASC'
        );
        $st->execute([$idDon]);
        return $st->fetchAll();
    }

    /**
     * Retourne les photos groupées par id_dons en une seule requête.
     */
    public static function byDons(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $st = Database::pdo()->prepare(
            "SELECT * FROM don_photos WHERE id_dons IN ($placeholders) ORDER BY ordre ASC, id_photo ASC"
        );
        $st->execute($ids);

        $grouped = [];
        foreach ($st->fetchAll() as $row) {
            $grouped[(int)$row['id_dons']][] = $row;
        }
        return $grouped;
    }

    public static function find(int $idPhoto): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM don_photos WHERE id_photo = ?');
        $st->execute([$idPhoto]);
        return $st->fetch() ?: null;
    }

    public static function add(int $idDon, string $fichier, int $ordre = 0, ?string $fileHash = null): void
    {
        if ($fileHash === null && is_file(UPLOAD_DIR . $fichier)) {
            $fileHash = @hash_file('sha256', UPLOAD_DIR . $fichier) ?: null;
        }
        $st = Database::pdo()->prepare(
            'INSERT INTO don_photos (id_dons, fichier, file_hash, ordre) VALUES (?, ?, ?, ?)'
        );
        $st->execute([$idDon, $fichier, $fileHash, $ordre]);
    }

    public static function delete(int $idPhoto): void
    {
        $st = Database::pdo()->prepare('DELETE FROM don_photos WHERE id_photo = ?');
        $st->execute([$idPhoto]);
    }

    /**
     * Met à jour la colonne historique dons.photo avec la première photo de la galerie.
     */
    public static function syncCover(int $idDon): ?string
    {
        $photos = self::byDon($idDon);
        $cover  = $photos[0]['fichier'] ?? null;

        $st = Database::pdo()->prepare('UPDATE dons SET photo = ? WHERE id_dons = ?');
        $st->execute([$cover, $idDon]);

        return $cover;
    }
}
