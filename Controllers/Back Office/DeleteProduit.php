<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office delete product action (POST only).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Produit.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('DeleteProduit')) {
    final class DeleteProduit
    {
        public function run(int $id = 0): void
        {
            marketplace_require_post();

            $id = marketplace_resolve_id($id, 'id_prod', false);

            if ($id > 0 && Produit::exists($id)) {
                Produit::remove($id);
            }

            marketplace_redirect('index.php?page=admin-produit');
        }
    }
}
