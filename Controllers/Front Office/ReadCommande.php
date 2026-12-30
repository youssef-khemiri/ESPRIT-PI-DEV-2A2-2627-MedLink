<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office customer order history action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Models/Facture.php';
require_once __DIR__ . '/../../Models/Panier.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadCommande')) {
    final class ReadCommande
    {
        public function run(): void
        {
            marketplace_require_login();
            $idUser = (int) marketplace_current_user_id();

            $filters = [
                'status' => in_array((string) ($_GET['status'] ?? ''), Commande::STATUTS, true)
                    ? (string) $_GET['status']
                    : '',
                'date_from' => $this->validDate((string) ($_GET['date_from'] ?? '')),
                'date_to' => $this->validDate((string) ($_GET['date_to'] ?? '')),
            ];

            $commandes = Commande::forUser($idUser, $filters);
            $factures = Facture::mapByCommandeIds(array_column($commandes, 'id_cmd'));

            marketplace_render(
                __DIR__ . '/../../Views/Front Office/ReadCommande.php',
                'Mes commandes',
                'commande',
                [
                    'commandes' => $commandes,
                    'factures' => $factures,
                    'flash' => Panier::pullFlash(),
                    'statuts' => Commande::STATUTS,
                ]
            );
        }

        private function validDate(string $value): string
        {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : '';
        }
    }
}
