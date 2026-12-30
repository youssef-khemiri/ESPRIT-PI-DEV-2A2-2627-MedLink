<?php
namespace Controllers\BackOffice;

use Controllers\Controller;
use Models\HealthCondition;
use Models\Recipe;

// Back Office : recettes (repas proposés dans le Front Office pour chaque état de santé), avec ingrédients et étapes.
class RecipeController extends Controller {
    private const UPLOAD_DIR = 'Views/assets/img/meals/uploads';   // photos envoyées depuis le formulaire
    private const MAX_PHOTO = 3 * 1024 * 1024;                    // 3 Mo
    private const MAX_INGREDIENTS = 30;
    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private Recipe $recipes, private HealthCondition $conditions) {}

    /** Jeton anti-CSRF partagé avec le projet Utilisateurs ($_SESSION['csrf']). */
    private function token(): string {
        if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }

    private function checkToken(string $back): void {
        if (!hash_equals($this->token(), (string)($_POST['csrf'] ?? ''))) {
            $this->flash('error', 'Votre session a expiré. Réessayez.');
            $this->redirect($back);
        }
    }

    // GET /admin/recipes (?etat=ID pour filtrer, ?q= pour rechercher)
    public function index(): void {
        $items = $this->recipes->adminAll();
        $filter = (int)($_GET['etat'] ?? 0);
        if ($filter > 0) $items = array_values(array_filter($items, fn($r) => (int)$r['id_etat_sante'] === $filter));
        $q = trim((string)($_GET['q'] ?? ''));
        if ($q !== '') {
            $items = array_values(array_filter($items, fn($r) => mb_stripos($r['titre'] . ' ' . $r['description'] . ' ' . $r['type_maladie'], $q) !== false));
        }
        $this->view('BackOffice/recipe/index', [
            'pageTitle' => 'Recettes',
            'activeNav' => 'recipes',
            'items' => $items,
            'conditions' => $this->conditions->all(),
            'filter' => $filter,
            'q' => $q,
            'csrf' => $this->token(),
        ]);
    }

    public function create(): void {
        $this->form(null);
    }

    public function edit(): void {
        $item = $this->recipes->find((int)($_GET['id'] ?? 0));
        if (!$item) {
            $this->flash('error', 'Recette introuvable.');
            $this->redirect('/admin/recipes');
        }
        $this->form($item);
    }

    private function form(?array $item): void {
        // Après une erreur, le formulaire est rouvert avec ce qui avait été saisi.
        $old = is_array($_SESSION['recipe_old'] ?? null) ? $_SESSION['recipe_old'] : null;
        unset($_SESSION['recipe_old']);
        $this->view('BackOffice/recipe/form', [
            'pageTitle' => $item ? 'Modifier une recette' : 'Ajouter une recette',
            'activeNav' => 'recipes',
            'item' => $item,
            'old' => $old,
            'conditions' => $this->conditions->all(),
            'icons' => Recipe::icons(),
            'preselect' => (int)($_GET['etat'] ?? 0),
            'csrf' => $this->token(),
        ]);
    }

    public function store(): void {
        $back = '/admin/recipes/create';
        $this->checkToken($back);
        [$d, $ingredients] = $this->validated($back, 0, null);
        try {
            $this->recipes->create($d, $ingredients);
        } catch (\Throwable $e) {
            $this->discardUpload($d['image_path']);
            error_log('[nutrition] recette non enregistrée : ' . $e->getMessage());
            $this->fail($back, 'La recette n\'a pas pu être enregistrée. Réessayez.');
        }
        $this->flash('success', 'La recette « ' . $d['titre'] . ' » a été ajoutée.');
        $this->redirect('/admin/recipes');
    }

    public function update(): void {
        $id = (int)($_POST['id_recette'] ?? 0);
        $back = '/admin/recipes/edit?id=' . $id;
        $this->checkToken($back);
        $current = $this->recipes->find($id);
        if (!$current) {
            $this->flash('error', 'Recette introuvable.');
            $this->redirect('/admin/recipes');
        }
        [$d, $ingredients] = $this->validated($back, $id, $current);
        try {
            $this->recipes->update($id, $d, $ingredients);
        } catch (\Throwable $e) {
            if ($d['image_path'] !== $current['image_path']) $this->discardUpload($d['image_path']);
            error_log('[nutrition] recette non modifiée : ' . $e->getMessage());
            $this->fail($back, 'La recette n\'a pas pu être modifiée. Réessayez.');
        }
        if ($d['image_path'] !== $current['image_path']) $this->discardUpload($current['image_path']); // ancienne photo envoyée
        $this->flash('success', 'La recette « ' . $d['titre'] . ' » a été modifiée.');
        $this->redirect('/admin/recipes');
    }

    public function delete(): void {
        $this->checkToken('/admin/recipes');
        $item = $this->recipes->find((int)($_POST['id_recette'] ?? 0));
        if ($item && $this->recipes->delete((int)$item['id_recette'])) {
            $this->discardUpload($item['image_path']);
            $this->flash('success', 'La recette « ' . $item['titre'] . ' » a été supprimée.');
        } else {
            $this->flash('error', 'Recette introuvable.');
        }
        $this->redirect('/admin/recipes');
    }

    /** Message d'erreur + saisie gardée en session, puis retour au formulaire. */
    private function fail(string $back, string $message): never {
        $_SESSION['recipe_old'] = $_POST;
        unset($_SESSION['recipe_old']['csrf']);
        $this->flash('error', $message);
        $this->redirect($back);
        exit;
    }

    /** @return array{0: array, 1: array} recette nettoyée, ingrédients [nom, quantite, icone] */
    private function validated(string $back, int $id, ?array $current): array {
        // Texte refusé s'il n'est pas en UTF-8 valide (sinon les expressions /u échouent).
        $utf8 = function ($v) use (&$utf8): bool {
            if (is_array($v)) { foreach ($v as $x) if (!$utf8($x)) return false; return true; }
            return !is_string($v) || mb_check_encoding($v, 'UTF-8');
        };
        if (!$utf8($_POST)) $this->fail($back, 'Le texte envoyé contient des caractères invalides.');
        $line = fn($v, int $max) => mb_substr(trim((string)preg_replace('/\s+/u', ' ', is_scalar($v) ? (string)$v : '')), 0, $max + 1);
        $condition = $this->conditions->find((int)($_POST['id_etat_sante'] ?? 0));

        $d = [
            'id_etat_sante' => (int)($condition['id_etat_sante'] ?? 0),
            'titre' => $line($_POST['titre'] ?? '', 150),
            'description' => $line($_POST['description'] ?? '', 500),
            'bienfaits' => $line($_POST['bienfaits'] ?? '', 500),
            'duree_minutes' => (int)($_POST['duree_minutes'] ?? 0),
            'portions' => (int)($_POST['portions'] ?? 0),
            'image_path' => trim((string)($_POST['image_path'] ?? '')),
        ];
        // Étapes : une par ligne, lignes vides retirées.
        $steps = array_values(array_filter(array_map(fn($l) => $line($l, 500), (preg_split('/\R/u', (string)($_POST['etapes'] ?? '')) ?: [])), fn($l) => $l !== ''));
        $d['etapes'] = implode("\n", $steps);

        // Ingrédients : lignes du tableau (nom obligatoire ; quantité et mini-photo facultatives).
        $icons = array_flip(Recipe::icons());
        $names = (array)($_POST['ing_nom'] ?? []);
        $qtys = (array)($_POST['ing_qte'] ?? []);
        $icos = (array)($_POST['ing_icone'] ?? []);
        $ingredients = [];
        $seen = [];
        foreach ($names as $k => $n) {
            $n = $line($n, 100);
            if ($n === '') continue;
            $key = mb_strtolower($n);
            if (isset($seen[$key])) $this->fail($back, 'L\'ingrédient « ' . $n . ' » apparaît deux fois.');
            $seen[$key] = true;
            $ico = (string)($icos[$k] ?? '');
            $ingredients[] = [mb_substr($n, 0, 100), mb_substr($line($qtys[$k] ?? '', 60), 0, 60), isset($icons[$ico]) ? $ico : ''];
        }

        $error = null;
        if (!$condition) $error = 'Veuillez choisir un état de santé.';
        elseif ($d['titre'] === '') $error = 'Le titre de la recette est obligatoire.';
        elseif (mb_strlen($d['titre']) > 150) $error = 'Le titre est trop long (150 caractères maximum).';
        elseif ($d['description'] === '') $error = 'La description est obligatoire.';
        elseif (mb_strlen($d['description']) > 500) $error = 'La description est trop longue (500 caractères maximum).';
        elseif (mb_strlen($d['bienfaits']) > 500) $error = 'Les bienfaits sont trop longs (500 caractères maximum).';
        elseif ($d['duree_minutes'] < 1 || $d['duree_minutes'] > 600) $error = 'La durée doit être comprise entre 1 et 600 minutes.';
        elseif ($d['portions'] < 1 || $d['portions'] > 20) $error = 'Le nombre de portions doit être compris entre 1 et 20.';
        elseif (!$ingredients) $error = 'Ajoutez au moins un ingrédient.';
        elseif (count($ingredients) > self::MAX_INGREDIENTS) $error = 'Trop d\'ingrédients (' . self::MAX_INGREDIENTS . ' maximum).';
        elseif (!$steps) $error = 'Ajoutez au moins une étape de préparation (une par ligne).';
        elseif (mb_strlen($d['etapes']) > 6000) $error = 'Les étapes sont trop longues.';
        elseif ($d['image_path'] !== '' && (mb_strlen($d['image_path']) > 500 || !preg_match('~^(https?://|Views/assets/)~i', $d['image_path']))) {
            $error = 'La photo doit être une adresse http(s) ou un chemin commençant par Views/assets/.';
        }
        elseif ($this->recipes->titleTaken($d['id_etat_sante'], $d['titre'], $id)) $error = 'Une recette porte déjà ce titre pour cet état de santé.';
        if ($error) $this->fail($back, $error);

        $d['bienfaits'] = $d['bienfaits'] !== '' ? $d['bienfaits'] : null;
        // Photo envoyée depuis l'ordinateur : prioritaire sur l'adresse saisie.
        $upload = $this->storeUpload($back);
        if ($upload !== null) $d['image_path'] = $upload;
        $d['image_path'] = $d['image_path'] !== '' ? $d['image_path'] : null;
        return [$d, $ingredients];
    }

    /** Enregistre la photo envoyée (JPG, PNG ou WEBP, 3 Mo max) et renvoie son chemin, ou null si aucune photo. */
    private function storeUpload(string $back): ?string {
        $f = $_FILES['image_file'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) $this->fail($back, 'La photo n\'a pas pu être envoyée.');
        if ($f['size'] > self::MAX_PHOTO) $this->fail($back, 'La photo est trop volumineuse (3 Mo maximum).');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$mime]) || @getimagesize($f['tmp_name']) === false) $this->fail($back, 'La photo doit être une image JPG, PNG ou WEBP.');
        $dir = dirname(__DIR__, 2) . '/' . self::UPLOAD_DIR;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) $this->fail($back, 'Le dossier des photos n\'est pas accessible.');
        $name = 'recette-' . bin2hex(random_bytes(8)) . '.' . self::PHOTO_TYPES[$mime];
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) $this->fail($back, 'La photo n\'a pas pu être enregistrée.');
        return self::UPLOAD_DIR . '/' . $name;
    }

    /** Supprime une photo envoyée par le formulaire (jamais les photos fournies avec le module ni les adresses externes). */
    private function discardUpload(?string $path): void {
        $path = (string)$path;
        if (!preg_match('~^' . preg_quote(self::UPLOAD_DIR, '~') . '/recette-[a-f0-9]{16}\.(jpg|png|webp)$~', $path)) return;
        $file = dirname(__DIR__, 2) . '/' . $path;
        if (is_file($file)) @unlink($file);
    }
}
