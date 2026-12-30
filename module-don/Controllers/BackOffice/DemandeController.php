<?php
/**
 * Contrôleur back office de gestion des demandes de dons.
 */
class BackDemandeController
{
    public function index(): void
    {
        render('BackOffice/demande/index', [
            'demandes' => DemandeDon::all(true),
        ], 'back');
    }

    public function updateStatut(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('back', 'demande'));
        }
        Security::verifyCsrf();

        $id     = (int)($id ?? ($_POST['id_demande'] ?? 0));
        $statut = (string)($_POST['statut'] ?? '');

        if (!isset(DemandeDon::STATUTS[$statut])) {
            flash('Statut invalide.', 'error');
            redirect(url('back', 'demande'));
        }

        $avant = DemandeDon::find($id);
        DemandeDon::updateStatut($id, $statut);
        if ($avant) {
            $rejet = $statut === 'annulee';
            if ($rejet ? $avant['statut'] !== 'annulee' : $avant['moderation_statut'] !== 'approuve') {
                Notification::decision('demande', $id, !$rejet);
                if (!$rejet) {
                    Notification::publication('demande', $id);
                }
            }
        }
        flash('Statut de la demande mis à jour.');
        redirect(url('back', 'demande'));
    }

    public function delete(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('back', 'demande'));
        }
        Security::verifyCsrf();

        $id  = (int)($id ?? ($_POST['id_demande'] ?? 0));
        $dem = DemandeDon::find($id);
        if ($dem && !empty($dem['photo'])) {
            Security::removeUploadedFile($dem['photo']);
        }
        if ($dem && $dem['statut'] !== 'annulee') {
            Notification::decision('demande', $id, false);
        }
        DemandeDon::delete($id);
        flash('Demande supprimée.');
        redirect(url('back', 'demande'));
    }
}
