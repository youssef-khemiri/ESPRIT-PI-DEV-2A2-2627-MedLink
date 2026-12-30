<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office product catalogue action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Produit.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadProduit')) {
    final class ReadProduit
    {
        public function run(): void
        {
            $filters = [
                'q' => trim((string) ($_GET['q'] ?? '')),
                'categorie' => trim((string) ($_GET['categorie'] ?? '')),
                'prix_min' => trim((string) ($_GET['prix_min'] ?? '')),
                'prix_max' => trim((string) ($_GET['prix_max'] ?? '')),
                'dispo' => isset($_GET['dispo']) && $_GET['dispo'] !== '' ? 1 : 0,
                'tri' => (string) ($_GET['tri'] ?? 'recent'),
                'page' => max(1, (int) ($_GET['p'] ?? 1)),
                'per_page' => 9,
            ];

            if (!in_array($filters['tri'], ['recent', 'prix_asc', 'prix_desc', 'note'], true)) {
                $filters['tri'] = 'recent';
            }
            if ($filters['prix_min'] !== '' && !is_numeric($filters['prix_min'])) {
                $filters['prix_min'] = '';
            }
            if ($filters['prix_max'] !== '' && !is_numeric($filters['prix_max'])) {
                $filters['prix_max'] = '';
            }

            $total = Produit::countSearch($filters);
            $pages = max(1, (int) ceil($total / $filters['per_page']));
            if ($filters['page'] > $pages) {
                $filters['page'] = $pages;
            }

            $produits = Produit::search($filters);
            $categories = Produit::categories();

            marketplace_render(
                __DIR__ . '/../../Views/Front Office/ReadProduit.php',
                'Catalogue',
                'produit',
                [
                    'produits' => $produits,
                    'categories' => $categories,
                    'filters' => $filters,
                    'total' => $total,
                    'pages' => $pages,
                    'currentCategorie' => $filters['categorie'],
                ]
            );
        }
    }
}
