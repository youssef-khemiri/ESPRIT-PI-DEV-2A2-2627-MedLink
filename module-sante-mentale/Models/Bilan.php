<?php
declare(strict_types=1);

class Bilan
{
    /** @var array<string, bool>|null */
    private ?array $columns = null;

    public function __construct(private PDO $db) {}

    /**
     * Vérifie les colonnes réellement présentes dans la table BILAN.
     */
    public function hasColumn(string $column): bool
    {
        if ($this->columns === null) {
            $this->columns = [];
            $rows = $this->db->query('SHOW COLUMNS FROM BILAN')->fetchAll();
            foreach ($rows as $row) {
                $this->columns[strtolower((string)$row['Field'])] = true;
            }
        }
        return !empty($this->columns[strtolower($column)]);
    }

    public function hasExtendedColumns(): bool
    {
        return $this->hasColumn('origine') && $this->hasColumn('fichier_pdf');
    }

    public function all(bool $publishedOnly = false): array
    {
        $where = $publishedOnly ? "WHERE b.statut = 'publie'" : '';
        $sql = "SELECT b.*, t.nomtest, t.iduser, t.`date` AS test_date
                FROM BILAN b
                INNER JOIN TESTMENTAL t ON t.idtest = b.idtest
                {$where}
                ORDER BY b.`date` DESC, b.idbilan DESC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Retourne uniquement les bilans publiés appartenant au patient courant.
     *
     * @param int[] $ownedTestIds
     */
    public function allForPatient(?int $userId, array $ownedTestIds): array
    {
        if ($userId !== null) {
            $stmt = $this->db->prepare(
                "SELECT b.*, t.nomtest, t.iduser, t.`date` AS test_date
                 FROM BILAN b
                 INNER JOIN TESTMENTAL t ON t.idtest = b.idtest
                 WHERE b.statut = 'publie' AND t.iduser = ?
                 ORDER BY b.date_publication DESC, b.`date` DESC, b.idbilan DESC"
            );
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        }
        if ($ownedTestIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ownedTestIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT b.*, t.nomtest, t.iduser, t.`date` AS test_date
             FROM BILAN b
             INNER JOIN TESTMENTAL t ON t.idtest = b.idtest
             WHERE b.statut = 'publie' AND b.idtest IN ({$placeholders})
             ORDER BY b.date_publication DESC, b.`date` DESC, b.idbilan DESC"
        );
        $stmt->execute($ownedTestIds);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, t.nomtest, t.iduser, t.`date` AS test_date
             FROM BILAN b
             INNER JOIN TESTMENTAL t ON t.idtest = b.idtest
             WHERE b.idbilan = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findPublished(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, t.nomtest, t.iduser, t.`date` AS test_date
             FROM BILAN b
             INNER JOIN TESTMENTAL t ON t.idtest = b.idtest
             WHERE b.idbilan = ? AND b.statut = 'publie'"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Retourne un bilan publié uniquement s'il appartient au patient courant.
     *
     * @param int[] $ownedTestIds
     */
    public function findPublishedForPatient(int $id, ?int $userId, array $ownedTestIds): ?array
    {
        $row = $this->findPublished($id);
        if (!$row) {
            return null;
        }
        if ($userId !== null) {
            return (int)($row['iduser'] ?? 0) === $userId ? $row : null;
        }
        return in_array((int)$row['idtest'], $ownedTestIds, true) ? $row : null;
    }

    public function findPublishedByTest(int $testId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM BILAN WHERE idtest = ? AND statut = 'publie'");
        $stmt->execute([$testId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByTest(int $testId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM BILAN WHERE idtest = ?');
        $stmt->execute([$testId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $statut = $data['statut'] ?? 'brouillon';
        $origine = $data['origine'] ?? 'ADMIN';
        $pdf = $data['fichier_pdf'] ?? null;

        if ($this->hasExtendedColumns()) {
            $stmt = $this->db->prepare(
                "INSERT INTO BILAN
                 (idtest, scoretotal, niveaustress, etatpsychologique, interpretation, recommandation, statut, date_publication, origine, fichier_pdf)
                 VALUES (?, ?, ?, ?, ?, ?, ?, IF(? = 'publie', CURRENT_TIMESTAMP, NULL), ?, ?)"
            );
            $stmt->execute([
                $data['idtest'],
                $data['scoretotal'],
                $data['niveaustress'],
                $data['etatpsychologique'],
                $data['interpretation'],
                $data['recommandation'],
                $statut,
                $statut,
                $origine,
                $pdf,
            ]);
        } else {
            $stmt = $this->db->prepare(
                "INSERT INTO BILAN
                 (idtest, scoretotal, niveaustress, etatpsychologique, interpretation, recommandation, statut, date_publication)
                 VALUES (?, ?, ?, ?, ?, ?, ?, IF(? = 'publie', CURRENT_TIMESTAMP, NULL))"
            );
            $stmt->execute([
                $data['idtest'],
                $data['scoretotal'],
                $data['niveaustress'],
                $data['etatpsychologique'],
                $data['interpretation'],
                $data['recommandation'],
                $statut,
                $statut,
            ]);
        }
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $statut = $data['statut'] ?? 'brouillon';
        if ($this->hasExtendedColumns()) {
            $stmt = $this->db->prepare(
                "UPDATE BILAN SET
                    idtest = ?,
                    scoretotal = ?,
                    niveaustress = ?,
                    etatpsychologique = ?,
                    interpretation = ?,
                    recommandation = ?,
                    statut = ?,
                    date_publication = CASE WHEN ? = 'publie' THEN CURRENT_TIMESTAMP ELSE NULL END,
                    fichier_pdf = CASE WHEN ? = 'publie' THEN fichier_pdf ELSE NULL END
                 WHERE idbilan = ?"
            );
            return $stmt->execute([
                $data['idtest'],
                $data['scoretotal'],
                $data['niveaustress'],
                $data['etatpsychologique'],
                $data['interpretation'],
                $data['recommandation'],
                $statut,
                $statut,
                $statut,
                $id,
            ]);
        }

        $stmt = $this->db->prepare(
            "UPDATE BILAN SET
                idtest = ?,
                scoretotal = ?,
                niveaustress = ?,
                etatpsychologique = ?,
                interpretation = ?,
                recommandation = ?,
                statut = ?,
                date_publication = CASE WHEN ? = 'publie' THEN CURRENT_TIMESTAMP ELSE NULL END
             WHERE idbilan = ?"
        );
        return $stmt->execute([
            $data['idtest'],
            $data['scoretotal'],
            $data['niveaustress'],
            $data['etatpsychologique'],
            $data['interpretation'],
            $data['recommandation'],
            $statut,
            $statut,
            $id,
        ]);
    }

    public function publish(int $id, ?string $pdfPath = null): bool
    {
        if ($this->hasColumn('fichier_pdf')) {
            $stmt = $this->db->prepare(
                "UPDATE BILAN
                 SET statut = 'publie', date_publication = CURRENT_TIMESTAMP, fichier_pdf = ?
                 WHERE idbilan = ?"
            );
            return $stmt->execute([$pdfPath, $id]);
        }
        $stmt = $this->db->prepare(
            "UPDATE BILAN SET statut = 'publie', date_publication = CURRENT_TIMESTAMP WHERE idbilan = ?"
        );
        return $stmt->execute([$id]);
    }

    public function setPdfPath(int $id, string $pdfPath): bool
    {
        if (!$this->hasColumn('fichier_pdf')) {
            return false;
        }
        $stmt = $this->db->prepare('UPDATE BILAN SET fichier_pdf = ? WHERE idbilan = ?');
        return $stmt->execute([$pdfPath, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM BILAN WHERE idbilan = ?');
        return $stmt->execute([$id]);
    }
}
