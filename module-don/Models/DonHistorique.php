<?php
/**
 * Journal d'audit immuable (traçabilité complète de chaque don).
 * Aucune méthode de modification ou de suppression n'est exposée.
 */
class DonHistorique
{
    public const ACTIONS = [
        'don_publie'            => 'Don publié',
        'soumis_verification'   => 'Don soumis à vérification',
        'don_accepte'           => 'Don accepté',
        'don_refuse'            => 'Don refusé',
        'don_reserve'           => 'Don réservé',
        'reservation_annulee'   => 'Réservation annulée',
        'reservation_expiree'   => 'Réservation expirée',
        'rendez_vous_demande'   => 'Rendez-vous demandé',
        'rendez_vous_confirme'  => 'Rendez-vous confirmé',
        'rendez_vous_termine'   => 'Rendez-vous terminé',
        'rendez_vous_annule'    => 'Rendez-vous annulé',
        'rendez_vous_non_honore'=> 'Rendez-vous non honoré',
        'don_recupere'          => 'Don récupéré',
        'distribution_partielle'=> 'Distribution partielle',
        'don_distribue'         => 'Don distribué',
        'don_cloture'           => 'Don clôturé',
        'don_modifie'           => 'Don modifié',
        'signalement_recu'      => 'Annonce signalée',
        'moderation_approuvee'  => 'Modération approuvée',
        'moderation_refusee'    => 'Modération refusée',
    ];

    public static function log(
        int $idDon,
        string $action,
        ?string $ancienStatut,
        ?string $nouveauStatut,
        array $actor = [],
        ?string $commentaire = null,
        ?PDO $pdo = null
    ): void {
        $conn = $pdo ?? Database::pdo();
        $st = $conn->prepare(
            'INSERT INTO don_historique
             (id_dons, action, ancien_statut, nouveau_statut, id_user_responsable, utilisateur_responsable, role_responsable, commentaire)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $idDon,
            $action,
            $ancienStatut,
            $nouveauStatut,
            $actor['id_user'] ?? null,
            mb_strimwidth((string)($actor['name'] ?? 'Système'), 0, 120, ''),
            mb_strimwidth((string)($actor['role'] ?? 'system'), 0, 40, ''),
            ($commentaire !== null && trim($commentaire) !== '') ? trim($commentaire) : null,
        ]);
    }

    public static function byDon(int $idDon): array
    {
        $st = Database::pdo()->prepare(
            'SELECT * FROM don_historique WHERE id_dons = ? ORDER BY date_evenement DESC, id_historique DESC'
        );
        $st->execute([$idDon]);
        return $st->fetchAll();
    }

    public static function recentAll(int $limit = 40): array
    {
        $limit = max(1, (int)$limit);
        return Database::pdo()->query(
            "SELECT h.*, d.titre AS don_titre
             FROM don_historique h
             INNER JOIN dons d ON d.id_dons = h.id_dons
             ORDER BY h.date_evenement DESC, h.id_historique DESC
             LIMIT $limit"
        )->fetchAll();
    }
}
