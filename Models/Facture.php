<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Facture model.
 *
 * An invoice row is created inside the checkout transaction. The PDF itself is
 * rendered on demand from the stored rows (no binary file is kept on disk), so
 * a "regeneration" only re-syncs the totals and rebuilds the document.
 */

require_once __DIR__ . '/../config.php';

final class Facture
{
    /**
     * Find an invoice with its order, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function find(int $idFacture): ?array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT f.id_facture, f.id_commande, f.numero, f.date_emission,
                    f.total_ht, f.tva, f.total_ttc,
                    c.numero AS numero_commande, c.date_cmd, c.id_user, c.status,
                    c.client_nom, c.client_email,
                    c.frais_livraison, c.remise, c.code_promo,
                    c.total_ht AS commande_total_ht,
                    c.tva AS commande_tva,
                    c.montant_totale AS commande_total_ttc
             FROM facture f
             JOIN commande c ON c.id_cmd = f.id_commande
             WHERE f.id_facture = :id_facture'
        );
        $stmt->execute([':id_facture' => $idFacture]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Find the invoice of one order, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function findByCommande(int $idCommande): ?array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_facture, id_commande, numero, date_emission, total_ht, tva, total_ttc
             FROM facture
             WHERE id_commande = :id_commande'
        );
        $stmt->execute([':id_commande' => $idCommande]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Invoices of several orders, keyed by order id (order history).
     *
     * @param array<int, int> $orderIds
     * @return array<int, array<string, mixed>>
     */
    public static function mapByCommandeIds(array $orderIds): array
    {
        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), static fn (int $id): bool => $id > 0)));

        if ($orderIds === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($orderIds as $index => $id) {
            $key = ':id' . $index;
            $placeholders[] = $key;
            $params[$key] = $id;
        }

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_facture, id_commande, numero, date_emission, total_ht, tva, total_ttc
             FROM facture
             WHERE id_commande IN (' . implode(', ', $placeholders) . ')'
        );
        $stmt->execute($params);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['id_commande']] = $row;
        }

        return $map;
    }

    /**
     * Every invoice with its order, newest first (back office).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT f.id_facture, f.id_commande, f.numero, f.date_emission,
                    f.total_ht, f.tva, f.total_ttc,
                    c.numero AS numero_commande, c.date_cmd, c.id_user, c.status,
                    c.client_nom, c.client_email,
                    c.frais_livraison, c.remise, c.code_promo
             FROM facture f
             JOIN commande c ON c.id_cmd = f.id_commande
             ORDER BY f.date_emission DESC, f.id_facture DESC'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Create the invoice of an order. Safe to call twice: an existing invoice
     * for the order is returned instead of duplicated.
     *
     * Must be called inside the checkout transaction.
     */
    public static function createForCommande(int $idCommande, float $totalHt, float $tva, float $totalTtc): int
    {
        $existing = self::findByCommande($idCommande);
        if ($existing !== null) {
            return (int) $existing['id_facture'];
        }

        $pdo = MarketplaceConfig::getConnexion();
        $numero = self::nextNumero($pdo);

        $stmt = $pdo->prepare(
            'INSERT INTO facture (id_commande, numero, date_emission, total_ht, tva, total_ttc)
             VALUES (:id_commande, :numero, :date_emission, :total_ht, :tva, :total_ttc)'
        );
        $stmt->execute([
            ':id_commande' => $idCommande,
            ':numero' => $numero,
            ':date_emission' => date('Y-m-d'),
            ':total_ht' => $totalHt,
            ':tva' => $tva,
            ':total_ttc' => $totalTtc,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Re-sync the invoice totals from its order (back-office action).
     */
    public static function regenerate(int $idFacture): bool
    {
        $facture = self::find($idFacture);
        if ($facture === null) {
            return false;
        }

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'UPDATE facture
             SET total_ht = :total_ht, tva = :tva, total_ttc = :total_ttc
             WHERE id_facture = :id_facture'
        );

        return $stmt->execute([
            ':id_facture' => $idFacture,
            ':total_ht' => (float) $facture['commande_total_ht'],
            ':tva' => (float) $facture['commande_tva'],
            ':total_ttc' => (float) $facture['commande_total_ttc'],
        ]);
    }

    /**
     * Number of invoices emitted in a date period (dashboard).
     */
    public static function countInPeriod(?string $from = null, ?string $to = null): int
    {
        $conditions = [];
        $params = [];

        if ($from !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $conditions[] = 'date_emission >= :from_date';
            $params[':from_date'] = $from;
        }
        if ($to !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $conditions[] = 'date_emission <= :to_date';
            $params[':to_date'] = $to;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $stmt = MarketplaceConfig::getConnexion()->prepare('SELECT COUNT(*) FROM facture' . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Next invoice number for the current year: FAC-2026-0001.
     */
    private static function nextNumero(PDO $pdo): string
    {
        $year = date('Y');
        $prefix = 'FAC-' . $year . '-';

        $stmt = $pdo->prepare(
            'SELECT numero FROM facture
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
