<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office update-cart-quantities action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Panier.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('UpdatePanier')) {
    final class UpdatePanier
    {
        public function run(): void
        {
            marketplace_require_post();

            $quantities = $_POST['qte'] ?? [];
            if (!is_array($quantities)) {
                marketplace_redirect('index.php?page=panier');
            }

            $messages = [];
            $hasError = false;

            foreach ($quantities as $idProduit => $quantite) {
                $qtyValid = filter_var(
                    $quantite,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 0]]
                );
                if ($qtyValid === false) {
                    $messages[] = 'Quantité invalide.';
                    $hasError = true;
                    continue;
                }

                $result = Panier::setQuantity((int) $idProduit, (int) $qtyValid);
                $messages[] = $result['message'];
                if (!$result['ok']) {
                    $hasError = true;
                }
            }

            Panier::flash(
                $hasError ? 'error' : 'success',
                $messages === [] ? 'Panier mis à jour.' : implode(' ', $messages)
            );

            marketplace_redirect('index.php?page=panier');
        }
    }
}
