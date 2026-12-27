<?php
/**
 * Contrôleur back office de modération et détection heuristique des annonces suspectes.
 */
class BackModerationController
{
    public function index(): void
    {
        render('BackOffice/moderation/index', [
            'queue'   => ModerationAnalyzer::moderationQueue(),
            'history' => ModerationAnalyzer::history(30),
        ], 'back');
    }

    public function decide(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('back', 'moderation'));
        }
        Security::verifyCsrf();

        $idAnalyse = (int)($id ?? ($_POST['id_analyse'] ?? 0));
        $decision  = (string)($_POST['decision'] ?? '');
        $comment   = trim((string)($_POST['commentaire_admin'] ?? ''));

        $ok = ModerationAnalyzer::decide($idAnalyse, $decision, $comment, AuthContext::displayName());
        if ($ok) {
            flash($decision === 'approuve'
                ? 'Annonce approuvée et publiée.'
                : 'Annonce refusée et retirée de la publication.');
        } else {
            flash('Impossible d\'enregistrer la décision de modération.', 'error');
        }

        redirect(url('back', 'moderation'));
    }
}
