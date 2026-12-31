<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/** Action d'administration sur une publication de vente (POST uniquement). */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Annonce.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('PublishPublication')) {
    final class PublishPublication
    {
        public function run(int $id = 0): void
        {
            marketplace_require_post();
            $ok = marketplace_verify_csrf_token($_POST['csrf_token'] ?? null)
                && Annonce::publish(marketplace_resolve_id($id, 'id_annonce', false));
            $_SESSION['publication_flash'] = $ok ? 'Publication confirmée : le produit est au catalogue.' : "L'action n'a pas pu être effectuée.";

            marketplace_redirect('index.php?page=admin-publication');
        }
    }
}
