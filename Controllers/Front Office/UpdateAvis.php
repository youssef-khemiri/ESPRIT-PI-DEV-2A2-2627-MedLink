<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office update own review action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Avis.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('UpdateAvis')) {
    final class UpdateAvis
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
                marketplace_avis_flash('error', 'Vous ne pouvez modifier que votre propre avis.');
                marketplace_redirect('index.php?page=produit&action=show&id=' . $idProduit);
            }

            $note = (int) ($_POST['note'] ?? 0);
            $commentaire = trim((string) ($_POST['commentaire'] ?? ''));

            $error = marketplace_validate_avis($note, $commentaire);
            if ($error !== null) {
                marketplace_avis_flash('error', $error);
                marketplace_redirect('index.php?page=produit&action=show&id=' . $idProduit);
            }

            Avis::updateOwn($id, $idUser, $note, $commentaire);
            marketplace_avis_flash('success', 'Votre avis a été mis à jour.');

            marketplace_redirect('index.php?page=produit&action=show&id=' . $idProduit);
        }
    }
}
