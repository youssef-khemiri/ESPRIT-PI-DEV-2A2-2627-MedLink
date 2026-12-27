<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office update order status action (POST only).
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('UpdateCommande')) {
    final class UpdateCommande
    {
        public function run(int $id = 0): void
        {
            marketplace_require_post();

            $id = marketplace_resolve_id($id, 'id_cmd', false);
            $status = (string) ($_POST['status'] ?? '');

            if ($id > 0 && Commande::exists($id)) {
                if (Commande::updateStatus($id, $status)) {
                    marketplace_admin_flash('success', 'Le statut de la commande a été mis à jour.');
                } else {
                    marketplace_admin_flash('error', 'Transition de statut non autorisée pour cette commande.');
                }
            }

            marketplace_redirect('index.php?page=admin-commande&action=show&id=' . $id);
        }
    }
}
