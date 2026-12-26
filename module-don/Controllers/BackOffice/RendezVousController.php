<?php
/**
 * Contrôleur back office de supervision des rendez-vous.
 */
class BackRendezVousController
{
    public function index(): void
    {
        render('BackOffice/rdv/index', [
            'rdvs' => RendezVous::all(),
        ], 'back');
    }

    public function updateStatut(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('back', 'rdv'));
        }
        Security::verifyCsrf();

        $id     = (int)($id ?? ($_POST['id_rdv'] ?? 0));
        $statut = (string)($_POST['statut'] ?? '');

        try {
            RendezVous::updateStatus($id, $statut, AuthContext::actorSnapshot());
            flash('Statut du rendez-vous mis à jour.');
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }

        redirect(url('back', 'rdv'));
    }
}
