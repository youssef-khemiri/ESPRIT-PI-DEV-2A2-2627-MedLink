<?php
declare(strict_types=1);

/**
 * Demandes de rendez-vous avec un psychologue / psychiatre parties du module Santé mentale.
 * Même principe qu'entre l'assistance et le module Rendez-vous.
 */
final class PsyRendezVous
{
    /** Délai de confirmation : 2 h si le rendez-vous est le jour même ou le lendemain, sinon 2 jours. */
    private const DEADLINE_SQL = 'c.created_at + INTERVAL IF(DATEDIFF(c.date_rdv, DATE(c.created_at)) <= 1, 2, 48) HOUR';

    public function __construct(private PDO $db)
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS SANTE_MENTALE_RDV (
                consultation_id INT UNSIGNED NOT NULL PRIMARY KEY,
                idbilan INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    public function link(int $consultationId, int $bilanId): void
    {
        $this->db->prepare('INSERT IGNORE INTO SANTE_MENTALE_RDV (consultation_id, idbilan) VALUES (?, ?)')
            ->execute([$consultationId, $bilanId ?: null]);
    }

    /** Demandes du compte, les plus récentes d'abord. Un rendez-vous non confirmé à temps est annulé. */
    public function requests(int $userId): array
    {
        $this->db->prepare(
            "UPDATE consultations c JOIN SANTE_MENTALE_RDV s ON s.consultation_id = c.id
             SET c.statut = 'annulee'
             WHERE c.user_id = ? AND c.statut = 'en_attente' AND NOW() > " . self::DEADLINE_SQL
        )->execute([$userId]);

        $q = $this->db->prepare(
            'SELECT c.id, c.medecin_id, c.role_medical_id, c.date_rdv, c.heure_rdv, c.type_consultation, c.motif, c.statut, c.created_at,
                    s.idbilan, ' . self::DEADLINE_SQL . ' AS limite,
                    COALESCE(r.prenom, m.prenom) AS prenom, COALESCE(r.nom, m.nom) AS nom,
                    COALESCE(r.role_type, m.specialite) AS specialite, COALESCE(r.localisation, m.localisation) AS localisation,
                    COALESCE(r.tarif, m.tarif) AS tarif, COALESCE(r.photo, m.photo) AS photo
             FROM SANTE_MENTALE_RDV s
             JOIN consultations c ON c.id = s.consultation_id
             LEFT JOIN roles_medicaux r ON r.id = c.role_medical_id
             LEFT JOIN medecins m ON m.id = c.medecin_id
             WHERE c.user_id = ? ORDER BY c.id DESC'
        );
        $q->execute([$userId]);

        return array_map(static function (array $d): array {
            $d['etat'] = match ($d['statut']) {
                'confirmee', 'terminee' => 'Confirmé',
                'annulee' => 'Non confirmé',
                default => 'En attente',
            };
            $d['cle'] = $d['role_medical_id'] ? 'role:' . $d['role_medical_id'] : 'medecin:' . $d['medecin_id'];
            return $d;
        }, $q->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Professionnels dont la dernière demande n'a pas été confirmée : on ne les propose plus. */
    public static function refused(array $requests): array
    {
        $latest = [];
        foreach ($requests as $d) {
            $latest[$d['cle']] ??= $d['etat'];
        }
        return array_keys(array_filter($latest, static fn($etat) => $etat === 'Non confirmé'));
    }

    /** Vrai tant que la demande la plus récente est restée sans confirmation : le patient doit choisir à nouveau. */
    public static function aRelancer(array $requests): bool
    {
        return ($requests[0]['etat'] ?? '') === 'Non confirmé';
    }
}
