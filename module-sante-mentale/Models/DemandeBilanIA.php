<?php
declare(strict_types=1);

class DemandeBilanIA
{
    public function __construct(private PDO $db) {}

    public function create(int $testId, string $demandeur): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO DEMANDE_BILAN_IA (idtest, demandeur, statut) VALUES (?, ?, 'en_attente')"
        );
        $stmt->execute([$testId, $demandeur]);
        return (int)$this->db->lastInsertId();
    }

    public function markSuccess(int $idDemande): void
    {
        $stmt = $this->db->prepare(
            "UPDATE DEMANDE_BILAN_IA
             SET statut = 'reussie', message_erreur = NULL, date_fin = CURRENT_TIMESTAMP
             WHERE iddemande = ?"
        );
        $stmt->execute([$idDemande]);
    }

    public function markFailed(int $idDemande, string $errorMessage): void
    {
        $stmt = $this->db->prepare(
            "UPDATE DEMANDE_BILAN_IA
             SET statut = 'echec', message_erreur = ?, date_fin = CURRENT_TIMESTAMP
             WHERE iddemande = ?"
        );
        $stmt->execute([mb_substr($errorMessage, 0, 2000), $idDemande]);
    }

    public function latestForTest(int $testId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM DEMANDE_BILAN_IA WHERE idtest = ? ORDER BY date_demande DESC, iddemande DESC LIMIT 1'
        );
        $stmt->execute([$testId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
