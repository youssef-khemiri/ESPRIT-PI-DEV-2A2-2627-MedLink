<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office delete own review action (POST only).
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
            marketplace_require_login();

            $idUser = (int) marketplace_current_user_id();
            $id = marketplace_resolve_id($id, 'id_avis', false);

            $avis = $id > 0 ? Avis::find($id) : null;
            if ($avis === null) {
                marketplace_redirect('index.php?page=produit');
            }

            $idProduit = (int) $avis['id_produit'];

            if ((int) $avis['id_user'] !== $idUser) {
                marketplace_avis_flash('error', 'Vous ne pouvez supprimer que votre propre avis.');
                marketplace_redirect('index.php?page=produit&action=show&id=' . $idProduit);
            }

            Avis::removeOwn($id, $idUser);
            marketplace_avis_flash('success', 'Votre avis a été supprimé.');

            marketplace_redirect('index.php?page=produit&action=show&id=' . $idProduit);
        }
    }
}
