<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office invoice PDF download action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Facture.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Models/LigneCommande.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('DetailsFacture')) {
    final class DetailsFacture
    {
        public function run(int $id = 0): void
        {
            $id = marketplace_resolve_id($id, 'id_facture');
            $facture = $id > 0 ? Facture::find($id) : null;

            if ($facture === null) {
                http_response_code(404);
                echo 'Facture introuvable';
                exit;
            }

            $commande = Commande::find((int) $facture['id_commande']);
            $lignes = LigneCommande::forCommande((int) $facture['id_commande']);

            $client = [
                'id' => (int) ($facture['id_user'] ?? 0),
                'nom' => (string) ($facture['client_nom'] ?? ''),
                'email' => (string) ($facture['client_email'] ?? ''),
            ];

            require __DIR__ . '/../../Views/Shared/facture_pdf.php';
        }
    }
}
