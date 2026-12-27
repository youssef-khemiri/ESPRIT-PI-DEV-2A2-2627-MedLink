<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office checkout action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Panier.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('CheckoutPanier')) {
    final class CheckoutPanier
    {
        public function run(): void
        {
            marketplace_require_post();

            marketplace_require_login();
            $idUser = (int) marketplace_current_user_id();
            $clientNom = marketplace_current_user_name() ?? 'Client #' . $idUser;
            $clientEmail = marketplace_current_user_email() ?? '';

            $lines = Panier::checkoutLines();

            if ($lines === []) {
                Panier::flash('error', 'Votre panier est vide.');
                marketplace_redirect('index.php?page=panier');
            }

            $promo = Panier::promo();

            try {
                $idCommande = Commande::createFromCart(
                    $idUser,
                    $clientNom,
                    $clientEmail,
                    $lines,
                    $promo !== null ? (string) $promo['code'] : null
                );

                Panier::clear();
                Panier::flash('success', 'Commande validée. Votre facture est disponible.');

                marketplace_redirect('index.php?page=commande&action=show&id=' . $idCommande);
            } catch (RuntimeException $e) {
                Panier::flash('error', $e->getMessage());
            } catch (Throwable) {
                Panier::flash('error', 'La commande n\'a pas pu être enregistrée. Veuillez réessayer.');
            }

            marketplace_redirect('index.php?page=panier');
        }
    }
}
