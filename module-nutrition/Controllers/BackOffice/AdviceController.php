<?php
namespace Controllers\BackOffice;

use Controllers\Controller;
use Models\Advice;
use Models\HealthCondition;

class AdviceController extends Controller {
    public function __construct(private Advice $advice, private HealthCondition $conditions) {}

    public function index(): void {
        $items = $this->advice->all();
        // Optional filter by health condition name (?etat=Diabète).
        $filter = trim($_GET['etat'] ?? '');
        if ($filter !== '') {
            $items = array_values(array_filter($items, fn($i) => mb_strtolower(trim($i['type_maladie'])) === mb_strtolower($filter)));
        }
        // Recherche libre (?q=) dans le titre, le texte, la précaution et l'état de santé.
        $q = trim($_GET['q'] ?? '');
        if ($q !== '') {
            $items = array_values(array_filter($items, fn($i) => mb_stripos($i['nom_conseil'] . ' ' . $i['conseil'] . ' ' . $i['precaution'] . ' ' . $i['type_maladie'], $q) !== false));
        }
        $this->view('BackOffice/advice/index', [
            'pageTitle' => 'Conseils nutritionnels',
            'activeNav' => 'advice',
            'items' => $items,
            'conditions' => $this->conditions->all(),
            'filter' => $filter,
            'q' => $q,
        ]);
    }

    public function create(): void {
        $this->view('BackOffice/advice/form', [
            'pageTitle' => 'Ajouter un conseil',
            'activeNav' => 'advice',
            'item' => null,
            'conditions' => $this->conditions->all(),
        ]);
    }

    public function store(): void {
        $data = $this->validated('/admin/advice/create');
        $this->advice->create($data);
        $this->flash('success', 'Le conseil a été ajouté.');
        $this->redirect('/admin/advice');
    }

    public function edit(): void {
        $item = $this->advice->find((int)($_GET['id'] ?? 0));
        if (!$item) {
            $this->flash('error', 'Conseil introuvable.');
            $this->redirect('/admin/advice');
        }
        $this->view('BackOffice/advice/form', [
            'pageTitle' => 'Modifier un conseil',
            'activeNav' => 'advice',
            'item' => $item,
            'conditions' => $this->conditions->all(),
        ]);
    }

    public function update(): void {
        $id = (int)($_POST['id_conseil'] ?? 0);
        $data = $this->validated('/admin/advice/edit?id=' . $id);
        $this->advice->update($id, $data);
        $this->flash('success', 'Le conseil a été modifié.');
        $this->redirect('/admin/advice');
    }

    public function delete(): void {
        $this->advice->delete((int)($_POST['id_conseil'] ?? 0));
        $this->flash('success', 'Le conseil a été supprimé.');
        $this->redirect('/admin/advice');
    }

    // Validates the form; on error, flashes a message and goes back to $backTo.
    private function validated(string $backTo): array {
        $condition = $this->conditions->find((int)($_POST['id_etat_sante'] ?? 0));
        $image = trim($_POST['image_path'] ?? '');
        $d = [
            'type_maladie' => $condition['type_maladie'] ?? '',
            'nom_conseil' => trim($_POST['nom_conseil'] ?? ''),
            'conseil' => trim($_POST['conseil'] ?? ''),
            'precaution' => trim($_POST['precaution'] ?? ''),
            'image_path' => $image === '' ? null : $image,
        ];
        $error = null;
        if (!$condition) $error = 'Veuillez choisir un état de santé.';
        elseif ($d['nom_conseil'] === '' || $d['conseil'] === '') $error = 'Le nom et le texte du conseil sont obligatoires.';
        elseif (mb_strlen($d['nom_conseil']) > 150) $error = 'Le nom du conseil est trop long (150 caractères maximum).';
        elseif ($image !== '' && (mb_strlen($image) > 500 || !preg_match('~^(https?://|Views/assets/)~i', $image))) {
            $error = 'La photo doit être une adresse http(s) ou un chemin commençant par Views/assets/.';
        }
        if ($error) {
            $this->flash('error', $error);
            $this->redirect($backTo);
        }
        return $d;
    }
}
