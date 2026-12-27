<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office create review action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Avis.php';
require_once __DIR__ . '/../../Models/Produit.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('CreateAvis')) {
    final class CreateAvis
    {
        public function run(): void
        {
            marketplace_require_post();
            marketplace_require_login();
            $idUser = (int) marketplace_current_user_id();

            $idProduit = (int) ($_POST['id_prod'] ?? 0);

            if ($idProduit <= 0 || !Produit::exists($idProduit)) {
                marketplace_avis_flash('error', 'Produit introuvable.');
                marketplace_redirect('index.php?page=produit');
            }

            $note = (int) ($_POST['note'] ?? 0);
            $commentaire = trim((string) ($_POST['commentaire'] ?? ''));

            $error = marketplace_validate_avis($note, $commentaire);
            if ($error !== null) {
                marketplace_avis_flash('error', $error);
                marketplace_redirect('index.php?page=produit&action=show&id=' . $idProduit);
            }

            if (Avis::findByUserAndProduct($idUser, $idProduit) !== null) {
                marketplace_avis_flash('error', 'Vous avez déjà publié un avis sur ce produit.');
                marketplace_redirect('index.php?page=produit&action=show&id=' . $idProduit);
            }

            $auteurNom = marketplace_current_user_name() ?? 'Client #' . $idUser;

            try {
                Avis::create($idProduit, $idUser, $auteurNom, $note, $commentaire);
                marketplace_avis_flash('success', 'Votre avis a été publié.');
            } catch (PDOException) {
                marketplace_avis_flash('error', 'Impossible d\'enregistrer l\'avis (un avis par produit).');
            }

            marketplace_redirect('index.php?page=produit&action=show&id=' . $idProduit);
        }
    }
}
