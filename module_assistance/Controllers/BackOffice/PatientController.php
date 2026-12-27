<?php
class BackPatientController {
    private $m, $d;
    function __construct() {
        $this->m = new Patient();
        $this->d = new DemandeAssistance();
    }
    function index() {
        $patients = $this->m->all();
        $demandes = $this->d->all();
        require __DIR__ . '/../../Views/BackOffice/patient/index.php';
    }
    function show($id) { $this->index(); }
    function create() { header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=patient&action=create'); }
    function update($id) { header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=patient&action=update&id=' . $id); }
    function delete($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->delete($id);
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=patient');
        exit;
    }
}
