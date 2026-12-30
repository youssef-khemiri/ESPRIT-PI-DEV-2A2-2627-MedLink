<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office promo code action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Panier.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('PromoPanier')) {
    final class PromoPanier
    {
        public function run(): void
        {
            marketplace_require_post();

            if (isset($_POST['remove'])) {
                Panier::removePromo();
                Panier::flash('success', 'Code promo retiré.');
                marketplace_redirect('index.php?page=panier');
            }

            $result = Panier::applyPromo((string) ($_POST['code'] ?? ''));
            Panier::flash($result['ok'] ? 'success' : 'error', $result['message']);

            marketplace_redirect('index.php?page=panier');
        }
    }
}
