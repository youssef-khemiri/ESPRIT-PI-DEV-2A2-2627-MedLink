<?php
/**
 * Contrôleur front office des catégories : liste et dons par catégorie.
 */
class FrontCategorieController
{
    public function index(): void
    {
        render('FrontOffice/categorie/index', ['categories' => Categorie::all(false)], 'front');
    }

    /** Dons de la catégorie choisie */
    public function show(?int $id = null): void
    {
        $cat = Categorie::find((int)($id ?? ($_GET['id'] ?? 0)));

        if (!$cat) {
            flash(t('flash_cat_not_found'), 'error');
            redirect(url('front', 'categorie'));
        }

        render('FrontOffice/categorie/show', [
            'cat'  => $cat,
            'dons' => Don::byCategorie((int)$cat['id_cat']),
        ], 'front');
    }
}
