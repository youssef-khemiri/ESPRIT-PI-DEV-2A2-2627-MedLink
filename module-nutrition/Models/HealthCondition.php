<?php
namespace Models;

use PDO;
use Throwable;

class HealthCondition {
    public function __construct(private PDO $db) {}

    /** « Normal » (aucun problème de santé) ne se combine avec aucun autre état. */
    public const NORMAL = 'Normal';

    public function normalId(): ?int {
        $s = $this->db->prepare('SELECT id_etat_sante FROM etat_sante WHERE type_maladie = ? LIMIT 1');
        $s->execute([self::NORMAL]);
        $id = $s->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    /** Sélection cohérente : si « Normal » y figure, il reste seul. */
    public function exclusive(array $ids): array {
        $normal = $this->normalId();
        return $normal !== null && in_array($normal, $ids, true) ? [$normal] : array_values($ids);
    }

    public function all(): array {
        return $this->db->query('SELECT id_etat_sante, type_maladie FROM etat_sante ORDER BY type_maladie')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function add(string $name): bool {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100 || $this->contains($name)) return false;
        $stmt = $this->db->prepare('INSERT INTO etat_sante (type_maladie) VALUES (?)');
        return $stmt->execute([$name]);
    }

    public function update(int $id, string $name): bool {
        $name = trim($name);
        if ($id < 1 || $name === '' || mb_strlen($name) > 100) return false;
        $current = $this->find($id);
        if (!$current || (mb_strtolower($current['type_maladie']) !== mb_strtolower($name) && $this->contains($name))) return false;
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE etat_sante SET type_maladie = ? WHERE id_etat_sante = ?');
            $stmt->execute([$name, $id]);
            // Existing schema associates advice through the text type_maladie column.
            $advice = $this->db->prepare('UPDATE conseil SET type_maladie = ? WHERE type_maladie = ?');
            $advice->execute([$name, $current['type_maladie']]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): bool {
        $condition = $this->find($id);
        if (!$condition || $this->hasAdvice($id)) return false;
        $stmt = $this->db->prepare('DELETE FROM etat_sante WHERE id_etat_sante = ?');
        return $stmt->execute([$id]);
    }

    public function find(int $id): ?array {
        $stmt = $this->db->prepare('SELECT id_etat_sante, type_maladie FROM etat_sante WHERE id_etat_sante = ?');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function contains(string $name): bool {
        $stmt = $this->db->prepare('SELECT 1 FROM etat_sante WHERE LOWER(type_maladie) = LOWER(?) LIMIT 1');
        $stmt->execute([trim($name)]);
        return (bool)$stmt->fetchColumn();
    }

    public function hasAdvice(int $id): bool {
        $condition = $this->find($id);
        if (!$condition) return false;
        $stmt = $this->db->prepare('SELECT 1 FROM conseil WHERE type_maladie = ? LIMIT 1');
        $stmt->execute([$condition['type_maladie']]);
        return (bool)$stmt->fetchColumn();
    }
}
