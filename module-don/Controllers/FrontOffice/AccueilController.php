<?php
/**
 * Contrôleur front office de la page d'accueil du module Dons.
 */
class FrontAccueilController
{
    public function index(): void
    {
        $dons = Don::all();
        $categories = Categorie::all();

        render('FrontOffice/accueil/index', [
            'dons'       => $dons,
            'categories' => $categories,
            'stats'      => Don::stats(),
        ], 'front');
    }
}
