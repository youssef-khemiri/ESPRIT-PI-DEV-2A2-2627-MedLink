<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office add-to-cart action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Panier.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('AddPanier')) {
    final class AddPanier
    {
        public function run(): void
        {
            marketplace_require_post();

            $idProduit = (int) ($_POST['id_prod'] ?? 0);
            $quantite = filter_var(
                $_POST['quantite'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($idProduit <= 0) {
                Panier::flash('error', 'Produit invalide.');
                marketplace_redirect('index.php?page=panier');
            }

            if ($quantite === false) {
                Panier::flash('error', 'Quantité invalide.');
                marketplace_redirect('index.php?page=panier');
            }

            $result = Panier::add($idProduit, (int) $quantite);
            Panier::flash($result['ok'] ? 'success' : 'error', $result['message']);

            marketplace_redirect('index.php?page=panier');
        }
    }
}
