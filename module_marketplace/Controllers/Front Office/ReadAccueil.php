<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office landing page action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Produit.php';
require_once __DIR__ . '/../../Models/Avis.php';
require_once __DIR__ . '/../../Models/LigneCommande.php';
require_once __DIR__ . '/../../Models/CodePromo.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadAccueil')) {
    final class ReadAccueil
    {
        public function run(): void
        {
            $categoryCounts = Produit::countByCategory();
            $totalProduits = 0;
            foreach ($categoryCounts as $item) {
                $totalProduits += (int) $item['nb_produits'];
            }
            $categories = array_values(array_filter(
                $categoryCounts,
                static fn (array $item): bool => trim((string) ($item['categorie'] ?? '')) !== ''
                    && (int) ($item['nb_produits'] ?? 0) > 0
            ));

            $nouveautes = $totalProduits > 0 ? Produit::latest(8) : [];
            $mieuxNotes = $totalProduits > 0 ? Avis::topRatedProducts(4) : [];
            $meilleuresVentes = $totalProduits > 0 ? LigneCommande::topSoldProducts(4) : [];

            $activePromos = array_values(array_filter(
                CodePromo::all(),
                static fn (array $promo): bool => !empty($promo['actif'])
            ));

            marketplace_render(
                __DIR__ . '/../../Views/Front Office/ReadAccueil.php',
                'Accueil',
                'accueil',
                [
                    'totalProduits' => $totalProduits,
                    'categories' => $categories,
                    'nouveautes' => $nouveautes,
                    'mieuxNotes' => $mieuxNotes,
                    'meilleuresVentes' => $meilleuresVentes,
                    'promos' => $activePromos,
                ]
            );
        }
    }
}
