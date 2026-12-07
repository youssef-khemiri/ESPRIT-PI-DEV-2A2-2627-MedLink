<?php
declare(strict_types=1);

class TestMental
{
    public function __construct(private PDO $db) {}

    public function all(): array
    {
        return $this->db->query(
            'SELECT * FROM TESTMENTAL ORDER BY `date` DESC, idtest DESC'
        )->fetchAll();
    }

    /**
     * Retourne uniquement les tests appartenant au patient courant.
     *
     * @param int[] $ownedIds
     */
    public function allForPatient(?int $userId, array $ownedIds): array
    {
        if ($userId !== null) {
            $stmt = $this->db->prepare(
                'SELECT * FROM TESTMENTAL WHERE iduser = ? ORDER BY `date` DESC, idtest DESC'
            );
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        }
        if ($ownedIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ownedIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT * FROM TESTMENTAL WHERE idtest IN ({$placeholders}) ORDER BY `date` DESC, idtest DESC"
        );
        $stmt->execute($ownedIds);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM TESTMENTAL WHERE idtest = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data, ?int $userId = null): int
    {
        $sql = 'INSERT INTO TESTMENTAL
            (iduser, nomtest, etatmental, ideenoir, estimesoi, isolement, desepoir, souffrance)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $userId,
            $data['nomtest'],
            $data['etatmental'],
            $data['ideenoir'],
            $data['estimesoi'],
            $data['isolement'],
            $data['desepoir'],
            $data['souffrance'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function hasBilan(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM BILAN WHERE idtest = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool)$stmt->fetchColumn();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE TESTMENTAL SET nomtest = ?, etatmental = ?, ideenoir = ?,
                estimesoi = ?, isolement = ?, desepoir = ?, souffrance = ?
                WHERE idtest = ?';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['nomtest'],
            $data['etatmental'],
            $data['ideenoir'],
            $data['estimesoi'],
            $data['isolement'],
            $data['desepoir'],
            $data['souffrance'],
            $id,
        ]);
    }

    public function delete(int $id): bool
    {
        if ($this->hasBilan($id)) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM TESTMENTAL WHERE idtest = ?');
        return $stmt->execute([$id]);
    }

    public function score(array $test): int
    {
        return (int)$test['etatmental'] + (int)$test['ideenoir']
            + (int)$test['estimesoi'] + (int)$test['isolement']
            + (int)$test['desepoir'] + (int)$test['souffrance'];
    }
}
