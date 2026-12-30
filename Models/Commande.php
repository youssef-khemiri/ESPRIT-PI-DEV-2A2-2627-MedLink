<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Commande model.
 *
 * Owns the `commande` table and the checkout transaction. An order is always
 * created from the cart: the model locks the products, snapshots the price,
 * inserts the order and its lines, decrements the stock and creates the
 * invoice — all in one transaction.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/Produit.php';
require_once __DIR__ . '/LigneCommande.php';
require_once __DIR__ . '/Facture.php';
require_once __DIR__ . '/CodePromo.php';
require_once __DIR__ . '/Panier.php';

final class Commande
{
    /** Statuses allowed by the back-office selector. */
    public const STATUTS = [
        'En attente',
        'Confirmée',
        'Expédiée',
        'Livrée',
        'Annulée',
    ];

    /** Allowed forward transitions and cancellation rules. */
    public const TRANSITIONS = [
        'En attente' => ['Confirmée', 'Expédiée', 'Livrée', 'Annulée'],
        'Confirmée'  => ['Expédiée', 'Livrée', 'Annulée'],
        'Expédiée'   => ['Livrée', 'Annulée'],
        'Livrée'     => [],
        'Annulée'    => [],
    ];

    /**
     * Allowed next statuses from a given status.
     *
     * @return array<int, string>
     */
    public static function allowedNextStatuses(string $currentStatus): array
    {
        return self::TRANSITIONS[$currentStatus] ?? [];
    }

    /**
     * Every order, newest first, optionally filtered by status.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(?string $status = null): array
    {
        $sql = 'SELECT id_cmd, numero, date_cmd, id_user, client_nom, client_email,
                       montant_totale, total_ht, tva, frais_livraison, remise, code_promo, status,
                       mode_livraison, adresse_livraison, latitude, longitude, mode_paiement, type_paiement, paiement_reference
                FROM commande';
        $params = [];

        if ($status !== null && $status !== '' && in_array($status, self::STATUTS, true)) {
            $sql .= ' WHERE status = :status';
            $params[':status'] = $status;
        }

        $sql .= ' ORDER BY date_cmd DESC, id_cmd DESC';

        $stmt = MarketplaceConfig::getConnexion()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Orders of one customer, with optional status and date filters.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public static function forUser(int $idUser, array $filters = []): array
    {
        $sql = 'SELECT id_cmd, numero, date_cmd, id_user, client_nom, client_email,
                       montant_totale, total_ht, tva, frais_livraison, remise, code_promo, status,
                       mode_livraison, adresse_livraison, latitude, longitude, mode_paiement, type_paiement, paiement_reference
                FROM commande
                WHERE id_user = :id_user';
        $params = [':id_user' => $idUser];

        $status = (string) ($filters['status'] ?? '');
        if ($status !== '' && in_array($status, self::STATUTS, true)) {
            $sql .= ' AND status = :status';
            $params[':status'] = $status;
        }

        $dateFrom = (string) ($filters['date_from'] ?? '');
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $sql .= ' AND date_cmd >= :date_from';
            $params[':date_from'] = $dateFrom;
        }

        $dateTo = (string) ($filters['date_to'] ?? '');
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $sql .= ' AND date_cmd <= :date_to';
            $params[':date_to'] = $dateTo;
        }

        $sql .= ' ORDER BY date_cmd DESC, id_cmd DESC';

        $stmt = MarketplaceConfig::getConnexion()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Return one order, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function find(int $idCmd): ?array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_cmd, numero, date_cmd, id_user, client_nom, client_email,
                    montant_totale, total_ht, tva, frais_livraison, remise, code_promo, status,
                       mode_livraison, adresse_livraison, latitude, longitude, mode_paiement, type_paiement, paiement_reference
             FROM commande
             WHERE id_cmd = :id_cmd'
        );
        $stmt->execute([':id_cmd' => $idCmd]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Return one order only when it belongs to the given customer.
     *
     * @return array<string, mixed>|null
     */
    public static function findForUser(int $idCmd, int $idUser): ?array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_cmd, numero, date_cmd, id_user, client_nom, client_email,
                    montant_totale, total_ht, tva, frais_livraison, remise, code_promo, status,
                       mode_livraison, adresse_livraison, latitude, longitude, mode_paiement, type_paiement, paiement_reference
             FROM commande
             WHERE id_cmd = :id_cmd AND id_user = :id_user'
        );
        $stmt->execute([
            ':id_cmd' => $idCmd,
            ':id_user' => $idUser,
        ]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Tell whether an order exists.
     */
    public static function exists(int $idCmd): bool
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT 1 FROM commande WHERE id_cmd = :id_cmd'
        );
        $stmt->execute([':id_cmd' => $idCmd]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Change the status of an order, enforcing allowed transitions and restoring
     * product stock when cancelling an active order.
     */
    public static function updateStatus(int $idCmd, string $status): bool
    {
        if (!in_array($status, self::STATUTS, true)) {
            return false;
        }

        $pdo = MarketplaceConfig::getConnexion();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT status FROM commande WHERE id_cmd = :id_cmd FOR UPDATE');
            $stmt->execute([':id_cmd' => $idCmd]);
            $current = $stmt->fetchColumn();

            if (!is_string($current)) {
                $pdo->rollBack();
                return false;
            }

            if (!in_array($status, self::allowedNextStatuses($current), true)) {
                $pdo->rollBack();
                return false;
            }

            if ($status === 'Annulée') {
                self::restoreStockForCommande($pdo, $idCmd);
            }

            $update = $pdo->prepare(
                'UPDATE commande SET status = :status WHERE id_cmd = :id_cmd'
            );
            $update->execute([
                ':status' => $status,
                ':id_cmd' => $idCmd,
            ]);

            $pdo->commit();

            return true;
        } catch (Throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }

    /**
     * Delete an order (lines and invoice cascade), restoring stock first if the
     * order is neither delivered nor already cancelled.
     */
    public static function remove(int $idCmd): bool
    {
        $pdo = MarketplaceConfig::getConnexion();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT status FROM commande WHERE id_cmd = :id_cmd FOR UPDATE');
            $stmt->execute([':id_cmd' => $idCmd]);
            $current = $stmt->fetchColumn();

            if (!is_string($current)) {
                $pdo->rollBack();
                return false;
            }

            if (!in_array($current, ['Annulée', 'Livrée'], true)) {
                self::restoreStockForCommande($pdo, $idCmd);
            }

            $del = $pdo->prepare('DELETE FROM commande WHERE id_cmd = :id_cmd');
            $del->execute([':id_cmd' => $idCmd]);

            $pdo->commit();

            return true;
        } catch (Throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }

    /**
     * Restore product stock for every line whose product still exists.
     */
    private static function restoreStockForCommande(PDO $pdo, int $idCmd): void
    {
        $linesStmt = $pdo->prepare(
            'SELECT id_produit, quantite
             FROM ligne_commande
             WHERE id_commande = :id_commande AND id_produit IS NOT NULL'
        );
        $linesStmt->execute([':id_commande' => $idCmd]);

        $restoreStmt = $pdo->prepare(
            'UPDATE produit SET stock = stock + :quantite WHERE id_prod = :id_prod'
        );

        foreach ($linesStmt->fetchAll() as $line) {
            $idProduit = (int) ($line['id_produit'] ?? 0);
            $quantite = (int) ($line['quantite'] ?? 0);
            if ($idProduit > 0 && $quantite > 0) {
                $restoreStmt->execute([
                    ':quantite' => $quantite,
                    ':id_prod'  => $idProduit,
                ]);
            }
        }
    }

    /**
     * Create an order from the cart inside a transaction.
     *
     * @param array<int, array{id_prod: int, quantite: int}> $lines
     * @throws RuntimeException when a product is missing or out of stock
     * @throws Throwable on any database error (transaction rolled back)
     */
    public static function createFromCart(
        int $idUser,
        string $clientNom,
        string $clientEmail,
        array $lines,
        ?string $promoCode = null,
        array $choix = []
    ): int
    {
        $pdo = MarketplaceConfig::getConnexion();
        $pdo->beginTransaction();

        try {
            $promo = $promoCode !== null && $promoCode !== ''
                ? CodePromo::findActive($promoCode)
                : null;

            $lockedLines = [];

            foreach ($lines as $line) {
                $idProduit = (int) ($line['id_prod'] ?? 0);
                $quantite = (int) ($line['quantite'] ?? 0);

                if ($idProduit <= 0 || $quantite <= 0) {
                    continue;
                }

                $stmt = $pdo->prepare(
                    'SELECT id_prod, nom_prod, prix, stock
                     FROM produit
                     WHERE id_prod = :id_prod
                     FOR UPDATE'
                );
                $stmt->execute([':id_prod' => $idProduit]);
                $product = $stmt->fetch();

                if ($product === false) {
                    throw new RuntimeException('Un produit du panier n\'existe plus.');
                }

                if ((int) $product['stock'] < $quantite) {
                    throw new RuntimeException(
                        'Stock insuffisant pour « ' . $product['nom_prod'] . ' ».'
                    );
                }

                $lockedLines[] = [
                    'id_prod' => $idProduit,
                    'nom_prod' => (string) $product['nom_prod'],
                    'prix' => (float) $product['prix'],
                    'quantite' => $quantite,
                ];
            }

            if ($lockedLines === []) {
                throw new RuntimeException('Le panier est vide.');
            }

            $totals = Panier::computeTotals($lockedLines, $promo, ($choix['mode_livraison'] ?? '') !== 'retrait');
            $numero = self::nextNumero($pdo);

            $insert = $pdo->prepare(
                'INSERT INTO commande
                    (numero, date_cmd, id_user, client_nom, client_email,
                     montant_totale, total_ht, tva, frais_livraison, remise,
                     code_promo, status)
                 VALUES
                    (:numero, :date_cmd, :id_user, :client_nom, :client_email,
                     :montant_totale, :total_ht, :tva, :frais_livraison, :remise,
                     :code_promo, :status)'
            );

            $insert->execute([
                ':numero' => $numero,
                ':date_cmd' => date('Y-m-d'),
                ':id_user' => $idUser,
                ':client_nom' => $clientNom,
                ':client_email' => $clientEmail,
                ':montant_totale' => $totals['total_ttc'],
                ':total_ht' => $totals['total_ht'],
                ':tva' => $totals['tva'],
                ':frais_livraison' => $totals['livraison'],
                ':remise' => $totals['remise'],
                ':code_promo' => $totals['code_promo'],
                ':status' => 'En attente',
            ]);

            $idCmd = (int) $pdo->lastInsertId();

            if ($choix !== []) {
                $pdo->prepare(
                    'UPDATE commande SET mode_livraison = :mode_livraison, adresse_livraison = :adresse_livraison,
                            latitude = :latitude, longitude = :longitude, mode_paiement = :mode_paiement,
                            type_paiement = :type_paiement, paiement_reference = :paiement_reference
                     WHERE id_cmd = :id_cmd'
                )->execute($choix + ['id_cmd' => $idCmd]);
            }

            // Native prepared statements cannot reuse one named marker, so the
            // quantity is bound twice under two distinct names.
            $decrement = $pdo->prepare(
                'UPDATE produit
                 SET stock = stock - :quantite_set
                 WHERE id_prod = :id_prod AND stock >= :quantite_check'
            );

            foreach ($lockedLines as $line) {
                LigneCommande::insert(
                    $idCmd,
                    (int) $line['id_prod'],
                    (string) $line['nom_prod'],
                    (int) $line['quantite'],
                    (float) $line['prix']
                );

                $decrement->execute([
                    ':quantite_set' => (int) $line['quantite'],
                    ':id_prod' => (int) $line['id_prod'],
                    ':quantite_check' => (int) $line['quantite'],
                ]);

                if ($decrement->rowCount() !== 1) {
                    throw new RuntimeException('Le stock a changé pendant la validation. Réessayez.');
                }
            }

            Facture::createForCommande(
                $idCmd,
                (float) $totals['total_ht'],
                (float) $totals['tva'],
                (float) $totals['total_ttc']
            );

            $pdo->commit();

            return $idCmd;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Number of orders for a single customer (sidebar badge).
     */
    public static function countForUser(int $idUser): int
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT COUNT(*) FROM commande WHERE id_user = :id_user'
        );
        $stmt->execute([':id_user' => $idUser]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Aggregated KPI metrics for a period (dashboard).
     * Revenue, valid order count, AOV and distinct customers exclude cancelled orders;
     * cancellation rate uses all orders.
     *
     * @return array{ca: float, commandes_valides: int, commandes_totales: int, annulees: int, panier_moyen: float, taux_annulation: float, clients_distincts: int}
     */
    public static function statsKpis(?string $from = null, ?string $to = null): array
    {
        [$where, $params] = self::buildDateRangeWhere($from, $to);

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT COALESCE(SUM(CASE WHEN status <> \'Annulée\' THEN montant_totale ELSE 0 END), 0) AS ca,
                    COALESCE(SUM(CASE WHEN status <> \'Annulée\' THEN 1 ELSE 0 END), 0) AS commandes_valides,
                    COUNT(*) AS commandes_totales,
                    COALESCE(SUM(CASE WHEN status = \'Annulée\' THEN 1 ELSE 0 END), 0) AS annulees,
                    COUNT(DISTINCT CASE WHEN status <> \'Annulée\' THEN id_user ELSE NULL END) AS clients_distincts
             FROM commande'
            . $where
        );
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        $ca = (float) ($row['ca'] ?? 0);
        $valides = (int) ($row['commandes_valides'] ?? 0);
        $totales = (int) ($row['commandes_totales'] ?? 0);
        $annulees = (int) ($row['annulees'] ?? 0);

        return [
            'ca' => $ca,
            'commandes_valides' => $valides,
            'commandes_totales' => $totales,
            'annulees' => $annulees,
            'panier_moyen' => $valides > 0 ? $ca / $valides : 0.0,
            'taux_annulation' => $totales > 0 ? ($annulees / $totales) * 100.0 : 0.0,
            'clients_distincts' => (int) ($row['clients_distincts'] ?? 0),
        ];
    }

    /**
     * Daily or monthly revenue and order count buckets, excluding cancelled orders (dashboard).
     *
     * @return array<int, array{bucket: string, ca: float, commandes: int}>
     */
    public static function revenueSeries(string $granularity, ?string $from = null, ?string $to = null): array
    {
        $bucketExpr = $granularity === 'month'
            ? "DATE_FORMAT(date_cmd, '%Y-%m')"
            : "DATE_FORMAT(date_cmd, '%Y-%m-%d')";

        [$conditions, $params] = self::buildDateRangeConditions($from, $to);
        array_unshift($conditions, "status <> 'Annulée'");

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT ' . $bucketExpr . ' AS bucket,
                    COALESCE(SUM(montant_totale), 0) AS ca,
                    COUNT(*) AS commandes
             FROM commande
             WHERE ' . implode(' AND ', $conditions) . '
             GROUP BY ' . $bucketExpr . '
             ORDER BY ' . $bucketExpr . ' ASC'
        );
        $stmt->execute($params);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [
                'bucket' => (string) ($row['bucket'] ?? ''),
                'ca' => (float) ($row['ca'] ?? 0),
                'commandes' => (int) ($row['commandes'] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Order counts for all five workflow statuses, including cancelled orders (dashboard).
     *
     * @return array<string, int>
     */
    public static function countByStatus(?string $from = null, ?string $to = null): array
    {
        [$where, $params] = self::buildDateRangeWhere($from, $to);

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT status, COUNT(*) AS nb
             FROM commande'
            . $where
            . ' GROUP BY status'
        );
        $stmt->execute($params);

        $counts = [];
        foreach (self::STATUTS as $status) {
            $counts[$status] = 0;
        }
        foreach ($stmt->fetchAll() as $row) {
            $status = (string) ($row['status'] ?? '');
            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) ($row['nb'] ?? 0);
            }
        }

        return $counts;
    }

    /**
     * Latest orders optionally scoped to a date period (dashboard).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function latest(int $limit = 5, ?string $from = null, ?string $to = null): array
    {
        $limit = max(1, min(50, $limit));
        [$where, $params] = self::buildDateRangeWhere($from, $to);

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_cmd, numero, date_cmd, id_user, client_nom, client_email, montant_totale, status
             FROM commande'
            . $where
            . ' ORDER BY date_cmd DESC, id_cmd DESC
             LIMIT :limit'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Build a safe inclusive WHERE clause on `date_cmd`.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private static function buildDateRangeWhere(?string $from, ?string $to): array
    {
        [$conditions, $params] = self::buildDateRangeConditions($from, $to);

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $params];
    }

    /**
     * Safe YYYY-MM-DD conditions on `date_cmd`.
     *
     * @return array{0: array<int, string>, 1: array<string, string>}
     */
    private static function buildDateRangeConditions(?string $from, ?string $to): array
    {
        $conditions = [];
        $params = [];

        if ($from !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $conditions[] = 'date_cmd >= :from_date';
            $params[':from_date'] = $from;
        }
        if ($to !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $conditions[] = 'date_cmd <= :to_date';
            $params[':to_date'] = $to;
        }

        return [$conditions, $params];
    }

    /**
     * Next order number for the current year: CMD-2026-0001.
     */
    private static function nextNumero(PDO $pdo): string
    {
        $year = date('Y');
        $prefix = 'CMD-' . $year . '-';

        $stmt = $pdo->prepare(
            'SELECT numero FROM commande
             WHERE numero LIKE :prefix
             ORDER BY numero DESC
             LIMIT 1
             FOR UPDATE'
        );
        $stmt->execute([':prefix' => $prefix . '%']);
        $last = $stmt->fetchColumn();

        $sequence = 1;
        if (is_string($last) && $last !== '') {
            $parts = explode('-', $last);
            $sequence = (int) end($parts) + 1;
        }

        return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
