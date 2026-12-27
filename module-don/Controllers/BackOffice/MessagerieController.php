<?php
/**
 * Contrôleur back office de traitement des messages et demandes d'assistance.
 */
class BackMessagerieController
{
    public function index(): void
    {
        $type = trim((string)($_GET['type'] ?? ''));
        $filterType = in_array($type, ['support_admin', 'don_echange', 'demande_echange'], true) ? $type : null;

        render('BackOffice/messagerie/index', [
            'conversations' => Messagerie::adminConversations($filterType),
            'filterType'    => $filterType ?? '',
        ], 'back');
    }

    public function show(?int $id = null): void
    {
        $id   = (int)($id ?? ($_GET['id'] ?? 0));
        $conv = Messagerie::findConversation($id);
        if (!$conv) {
            flash('Conversation introuvable.', 'error');
            redirect(url('back', 'messagerie'));
        }

        Messagerie::markConversationRead($conv, AuthContext::userId(), AuthContext::actorToken(), true);

        render('BackOffice/messagerie/show', [
            'conv'     => $conv,
            'messages' => Messagerie::messages($id),
        ], 'back');
    }

    public function reply(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('back', 'messagerie'));
        }
        Security::verifyCsrf();

        $idConv  = (int)($_POST['id_conv'] ?? 0);
        $contenu = trim((string)($_POST['contenu'] ?? ''));
        if ($contenu === '') {
            flash('Le message ne peut pas être vide.', 'error');
            redirect(url('back', 'messagerie', 'show', ['id' => $idConv]));
        }

        Messagerie::addMessage($idConv, [
            'role'    => 'admin',
            'token'   => null,
            'id_user' => AuthContext::userId(),
            'name'    => AuthContext::displayName(),
            'contenu' => $contenu,
        ]);

        flash('Réponse administrative envoyée.');
        redirect(url('back', 'messagerie', 'show', ['id' => $idConv]));
    }

    public function updateStatut(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('back', 'messagerie'));
        }
        Security::verifyCsrf();

        $idConv = (int)($id ?? ($_POST['id_conv'] ?? 0));
        $statut = (string)($_POST['statut'] ?? 'resolu');
        Messagerie::updateStatut($idConv, $statut);
        flash('Statut de la conversation mis à jour.');
        redirect(url('back', 'messagerie', 'show', ['id' => $idConv]));
    }
}
