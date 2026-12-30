<?php
/**
 * Contrôleur front office de prise de rendez-vous et disponibilités.
 */
class FrontRendezVousController
{
    public function index(): void
    {
        $rdvs = RendezVous::forActor(AuthContext::userId(), AuthContext::actorToken());
        $dons = Don::all();

        render('FrontOffice/rdv/index', [
            'rdvs' => $rdvs,
            'dons' => $dons,
        ], 'front');
    }

    public function addSlot(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'rdv'));
        }
        Security::verifyCsrf();

        $idDon = (int)($_POST['id_dons'] ?? 0);
        $don   = Don::find($idDon);
        if (!$don || !AuthContext::owns($don['id_user'] !== null ? (int)$don['id_user'] : null, $don['owner_token'] ?? null)) {
            flash('Accès refusé.', 'error');
            redirect(url('front', 'don'));
        }

        $date = trim((string)($_POST['date_dispo'] ?? ''));
        $deb  = trim((string)($_POST['heure_debut'] ?? ''));
        $fin  = trim((string)($_POST['heure_fin'] ?? ''));
        $lieu = trim((string)($_POST['lieu'] ?? $don['localisation']));

        if ($date === '' || $deb === '' || $fin === '' || $date < date('Y-m-d') || $fin <= $deb) {
            flash('Veuillez saisir une date future et une plage horaire valide.', 'error');
            redirect(url('front', 'don', 'show', ['id' => $idDon]));
        }

        RendezVous::addSlot($idDon, $date, $deb, $fin, $lieu);
        flash('Créneau de disponibilité ajouté.');
        redirect(url('front', 'don', 'show', ['id' => $idDon]));
    }

    public function deleteSlot(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'rdv'));
        }
        Security::verifyCsrf();

        $idDon   = (int)($_POST['id_dons'] ?? 0);
        $idDispo = (int)($_POST['id_dispo'] ?? 0);
        $don     = Don::find($idDon);
        if (!$don || !AuthContext::owns($don['id_user'] !== null ? (int)$don['id_user'] : null, $don['owner_token'] ?? null)) {
            flash('Accès refusé.', 'error');
            redirect(url('front', 'don'));
        }

        RendezVous::deleteSlot($idDispo, $idDon);
        flash('Disponibilité supprimée.');
        redirect(url('front', 'don', 'show', ['id' => $idDon]));
    }

    public function book(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'rdv'));
        }
        Security::verifyCsrf();

        $idDon   = (int)($_POST['id_dons'] ?? 0);
        $idDispo = !empty($_POST['id_dispo']) ? (int)$_POST['id_dispo'] : null;
        $dateRdv = trim((string)($_POST['date_rdv'] ?? ''));
        $creneau = trim((string)($_POST['creneau_horaire'] ?? ''));
        $lieu    = trim((string)($_POST['lieu'] ?? ''));
        $nom     = trim((string)($_POST['beneficiaire_nom'] ?? ''));
        $tel     = trim((string)($_POST['beneficiaire_tel'] ?? ''));
        $note    = trim((string)($_POST['note'] ?? ''));

        if ($nom === '' || (!$idDispo && ($dateRdv === '' || $creneau === ''))) {
            flash('Veuillez sélectionner une date, un créneau horaire et renseigner votre nom.', 'error');
            redirect(url('front', 'don', 'show', ['id' => $idDon]));
        }
        if (!$idDispo && $dateRdv < date('Y-m-d')) {
            flash('La date du rendez-vous ne peut pas être dans le passé.', 'error');
            redirect(url('front', 'don', 'show', ['id' => $idDon]));
        }

        $don = Don::find($idDon);
        if ($lieu === '' && $don) {
            $lieu = $don['localisation'];
        }

        $actor = AuthContext::actorSnapshot();
        try {
            RendezVous::book([
                'id_dons'              => $idDon,
                'id_reservation'       => !empty($_POST['id_reservation']) ? (int)$_POST['id_reservation'] : null,
                'id_dispo'             => $idDispo,
                'id_user_beneficiaire' => $actor['id_user'],
                'beneficiaire_token'   => $actor['token'],
                'beneficiaire_nom'     => $nom,
                'beneficiaire_tel'     => $tel !== '' ? $tel : null,
                'date_rdv'             => $dateRdv,
                'creneau_horaire'      => $creneau,
                'lieu'                 => $lieu,
                'note'                 => $note !== '' ? $note : null,
            ]);
            flash('Rendez-vous demandé avec succès. Le donateur a été notifié.');
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }

        redirect(url('front', 'don', 'show', ['id' => $idDon]));
    }

    public function updateStatut(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'rdv'));
        }
        Security::verifyCsrf();

        $idRdv  = (int)($id ?? ($_POST['id_rdv'] ?? 0));
        $statut = trim((string)($_POST['statut'] ?? ''));
        $newDate = trim((string)($_POST['new_date_rdv'] ?? ''));
        $newSlot = trim((string)($_POST['new_creneau'] ?? ''));

        $rdv = RendezVous::find($idRdv);
        if (!$rdv) {
            flash('Rendez-vous introuvable.', 'error');
            redirect(url('front', 'rdv'));
        }

        $isBen = AuthContext::owns($rdv['id_user_beneficiaire'] !== null ? (int)$rdv['id_user_beneficiaire'] : null, $rdv['beneficiaire_token']);
        $isDon = AuthContext::owns($rdv['don_id_user'] !== null ? (int)$rdv['don_id_user'] : null, $rdv['don_owner_token']);
        if (!$isBen && !$isDon && !AuthContext::isAdmin()) {
            flash('Accès refusé.', 'error');
            redirect(url('front', 'rdv'));
        }

        if (!AuthContext::isAdmin()) {
            $moved = ($newDate !== '' && $newDate !== $rdv['date_rdv']) || ($newSlot !== '' && $newSlot !== $rdv['creneau_horaire']);
            if ($moved && $statut !== 'annule') {
                $statut = 'en_attente';
            } elseif ($statut === 'confirme' && $rdv['statut'] !== 'confirme') {
                flash('Ce rendez-vous est en attente de confirmation.', 'error');
                redirect(url('front', 'rdv'));
            } elseif (in_array($statut, ['termine', 'non_honore'], true) && $rdv['statut'] !== 'confirme') {
                flash('Ce rendez-vous n\'est pas encore confirmé.', 'error');
                redirect(url('front', 'rdv'));
            }
        }

        try {
            RendezVous::updateStatus($idRdv, $statut, AuthContext::actorSnapshot(), $newDate ?: null, $newSlot ?: null);
            flash('Rendez-vous mis à jour.');
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }

        $back = $_POST['redirect_to'] ?? 'rdv';
        if ($back === 'don') {
            redirect(url('front', 'don', 'show', ['id' => (int)$rdv['id_dons']]));
        }
        redirect(url('front', 'rdv'));
    }
}
