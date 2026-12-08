<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office order list action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadCommande')) {
    final class ReadCommande
    {
        public function run(): void
        {
            $status = (string) ($_GET['status'] ?? '');
            if ($status !== '' && !in_array($status, Commande::STATUTS, true)) {
                $status = '';
            }

            marketplace_render(
                __DIR__ . '/../../Views/Back Office/ReadCommande.php',
                'Gestion des commandes',
                'admin-commande',
                [
                    'commandes' => Commande::all($status !== '' ? $status : null),
                    'statuts' => Commande::STATUTS,
                ]
            );
        }
    }
}
