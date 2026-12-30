<?php
namespace Models;

use PDO;

class Advice {
    public function __construct(private PDO $db) {}

    // Conseils liés à un état de santé par le texte type_maladie.
    // image_path : URL de photo ou chemin relatif au module, NULL si aucune photo.
    public function all(): array {
        $sql = "SELECT c.id_conseil, c.nom_conseil, c.conseil, c.precaution,
                       c.type_maladie, c.image_path
                FROM conseil c
                ORDER BY c.type_maladie, c.id_conseil";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function joined(): array { return $this->all(); }

    // Nombre de conseils par état (clé : nom de l'état en minuscules).
    public function countByCondition(): array {
        $counts = [];
        foreach ($this->all() as $row) {
            $key = mb_strtolower(trim($row['type_maladie']));
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }
        return $counts;
    }

    // URL affichable d'une photo (null si aucune).
    public static function imageUrl(?string $path): ?string {
        $path = trim((string)$path);
        if ($path === '') return null;
        return preg_match('~^(https?://|/)~i', $path) ? $path : BASE_URL . '/' . ltrim($path, '/');
    }

    public function create(array $d): bool {
        $sql = 'INSERT INTO conseil (nom_conseil, conseil, precaution, type_maladie, image_path) VALUES (?, ?, ?, ?, ?)';
        $s = $this->db->prepare($sql);
        return $s->execute([$d['nom_conseil'], $d['conseil'], $d['precaution'], $d['type_maladie'], $d['image_path'] ?? null]);
    }

    public function find(int $id): ?array {
        $s = $this->db->prepare('SELECT id_conseil, nom_conseil, conseil, precaution, type_maladie, image_path FROM conseil WHERE id_conseil = ?');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function update(int $id, array $d): bool {
        $sql = 'UPDATE conseil SET nom_conseil=?, conseil=?, precaution=?, type_maladie=?, image_path=? WHERE id_conseil=?';
        $s = $this->db->prepare($sql);
        return $s->execute([$d['nom_conseil'], $d['conseil'], $d['precaution'], $d['type_maladie'], $d['image_path'] ?? null, $id]);
    }

    public function delete(int $id): bool {
        $s = $this->db->prepare('DELETE FROM conseil WHERE id_conseil = ?');
        return $s->execute([$id]);
    }
}
