<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office invoice list action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Facture.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadFacture')) {
    final class ReadFacture
    {
        public function run(): void
        {
            $factures = Facture::all();

            $totalFacture = 0.0;
            foreach ($factures as $facture) {
                if (($facture['status'] ?? '') !== 'Annulée') {
                    $totalFacture += (float) $facture['total_ttc'];
                }
            }

            marketplace_render(
                __DIR__ . '/../../Views/Back Office/ReadFacture.php',
                'Gestion des factures',
                'admin-facture',
                [
                    'factures' => $factures,
                    'totalFacture' => $totalFacture,
                ]
            );
        }
    }
}
