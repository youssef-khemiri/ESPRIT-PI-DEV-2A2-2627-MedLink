<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office remove-cart-line action (POST only).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Panier.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('RemovePanier')) {
    final class RemovePanier
    {
        public function run(): void
        {
            marketplace_require_post();

            $idProduit = (int) ($_POST['id_prod'] ?? 0);

            if ($idProduit > 0) {
                Panier::remove($idProduit);
                Panier::flash('success', 'Produit retiré du panier.');
            }

            marketplace_redirect('index.php?page=panier');
        }
    }
}
