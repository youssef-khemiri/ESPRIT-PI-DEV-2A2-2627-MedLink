<?php
/**
 * Contrôleur front office de la messagerie interne (donateur <-> bénéficiaire et utilisateur <-> admin).
 */
class FrontMessagerieController
{
    public function index(): void
    {
        $uid   = AuthContext::userId();
        $token = AuthContext::actorToken();

        render('FrontOffice/messagerie/index', [
            'conversations' => Messagerie::userConversations($uid, $token),
            'supportCats'   => Messagerie::SUPPORT_CATEGORIES,
            'dons'          => Don::all(),
            'profile'       => AuthContext::profile(),
        ], 'front');
    }

    public function show(?int $id = null): void
    {
        $id   = (int)($id ?? ($_GET['id'] ?? 0));
        $conv = Messagerie::findConversation($id);
        $uid  = AuthContext::userId();
        $tok  = AuthContext::actorToken();

        if (!$conv || !Messagerie::canAccess($conv, $uid, $tok, AuthContext::isAdmin())) {
            flash('Conversation introuvable ou accès non autorisé.', 'error');
            redirect(url('front', 'messagerie'));
        }

        Messagerie::markConversationRead($conv, $uid, $tok, false);

        render('FrontOffice/messagerie/show', [
            'conv'     => $conv,
            'messages' => Messagerie::messages($id),
        ], 'front');
    }

    /** Contacter le donateur ou le bénéficiaire via messagerie interne (sans exposer les numéros). */
    public function contactUser(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'messagerie'));
        }
        Security::verifyCsrf();

        $type    = (($_POST['type'] ?? '') === 'demande_echange') ? 'demande_echange' : 'don_echange';
        $idDon   = !empty($_POST['id_dons']) ? (int)$_POST['id_dons'] : null;
        $idDem   = !empty($_POST['id_demande']) ? (int)$_POST['id_demande'] : null;
        $nom     = trim((string)($_POST['expediteur_nom'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));

        if ($nom === '' || $message === '') {
            flash('Veuillez saisir votre nom et votre message.', 'error');
            redirect($idDon ? url('front', 'don', 'show', ['id' => $idDon]) : url('front', 'demande', 'show', ['id' => (int)$idDem]));
        }

        $actor = AuthContext::actorSnapshot();
        $destToken = null;
        $destUid   = null;
        $destName  = 'Membre MEDLink';
        $sujet     = 'Échange MEDLink';

        if ($type === 'don_echange' && $idDon) {
            $don = Don::find($idDon);
            if (!$don) {
                flash(t('flash_not_found'), 'error');
                redirect(url('front', 'don'));
            }
            $destToken = $don['owner_token'] ?? null;
            $destUid   = $don['id_user'] !== null ? (int)$don['id_user'] : null;
            $destName  = trim(($don['prenom_contact'] ?? '') . ' ' . ($don['nom_contact'] ?? '')) ?: 'Donateur MEDLink';
            $sujet     = 'Don : ' . $don['titre'];
        } elseif ($type === 'demande_echange' && $idDem) {
            $dem = DemandeDon::find($idDem);
            if (!$dem) {
                flash('Demande introuvable.', 'error');
                redirect(url('front', 'demande'));
            }
            $destToken = $dem['owner_token'] ?? null;
            $destUid   = $dem['id_user'] !== null ? (int)$dem['id_user'] : null;
            $destName  = trim(($dem['prenom_contact'] ?? '') . ' ' . ($dem['nom_contact'] ?? '')) ?: 'Bénéficiaire MEDLink';
            $sujet     = 'Demande : ' . $dem['titre'];
        }

        $convId = Messagerie::startOrReuseExchange([
            'type'                 => $type,
            'id_dons'              => $idDon,
            'id_demande'           => $idDem,
            'sujet'                => $sujet,
            'initiateur_token'     => $actor['token'],
            'initiateur_id_user'   => $actor['id_user'],
            'initiateur_nom'       => $nom,
            'destinataire_token'   => $destToken,
            'destinataire_id_user' => $destUid,
            'destinataire_nom'     => $destName,
            'expediteur_role'      => $type === 'don_echange' ? 'beneficiaire' : 'donateur',
            'message'              => $message,
        ]);

        flash('Message envoyé en toute confidentialité.');
        redirect(url('front', 'messagerie', 'show', ['id' => $convId]));
    }

    /** Envoyer un message à l'administration (question, problème, signalement, assistance). */
    public function contactAdmin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'messagerie'));
        }
        Security::verifyCsrf();

        $cat     = (string)($_POST['categorie_support'] ?? 'question');
        $sujet   = trim((string)($_POST['sujet'] ?? ''));
        $nom     = trim((string)($_POST['initiateur_nom'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        $idDon   = !empty($_POST['id_dons']) ? (int)$_POST['id_dons'] : null;

        if (!array_key_exists($cat, Messagerie::SUPPORT_CATEGORIES)) {
            $cat = 'question';
        }
        if ($sujet === '' || $nom === '' || $message === '') {
            flash('Veuillez remplir le nom, le sujet et le message.', 'error');
            redirect(url('front', 'messagerie'));
        }

        $actor = AuthContext::actorSnapshot();
        $convId = Messagerie::createSupportTicket([
            'id_dons'            => $idDon,
            'sujet'              => $sujet,
            'categorie_support'  => $cat,
            'initiateur_token'   => $actor['token'],
            'initiateur_id_user' => $actor['id_user'],
            'initiateur_nom'     => $nom,
            'message'            => $message,
        ]);

        flash('Votre message a été transmis à l\'administration MEDLink.');
        redirect(url('front', 'messagerie', 'show', ['id' => $convId]));
    }

    public function reply(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'messagerie'));
        }
        Security::verifyCsrf();

        $idConv = (int)($_POST['id_conv'] ?? 0);
        $conv   = Messagerie::findConversation($idConv);
        $uid    = AuthContext::userId();
        $tok    = AuthContext::actorToken();

        if (!$conv || !Messagerie::canAccess($conv, $uid, $tok, AuthContext::isAdmin())) {
            flash('Accès refusé.', 'error');
            redirect(url('front', 'messagerie'));
        }

        $contenu = trim((string)($_POST['contenu'] ?? ''));
        if ($contenu === '') {
            flash('Le message ne peut pas être vide.', 'error');
            redirect(url('front', 'messagerie', 'show', ['id' => $idConv]));
        }

        $actor = AuthContext::actorSnapshot();
        Messagerie::addMessage($idConv, [
            'role'    => 'utilisateur',
            'token'   => $actor['token'],
            'id_user' => $actor['id_user'],
            'name'    => $actor['name'],
            'contenu' => $contenu,
        ]);

        flash('Réponse envoyée.');
        redirect(url('front', 'messagerie', 'show', ['id' => $idConv]));
    }

    public function updateStatut(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'messagerie'));
        }
        Security::verifyCsrf();

        $idConv = (int)($id ?? ($_POST['id_conv'] ?? 0));
        $conv   = Messagerie::findConversation($idConv);
        if (!$conv || !Messagerie::canAccess($conv, AuthContext::userId(), AuthContext::actorToken(), AuthContext::isAdmin())) {
            flash('Accès refusé.', 'error');
            redirect(url('front', 'messagerie'));
        }

        $statut = (string)($_POST['statut'] ?? 'ferme');
        Messagerie::updateStatut($idConv, $statut);
        redirect(url('front', 'messagerie', 'show', ['id' => $idConv]));
    }
}
