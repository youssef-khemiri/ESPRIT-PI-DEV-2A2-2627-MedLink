<?php
/**
 * Historique des distributions partielles ou complètes d'un don (avec transactions SQL).
 */
class Distribution
{
    public static function byDon(int $idDon): array
    {
        $st = Database::pdo()->prepare(
            'SELECT * FROM distributions WHERE id_dons = ? ORDER BY date_distribution DESC, id_distribution DESC'
        );
        $st->execute([$idDon]);
        return $st->fetchAll();
    }

    /**
     * Enregistre une distribution partielle ou totale directe (sans réservation préalable)
     * dans une transaction SQL avec verrouillage FOR UPDATE.
     */
    public static function recordDirect(
        int $idDon,
        int $quantite,
        string $beneficiaireNom,
        string $remarque,
        array $actor
    ): int {
        if ($quantite < 1) {
            throw new RuntimeException('La quantité distribuée doit être au moins de 1.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stDon = $pdo->prepare('SELECT * FROM dons WHERE id_dons = ? FOR UPDATE');
            $stDon->execute([$idDon]);
            $don = $stDon->fetch();
            if (!$don) {
                throw new RuntimeException('Don introuvable.');
            }

            $calc = Don::recalculateQuantitiesAndStatus($pdo, $idDon);
            $available = (int)($calc['quantite_disponible'] ?? 0);
            $oldStatut = (string)($calc['nouveau_statut'] ?? $don['statut']);

            if ($quantite > $available) {
                throw new RuntimeException("Impossible de distribuer {$quantite} unité(s) : seulement {$available} disponible(s).");
            }

            $stIns = $pdo->prepare(
                'INSERT INTO distributions (id_dons, id_reservation, id_user_beneficiaire, beneficiaire_nom, quantite_distribuee, remarque, effectue_par)
                 VALUES (?, NULL, NULL, ?, ?, ?, ?)'
            );
            $stIns->execute([
                $idDon,
                $beneficiaireNom,
                $quantite,
                $remarque !== '' ? $remarque : null,
                $actor['name'] ?? 'Donateur',
            ]);
            $distId = (int)$pdo->lastInsertId();

            $after = Don::recalculateQuantitiesAndStatus($pdo, $idDon);
            $newStatut = (string)($after['nouveau_statut'] ?? $oldStatut);

            DonHistorique::log(
                $idDon,
                $newStatut === 'distribue' ? 'don_distribue' : 'distribution_partielle',
                $oldStatut,
                $newStatut,
                $actor,
                "Distribution de {$quantite} unité(s) à {$beneficiaireNom}. Reste disponible : " . (int)($after['quantite_disponible'] ?? 0) . '.',
                $pdo
            );

            $pdo->commit();
            return $distId;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }
}
