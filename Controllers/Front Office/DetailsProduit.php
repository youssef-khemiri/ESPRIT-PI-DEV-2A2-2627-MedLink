<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office product detail and reviews action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Produit.php';
require_once __DIR__ . '/../../Models/ProduitMedia.php';
require_once __DIR__ . '/../../Models/Avis.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('DetailsProduit')) {
    final class DetailsProduit
    {
        public function run(int $id = 0): void
        {
            $id = marketplace_resolve_id($id, 'id_prod');

            if ($id <= 0) {
                marketplace_redirect('index.php?page=produit');
            }

            $produit = Produit::find($id);

            if ($produit === null) {
                marketplace_redirect('index.php?page=produit');
            }

            $currentUserId = marketplace_current_user_id();
            $myAvis = null;
            if ($currentUserId !== null) {
                $myAvis = Avis::findByUserAndProduct($currentUserId, $id);
            }

            $avis = Avis::forProduit($id);

            foreach ($avis as $index => $item) {
                $auteur = trim((string) ($item['auteur_nom'] ?? ''));
                $avis[$index]['auteur'] = $auteur !== '' ? $auteur : 'Client #' . (int) $item['id_user'];
            }

            $avisFlash = marketplace_avis_pull_flash();
            $avisSuccess = is_array($avisFlash) && ($avisFlash['type'] ?? '') === 'success'
                ? (string) ($avisFlash['message'] ?? '')
                : null;
            $avisError = is_array($avisFlash) && ($avisFlash['type'] ?? '') === 'error'
                ? (string) ($avisFlash['message'] ?? '')
                : null;

            $canSubmitCommande = ((int) $produit['stock'] > 0);
            $medias = ProduitMedia::forProduit($id);

            marketplace_render(
                __DIR__ . '/../../Views/Front Office/DetailsProduit.php',
                'Détails du produit',
                'produit',
                [
                    'produit' => $produit,
                    'currentUserId' => $currentUserId,
                    'myAvis' => $myAvis,
                    'avis' => $avis,
                    'avisSuccess' => $avisSuccess,
                    'avisError' => $avisError,
                    'canSubmitCommande' => $canSubmitCommande,
                    'medias' => $medias,
                ]
            );
        }
    }
}
