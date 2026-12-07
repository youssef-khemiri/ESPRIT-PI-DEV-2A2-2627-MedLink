<?php
/**
 * Contrôleur back office des catégories : liste, ajout, modification, suppression.
 */
class BackCategorieController
{
    public function index(): void
    {
        $this->renderIndex();
    }

    /** Formulaire d'ajout (GET), ou création de la catégorie (POST). */
    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->renderIndex(['showForm' => true]);
            return;
        }

        [$d, $errors] = $this->validate($_POST);

        if ($errors) {
            $this->renderIndex(['showForm' => true, 'errors' => $errors, 'old' => $d]);
            return;
        }

        try {
            Categorie::create($d);
            flash('Catégorie ajoutée.');
        } catch (PDOException $e) {
            flash('Cette catégorie existe déjà.', 'error');
        }

        redirect(url('back', 'categorie'));
    }

    /** Formulaire de modification (GET), ou enregistrement des modifications (POST). */
    public function update(?int $id = null): void
    {
        $id  = (int)($id ?? ($_POST['id_cat'] ?? 0));
        $cat = Categorie::find($id);

        if (!$cat) {
            flash('Catégorie introuvable.', 'error');
            redirect(url('back', 'categorie'));
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->renderIndex(['showForm' => true, 'editCat' => $cat]);
            return;
        }

        [$d, $errors] = $this->validate($_POST);

        if ($errors) {
            $this->renderIndex(['showForm' => true, 'editCat' => array_merge($cat, $d), 'errors' => $errors]);
            return;
        }

        try {
            Categorie::update($id, $d);
            flash('Catégorie modifiée.');
        } catch (PDOException $e) {
            flash('Ce nom de catégorie existe déjà.', 'error');
        }

        redirect(url('back', 'categorie'));
    }

    public function delete(?int $id = null): void
    {
        $this->mustPost();

        $id = (int)($id ?? ($_POST['id_cat'] ?? 0));

        try {
            Categorie::delete($id);
            flash('Catégorie supprimée.');
        } catch (PDOException $e) {
            flash('Impossible de supprimer : des dons utilisent cette catégorie.', 'error');
        }

        redirect(url('back', 'categorie'));
    }

    /** Affiche la liste, avec ou sans le formulaire d'ajout / de modification. */
    private function renderIndex(array $extra = []): void
    {
        render('BackOffice/categorie/index', array_merge([
            'categories' => Categorie::all(),
            'editCat'    => null,
            'errors'     => [],
            'old'        => [],
            'showForm'   => false,
        ], $extra), 'back');
    }

    private function mustPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('back', 'categorie'));
        }
    }

    private function validate(array $in): array
    {
        $d = [
            'nom_cat'     => trim($in['nom_cat'] ?? ''),
            'description' => trim($in['description'] ?? ''),
        ];
        $errors = [];

        if ($d['nom_cat'] === '') {
            $errors[] = 'Le nom de la catégorie est obligatoire.';
        } elseif (mb_strlen($d['nom_cat']) > 100) {
            $errors[] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        return [$d, $errors];
    }
}
