<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office customer invoice list action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Models/Facture.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadFacture')) {
    final class ReadFacture
    {
        public function run(): void
        {
            marketplace_require_login();
            $idUser = (int) marketplace_current_user_id();

            $commandes = Commande::forUser($idUser);
            $byCommande = Facture::mapByCommandeIds(array_column($commandes, 'id_cmd'));

            $factures = [];
            foreach ($commandes as $commande) {
                $idCommande = (int) $commande['id_cmd'];
                if (isset($byCommande[$idCommande])) {
                    $factures[] = $byCommande[$idCommande] + [
                        'numero_commande' => $commande['numero'],
                        'date_cmd' => $commande['date_cmd'],
                        'status' => $commande['status'],
                        'frais_livraison' => $commande['frais_livraison'],
                        'remise' => $commande['remise'],
                    ];
                }
            }

            marketplace_render(
                __DIR__ . '/../../Views/Front Office/ReadFacture.php',
                'Mes factures',
                'facture',
                ['factures' => $factures]
            );
        }
    }
}
