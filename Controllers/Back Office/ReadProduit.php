<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office product table action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Produit.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadProduit')) {
    final class ReadProduit
    {
        public function run(): void
        {
            $categorie = trim((string) ($_GET['categorie'] ?? ''));
            if ($categorie !== '' && !in_array($categorie, Produit::categories(), true)) {
                $categorie = '';
            }

            $produits = Produit::all($categorie !== '' ? $categorie : null);
            $categories = Produit::categories();

            $totalStock = 0;
            $valeurStock = 0.0;
            $alertes = 0;
            foreach ($produits as $produit) {
                $stock = (int) $produit['stock'];
                $totalStock += $stock;
                $valeurStock += $stock * (float) $produit['prix'];
                if ($stock <= MARKETPLACE_STOCK_FAIBLE) {
                    $alertes++;
                }
            }

            marketplace_render(
                __DIR__ . '/../../Views/Back Office/ReadProduit.php',
                'Gestion des produits',
                'admin-produit',
                [
                    'produits' => $produits,
                    'categories' => $categories,
                    'totalStock' => $totalStock,
                    'valeurStock' => $valeurStock,
                    'alertes' => $alertes,
                ]
            );
        }
    }
}
