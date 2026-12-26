<?php
/**
 * Contrôleur back office des catégories : liste, ajout, modification, suppression.
 * Protège la catégorie système « Autre » et vérifie les doublons/CSRF.
 */
class BackCategorieController
{
    public function index(): void
    {
        Categorie::ensureAutreExists();
        $this->renderIndex();
    }

    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->renderIndex(['showForm' => true]);
            return;
        }
        Security::verifyCsrf();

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
        Security::verifyCsrf();

        [$d, $errors] = $this->validate($_POST, $id);

        if (Categorie::isAutre($cat) && mb_strtolower($d['nom_cat'], 'UTF-8') !== 'autre') {
            $errors[] = 'Le nom de la catégorie système « Autre » ne peut pas être modifié.';
        }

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
        Security::verifyCsrf();

        $id = (int)($id ?? ($_POST['id_cat'] ?? 0));

        try {
            Categorie::delete($id);
            flash('Catégorie supprimée.');
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'error');
        } catch (PDOException $e) {
            flash('Impossible de supprimer : des dons ou demandes utilisent cette catégorie.', 'error');
        }

        redirect(url('back', 'categorie'));
    }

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

    private function validate(array $in, ?int $excludeId = null): array
    {
        $d = [
            'nom_cat'     => trim((string)($in['nom_cat'] ?? '')),
            'description' => trim((string)($in['description'] ?? '')),
        ];
        $errors = [];

        if ($d['nom_cat'] === '') {
            $errors[] = 'Le nom de la catégorie est obligatoire.';
        } elseif (mb_strlen($d['nom_cat']) > 100) {
            $errors[] = 'Le nom ne doit pas dépasser 100 caractères.';
        } elseif (Categorie::existsName($d['nom_cat'], $excludeId)) {
            $errors[] = 'Une catégorie portant ce nom existe déjà.';
        }

        return [$d, $errors];
    }
}
