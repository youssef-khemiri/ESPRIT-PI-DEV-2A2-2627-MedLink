<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office clear-cart action (POST only).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Panier.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ClearPanier')) {
    final class ClearPanier
    {
        public function run(): void
        {
            marketplace_require_post();

            Panier::clear();
            Panier::flash('success', 'Le panier a été vidé.');
            marketplace_redirect('index.php?page=panier');
        }
    }
}
