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
            $st = Database::pdo()->prepare('SELECT entite_type, entite_id FROM don_analyses WHERE id_analyse = ?');
            $st->execute([$idAnalyse]);
            if ($a = $st->fetch()) {
                $type = $a['entite_type'] === 'don' ? 'don' : 'demande';
                Notification::decision($type, (int)$a['entite_id'], $decision === 'approuve');
                if ($decision === 'approuve') {
                    Notification::publication($type, (int)$a['entite_id']);
                }
            }
            flash($decision === 'approuve'
                ? 'Annonce approuvée et publiée.'
                : 'Annonce refusée et retirée de la publication.');
        } else {
            flash('Impossible d\'enregistrer la décision de modération.', 'error');
        }

        redirect(url('back', 'moderation'));
    }
}
