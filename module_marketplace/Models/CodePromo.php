<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * CodePromo model.
 *
 * Promo codes are stored in `code_promo` (code, pourcentage, actif). The
 * Marketplace only ever reads an active code; codes are seeded in the module
 * .sql file.
 */

require_once __DIR__ . '/../config.php';

final class CodePromo
{
    /**
     * Return an active promo code, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function findActive(string $code): ?array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return null;
        }

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT code, pourcentage, actif
             FROM code_promo
             WHERE UPPER(code) = :code AND actif = 1'
        );
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Every promo code, active first.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT code, pourcentage, actif FROM code_promo ORDER BY actif DESC, code ASC'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
