<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office order detail action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Models/LigneCommande.php';
require_once __DIR__ . '/../../Models/Facture.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('DetailsCommande')) {
    final class DetailsCommande
    {
        public function run(int $id = 0): void
        {
            $id = marketplace_resolve_id($id, 'id_cmd');
            $commande = $id > 0 ? Commande::find($id) : null;

            if ($commande === null) {
                marketplace_redirect('index.php?page=admin-commande');
            }

            $currentStatus = (string) ($commande['status'] ?? '');
            $allowedStatuts = array_values(array_unique(array_merge(
                [$currentStatus],
                Commande::allowedNextStatuses($currentStatus)
            )));

            marketplace_render(
                __DIR__ . '/../../Views/Back Office/DetailsCommande.php',
                'Commande ' . $commande['numero'],
                'admin-commande',
                [
                    'commande' => $commande,
                    'lignes' => LigneCommande::forCommande($id),
                    'facture' => Facture::findByCommande($id),
                    'statuts' => $allowedStatuts,
                    'flash' => marketplace_admin_pull_flash(),
                ]
            );
        }
    }
}
