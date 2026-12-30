<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Panier model.
 *
 * The cart lives in the session as $_SESSION['panier'] = [id_produit => qty].
 * The model owns the stock checks and the price calculator so controllers and
 * views never compute money themselves.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/Produit.php';
require_once __DIR__ . '/CodePromo.php';

final class Panier
{
    private const SESSION_KEY = 'panier';
    private const PROMO_KEY = 'panier_promo';
    private const FLASH_KEY = 'panier_flash';

    /**
     * Raw session cart, cleaned to positive integer quantities.
     *
     * @return array<int, int>
     */
    public static function raw(): array
    {
        $raw = $_SESSION[self::SESSION_KEY] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $cart = [];
        foreach ($raw as $id => $qty) {
            $id = (int) $id;
            $qty = (int) $qty;
            if ($id > 0 && $qty > 0) {
                $cart[$id] = $qty;
            }
        }

        return $cart;
    }

    /**
     * Total number of items (sidebar badge).
     */
    public static function count(): int
    {
        return array_sum(self::raw());
    }

    /**
     * Cart lines enriched with the current product data.
     *
     * Missing products are silently dropped from the session.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function items(): array
    {
        $cart = self::raw();
        if ($cart === []) {
            return [];
        }

        $products = Produit::findMany(array_keys($cart));
        $lines = [];
        $changed = false;

        foreach ($cart as $id => $qty) {
            if (!isset($products[$id])) {
                unset($_SESSION[self::SESSION_KEY][$id]);
                $changed = true;
                continue;
            }

            $product = $products[$id];
            $price = (float) $product['prix'];
            $stock = (int) $product['stock'];

            $lines[] = [
                'id_prod' => $id,
                'nom_prod' => (string) $product['nom_prod'],
                'prix' => $price,
                'stock' => $stock,
                'quantite' => $qty,
                'image' => $product['image'] !== null ? (string) $product['image'] : null,
                'sous_total' => round($price * $qty, 3),
                'disponible' => $stock >= $qty,
            ];
        }

        if ($changed) {
            $_SESSION[self::SESSION_KEY] = self::raw();
        }

        return $lines;
    }

    /**
     * Add a product to the cart, checking the stock.
     *
     * @return array{ok: bool, message: string}
     */
    public static function add(int $idProduit, int $quantite = 1): array
    {
        if ($quantite < 1) {
            return ['ok' => false, 'message' => 'Quantité invalide.'];
        }

        if ($quantite > 99) {
            return ['ok' => false, 'message' => 'La quantité maximale par article est de 99.'];
        }

        $product = Produit::find($idProduit);

        if ($product === null) {
            return ['ok' => false, 'message' => 'Produit introuvable.'];
        }

        $stock = (int) $product['stock'];
        if ($stock <= 0) {
            return ['ok' => false, 'message' => 'Ce produit est épuisé.'];
        }

        $cart = self::raw();
        $current = $cart[$idProduit] ?? 0;
        $wanted = $current + $quantite;

        if ($wanted > 99) {
            $maxAdd = max(0, 99 - $current);
            return [
                'ok' => false,
                'message' => $maxAdd > 0
                    ? 'Quantité maximale de 99 atteinte : vous pouvez encore ajouter ' . $maxAdd . ' unité(s).'
                    : 'Vous avez déjà atteint la quantité maximale (99) pour ce produit.',
            ];
        }

        if ($wanted > $stock) {
            $available = max(0, $stock - $current);
            return [
                'ok' => false,
                'message' => $available > 0
                    ? 'Stock insuffisant : il reste ' . $available . ' unité(s) disponible(s).'
                    : 'Vous avez déjà tout le stock disponible dans votre panier.',
            ];
        }

        $cart[$idProduit] = $wanted;
        $_SESSION[self::SESSION_KEY] = $cart;

        return ['ok' => true, 'message' => 'Produit ajouté au panier.'];
    }

    /**
     * Change the quantity of one line. Quantity 0 removes the line; > 99 or > stock is rejected.
     *
     * @return array{ok: bool, message: string}
     */
    public static function setQuantity(int $idProduit, int $quantite): array
    {
        $cart = self::raw();
        if (!isset($cart[$idProduit])) {
            return ['ok' => false, 'message' => 'Ce produit n\'est pas dans le panier.'];
        }

        if ($quantite < 0) {
            return ['ok' => false, 'message' => 'Quantité invalide.'];
        }

        if ($quantite === 0) {
            unset($cart[$idProduit]);
            $_SESSION[self::SESSION_KEY] = $cart;
            return ['ok' => true, 'message' => 'Produit retiré du panier.'];
        }

        if ($quantite > 99) {
            return ['ok' => false, 'message' => 'La quantité maximale par article est de 99.'];
        }

        $product = Produit::find($idProduit);
        if ($product === null) {
            unset($cart[$idProduit]);
            $_SESSION[self::SESSION_KEY] = $cart;
            return ['ok' => false, 'message' => 'Produit introuvable, ligne supprimée.'];
        }

        $stock = (int) $product['stock'];

        if ($stock <= 0) {
            unset($cart[$idProduit]);
            $_SESSION[self::SESSION_KEY] = $cart;
            return ['ok' => false, 'message' => 'Ce produit est épuisé : la ligne a été retirée.'];
        }

        if ($quantite > $stock) {
            return [
                'ok' => false,
                'message' => 'Stock insuffisant : il reste ' . $stock . ' unité(s) disponible(s).',
            ];
        }

        $cart[$idProduit] = $quantite;
        $_SESSION[self::SESSION_KEY] = $cart;

        return ['ok' => true, 'message' => 'Quantité mise à jour.'];
    }

    /**
     * Remove one line.
     */
    public static function remove(int $idProduit): void
    {
        $cart = self::raw();
        unset($cart[$idProduit]);
        $_SESSION[self::SESSION_KEY] = $cart;
    }

    /**
     * Empty the cart and forget the promo code.
     */
    public static function clear(): void
    {
        unset($_SESSION[self::SESSION_KEY], $_SESSION[self::PROMO_KEY]);
    }

    /**
     * Active promo code of the session, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function promo(): ?array
    {
        $code = (string) ($_SESSION[self::PROMO_KEY] ?? '');
        if ($code === '') {
            return null;
        }

        $promo = CodePromo::findActive($code);
        if ($promo === null) {
            unset($_SESSION[self::PROMO_KEY]);
            return null;
        }

        return $promo;
    }

    /**
     * Apply a promo code.
     *
     * @return array{ok: bool, message: string}
     */
    public static function applyPromo(string $code): array
    {
        $promo = CodePromo::findActive($code);

        if ($promo === null) {
            return ['ok' => false, 'message' => 'Code promo invalide ou inactif.'];
        }

        $_SESSION[self::PROMO_KEY] = (string) $promo['code'];

        return [
            'ok' => true,
            'message' => 'Code ' . $promo['code'] . ' appliqué : -' . number_format((float) $promo['pourcentage'], 0, ',', ' ') . ' %.',
        ];
    }

    /**
     * Forget the promo code.
     */
    public static function removePromo(): void
    {
        unset($_SESSION[self::PROMO_KEY]);
    }

    /**
     * Cart totals: subtotal, discount, HT, VAT, delivery and TTC.
     *
     * @return array<string, float|int|string|null>
     */
    public static function totals(): array
    {
        return self::computeTotals(self::items(), self::promo());
    }

    /**
     * Pure calculator, reused by checkout with freshly locked prices.
     *
     * @param array<int, array<string, mixed>> $lines
     * @param array<string, mixed>|null $promo
     * @return array<string, float|int|string|null>
     */
    public static function computeTotals(array $lines, ?array $promo, bool $avecLivraison = true): array
    {
        $sousTotal = 0.0;
        foreach ($lines as $line) {
            $sousTotal += (float) ($line['prix'] ?? 0) * (int) ($line['quantite'] ?? 0);
        }
        $sousTotal = round($sousTotal, 3);

        $pourcentage = $promo !== null ? (float) ($promo['pourcentage'] ?? 0) : 0.0;
        $remise = round($sousTotal * $pourcentage / 100, 3);
        $totalHt = round($sousTotal - $remise, 3);
        $tva = round($totalHt * MARKETPLACE_TVA, 3);
        $livraison = !$avecLivraison || $totalHt >= MARKETPLACE_SEUIL_LIVRAISON_GRATUITE
            ? 0.0
            : (float) MARKETPLACE_FRAIS_LIVRAISON;
        $totalTtc = round($totalHt + $tva + $livraison, 3);

        return [
            'sous_total' => $sousTotal,
            'pourcentage_promo' => $pourcentage,
            'remise' => $remise,
            'total_ht' => $totalHt,
            'tva' => $tva,
            'taux_tva' => MARKETPLACE_TVA,
            'livraison' => $livraison,
            'total_ttc' => $totalTtc,
            'code_promo' => $promo !== null ? (string) $promo['code'] : null,
        ];
    }

    /**
     * Simplified lines sent to Commande::createFromCart().
     *
     * @return array<int, array{id_prod: int, quantite: int}>
     */
    public static function checkoutLines(): array
    {
        $lines = [];
        foreach (self::raw() as $id => $qty) {
            $lines[] = ['id_prod' => $id, 'quantite' => $qty];
        }

        return $lines;
    }

    /**
     * Flash message helper (redirect after POST).
     */
    public static function flash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY] = ['type' => $type, 'message' => $message];
    }

    /**
     * Read and clear the flash message.
     *
     * @return array{type: string, message: string}|null
     */
    public static function pullFlash(): ?array
    {
        $flash = $_SESSION[self::FLASH_KEY] ?? null;
        unset($_SESSION[self::FLASH_KEY]);

        return is_array($flash) ? $flash : null;
    }
}
