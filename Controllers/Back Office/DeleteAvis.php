<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office delete review action (POST only).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Avis.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('DeleteAvis')) {
    final class DeleteAvis
    {
        public function run(int $id = 0): void
        {
            marketplace_require_post();

            $id = marketplace_resolve_id($id, 'id_avis', false);

            if ($id > 0) {
                Avis::remove($id);
            }

            marketplace_redirect('index.php?page=admin-avis');
        }
    }
}
