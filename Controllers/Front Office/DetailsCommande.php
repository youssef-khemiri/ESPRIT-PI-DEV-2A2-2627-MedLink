<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office customer order detail action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Models/Facture.php';
require_once __DIR__ . '/../../Models/LigneCommande.php';
require_once __DIR__ . '/../../Models/Panier.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('DetailsCommande')) {
    final class DetailsCommande
    {
        public function run(int $id = 0): void
        {
            marketplace_require_login();
            $idUser = (int) marketplace_current_user_id();
            $id = marketplace_resolve_id($id, 'id_cmd');

            if ($id <= 0) {
                marketplace_redirect('index.php?page=commande');
            }

            $commande = Commande::findForUser($id, $idUser);

            if ($commande === null) {
                marketplace_redirect('index.php?page=commande');
            }

            marketplace_render(
                __DIR__ . '/../../Views/Front Office/DetailsCommande.php',
                'Commande ' . $commande['numero'],
                'commande',
                [
                    'commande' => $commande,
                    'lignes' => LigneCommande::forCommande($id),
                    'facture' => Facture::findByCommande($id),
                    'flash' => Panier::pullFlash(),
                ]
            );
        }
    }
}
