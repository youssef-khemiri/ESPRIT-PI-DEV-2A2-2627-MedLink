<?php
namespace Controllers\BackOffice;

use Controllers\Controller;
use Models\Stats;

// Back Office : consultation des bilans « Mon objectif poids » enregistrés par les visiteurs.
class BilanController extends Controller {
    public function __construct(private Stats $stats) {}

    public function index(): void {
        $this->view('BackOffice/bilan/index', [
            'pageTitle' => 'Bilans objectif poids',
            'activeNav' => 'bilans',
            'bilans' => $this->stats->bilansList(),
            'byGoal' => $this->stats->byGoal(),
            'bySource' => $this->stats->bySource(),
        ]);
    }

    public function delete(): void {
        $this->stats->deleteBilan((int)($_POST['id_bilan'] ?? 0));
        $this->flash('success', 'Le bilan a été supprimé.');
        $this->redirect('/admin/bilans');
    }
}
