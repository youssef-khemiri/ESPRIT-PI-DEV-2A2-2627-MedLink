<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office cart view action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Panier.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadPanier')) {
    final class ReadPanier
    {
        public function run(): void
        {
            marketplace_render(
                __DIR__ . '/../../Views/Front Office/ReadPanier.php',
                'Mon panier',
                'panier',
                [
                    'items' => Panier::items(),
                    'totals' => Panier::totals(),
                    'promo' => Panier::promo(),
                    'flash' => Panier::pullFlash(),
                ]
            );
        }
    }
}
