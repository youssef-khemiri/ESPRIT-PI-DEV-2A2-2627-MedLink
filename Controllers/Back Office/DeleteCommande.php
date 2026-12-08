<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office delete order action (POST only).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('DeleteCommande')) {
    final class DeleteCommande
    {
        public function run(int $id = 0): void
        {
            marketplace_require_post();

            $id = marketplace_resolve_id($id, 'id_cmd', false);

            if ($id > 0 && Commande::exists($id)) {
                Commande::remove($id);
            }

            marketplace_redirect('index.php?page=admin-commande');
        }
    }
}
