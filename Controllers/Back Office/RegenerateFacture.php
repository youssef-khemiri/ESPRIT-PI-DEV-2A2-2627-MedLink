<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office invoice totals resync action (POST only).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Facture.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('RegenerateFacture')) {
    final class RegenerateFacture
    {
        public function run(int $id = 0): void
        {
            marketplace_require_post();

            $id = marketplace_resolve_id($id, 'id_facture', false);

            if ($id > 0) {
                Facture::regenerate($id);
            }

            marketplace_redirect('index.php?page=admin-facture');
        }
    }
}
