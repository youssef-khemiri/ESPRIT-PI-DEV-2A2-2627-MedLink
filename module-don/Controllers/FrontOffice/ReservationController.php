<?php
/**
 * Contrôleur front office des réservations temporaires 24h.
 */
class FrontReservationController
{
    public function index(): void
    {
        $uid   = AuthContext::userId();
        $token = AuthContext::actorToken();

        render('FrontOffice/reservation/index', [
            'claimRes' => Reservation::byBeneficiary($uid, $token),
            'donorRes' => Reservation::byDonor($uid, $token),
        ], 'front');
    }

    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'don'));
        }
        Security::verifyCsrf();

        $idDon = (int)($_POST['id_dons'] ?? 0);
        $qte   = (int)($_POST['quantite_reservee'] ?? 1);
        $nom   = trim((string)($_POST['nom_beneficiaire'] ?? ''));
        $email = trim((string)($_POST['email_beneficiaire'] ?? ''));
        $tel   = trim((string)($_POST['telephone_beneficiaire'] ?? ''));
        $comm  = trim((string)($_POST['commentaire'] ?? ''));

        if ($nom === '') {
            flash('Veuillez indiquer votre nom pour effectuer la réservation.', 'error');
            redirect(url('front', 'don', 'show', ['id' => $idDon]));
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Adresse email invalide.', 'error');
            redirect(url('front', 'don', 'show', ['id' => $idDon]));
        }

        $actor = AuthContext::actorSnapshot();
        try {
            Reservation::reserve($idDon, $qte, [
                'id_user'                => $actor['id_user'],
                'token'                  => $actor['token'],
                'nom_beneficiaire'       => $nom,
                'email_beneficiaire'     => $email !== '' ? $email : null,
                'telephone_beneficiaire' => $tel !== '' ? $tel : null,
                'commentaire'            => $comm !== '' ? $comm : null,
            ]);
            flash("Réservation confirmée pour 24h ({$qte} unité(s)). Vous recevrez un rappel avant expiration.");
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }

        redirect(url('front', 'don', 'show', ['id' => $idDon]));
    }

    public function confirm(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'reservation'));
        }
        Security::verifyCsrf();

        $idRes = (int)($id ?? ($_POST['id_reservation'] ?? 0));
        $res   = Reservation::find($idRes);
        if (!$res) {
            flash('Réservation introuvable.', 'error');
            redirect(url('front', 'reservation'));
        }

        $isClaimer = AuthContext::owns(
            $res['id_user_beneficiaire'] !== null ? (int)$res['id_user_beneficiaire'] : null,
            $res['claimer_token'] ?? null
        );
        $isDonor = AuthContext::owns(
            $res['don_id_user'] !== null ? (int)$res['don_id_user'] : null,
            $res['don_owner_token'] ?? null
        );

        if (!$isClaimer && !$isDonor && !AuthContext::isAdmin()) {
            flash('Accès refusé pour confirmer cette réservation.', 'error');
            redirect(url('front', 'don', 'show', ['id' => (int)$res['id_dons']]));
        }

        $qtyConf = !empty($_POST['quantite_confirmee']) ? (int)$_POST['quantite_confirmee'] : null;

        try {
            Reservation::confirmPickup($idRes, $qtyConf, AuthContext::actorSnapshot());
            flash('Récupération du don confirmée et enregistrée dans l\'historique de distribution.');
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }

        $redirectTarget = $_POST['redirect_to'] ?? 'don';
        if ($redirectTarget === 'reservations') {
            redirect(url('front', 'reservation'));
        }
        redirect(url('front', 'don', 'show', ['id' => (int)$res['id_dons']]));
    }

    public function cancel(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'reservation'));
        }
        Security::verifyCsrf();

        $idRes = (int)($id ?? ($_POST['id_reservation'] ?? 0));
        $res   = Reservation::find($idRes);
        if (!$res) {
            flash('Réservation introuvable.', 'error');
            redirect(url('front', 'reservation'));
        }

        $isClaimer = AuthContext::owns(
            $res['id_user_beneficiaire'] !== null ? (int)$res['id_user_beneficiaire'] : null,
            $res['claimer_token'] ?? null
        );
        $isDonor = AuthContext::owns(
            $res['don_id_user'] !== null ? (int)$res['don_id_user'] : null,
            $res['don_owner_token'] ?? null
        );

        if (!$isClaimer && !$isDonor && !AuthContext::isAdmin()) {
            flash('Accès refusé.', 'error');
            redirect(url('front', 'reservation'));
        }

        try {
            Reservation::cancel($idRes, AuthContext::actorSnapshot());
            flash('Réservation annulée : la quantité a été remise en disponibilité.');
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }

        $redirectTarget = $_POST['redirect_to'] ?? 'don';
        if ($redirectTarget === 'reservations') {
            redirect(url('front', 'reservation'));
        }
        redirect(url('front', 'don', 'show', ['id' => (int)$res['id_dons']]));
    }
}
