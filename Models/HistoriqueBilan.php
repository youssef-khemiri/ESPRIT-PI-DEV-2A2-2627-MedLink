<?php
declare(strict_types=1);

class HistoriqueBilan
{
    public function __construct(private PDO $db) {}

    public function log(int $bilanId, string $action, ?string $details = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO HISTORIQUE_BILAN (idbilan, action, details) VALUES (?, ?, ?)'
        );
        $stmt->execute([$bilanId, mb_substr($action, 0, 80), $details]);
    }

    public function forBilan(int $bilanId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM HISTORIQUE_BILAN WHERE idbilan = ? ORDER BY date_action DESC, idhistorique DESC'
        );
        $stmt->execute([$bilanId]);
        return $stmt->fetchAll();
    }

    public function latestAiProposal(int $bilanId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM HISTORIQUE_BILAN
             WHERE idbilan = ? AND action = 'PROPOSITION_IA'
             ORDER BY date_action DESC, idhistorique DESC
             LIMIT 1"
        );
        $stmt->execute([$bilanId]);
        $row = $stmt->fetch();
        if (!$row || empty($row['details'])) {
            return null;
        }
        $decoded = json_decode((string)$row['details'], true);
        if (!is_array($decoded)) {
            return null;
        }
        $decoded['idhistorique'] = (int)$row['idhistorique'];
        $decoded['date_action'] = (string)$row['date_action'];
        return $decoded;
    }
}
