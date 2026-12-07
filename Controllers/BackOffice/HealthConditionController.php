<?php
namespace Controllers\BackOffice;

use Controllers\Controller;
use Models\Advice;
use Models\HealthCondition;

class HealthConditionController extends Controller {
    public function __construct(private HealthCondition $conditions, private Advice $advice) {}

    public function index(): void {
        $this->view('BackOffice/health_condition/index', [
            'pageTitle' => 'États de santé',
            'activeNav' => 'health',
            'conditions' => $this->conditions->all(),
            'counts' => $this->advice->countByCondition(),
        ]);
    }

    public function create(): void {
        $this->view('BackOffice/health_condition/form', [
            'pageTitle' => 'Ajouter un état de santé',
            'activeNav' => 'health',
            'item' => null,
        ]);
    }

    public function store(): void {
        if (!$this->conditions->add(trim($_POST['type_maladie'] ?? ''))) {
            $this->flash('error', 'Nom vide, trop long (100 caractères maximum) ou déjà existant.');
            $this->redirect('/admin/health/create');
        }
        $this->flash('success', 'L\'état de santé a été ajouté.');
        $this->redirect('/admin/health');
    }

    public function edit(): void {
        $item = $this->conditions->find((int)($_GET['id'] ?? 0));
        if (!$item) {
            $this->flash('error', 'État de santé introuvable.');
            $this->redirect('/admin/health');
        }
        $this->view('BackOffice/health_condition/form', [
            'pageTitle' => 'Modifier un état de santé',
            'activeNav' => 'health',
            'item' => $item,
        ]);
    }

    public function update(): void {
        $id = (int)($_POST['id_etat_sante'] ?? 0);
        if (!$this->conditions->update($id, trim($_POST['type_maladie'] ?? ''))) {
            $this->flash('error', 'Impossible de modifier cet état : nom vide, trop long ou déjà existant.');
            $this->redirect('/admin/health/edit?id=' . $id);
        }
        $this->flash('success', 'L\'état de santé a été modifié.');
        $this->redirect('/admin/health');
    }

    public function delete(): void {
        if (!$this->conditions->delete((int)($_POST['id_etat_sante'] ?? 0))) {
            $this->flash('error', 'Impossible de supprimer cet état : des conseils lui sont encore associés.');
            $this->redirect('/admin/health');
        }
        $this->flash('success', 'L\'état de santé a été supprimé.');
        $this->redirect('/admin/health');
    }
}
