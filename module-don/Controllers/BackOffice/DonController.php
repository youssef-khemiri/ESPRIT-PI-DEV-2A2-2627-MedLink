<?php
/**
 * Contrôleur back office des dons : dashboard d'impact social, validation, traçabilité et distribution.
 */
class BackDonController
{
    public function index(): void
    {
        $filters = [
            'periode' => trim((string)($_GET['periode'] ?? 'all')),
            'id_cat'  => (int)($_GET['id_cat'] ?? 0),
            'ville'   => trim((string)($_GET['ville'] ?? '')),
        ];

        render('BackOffice/don/index', [
            'dons'          => Don::all(true),
            'editDon'       => null,
            'stats'         => Don::dashboardStats($filters),
            'filters'       => $filters,
            'categories'    => Categorie::all(),
            'notifications' => Notification::recent(15),
        ], 'back');
    }

    /** Fiche administrative détaillée : timeline complète, réservations, distributions. */
    public function show(?int $id = null): void
    {
        $id  = (int)($id ?? ($_GET['id'] ?? 0));
        $don = Don::find($id);
        if (!$don) {
            flash('Don introuvable.', 'error');
            redirect(url('back', 'don'));
        }

        render('BackOffice/don/show', [
            'don'           => $don,
            'reservations'  => Reservation::byDon($id),
            'distributions' => Distribution::byDon($id),
            'historique'    => DonHistorique::byDon($id),
            'rdvs'          => RendezVous::byDon($id),
        ], 'back');
    }

    /** Affiche le dashboard + la liste + le panneau de modification du statut */
    public function edit(?int $id = null): void
    {
        $don = Don::find((int)($id ?? ($_GET['id'] ?? 0)));

        if (!$don) {
            flash('Don introuvable.', 'error');
            redirect(url('back', 'don'));
        }

        $filters = [
            'periode' => trim((string)($_GET['periode'] ?? 'all')),
            'id_cat'  => (int)($_GET['id_cat'] ?? 0),
            'ville'   => trim((string)($_GET['ville'] ?? '')),
        ];

        render('BackOffice/don/index', [
            'dons'          => Don::all(true),
            'editDon'       => $don,
            'stats'         => Don::dashboardStats($filters),
            'filters'       => $filters,
            'categories'    => Categorie::all(),
            'notifications' => Notification::recent(15),
        ], 'back');
    }

    public function update(?int $id = null): void
    {
        $this->mustPost();
        Security::verifyCsrf();

        $id          = (int)($id ?? ($_POST['id_dons'] ?? 0));
        $statut      = (string)($_POST['statut'] ?? '');
        $commentaire = trim((string)($_POST['commentaire_admin'] ?? ''));
        $don         = Don::find($id);

        if (!$don || !array_key_exists($statut, Don::STATUTS)) {
            flash('Statut ou don invalide.', 'error');
            redirect(url('back', 'don'));
        }

        $ancienStatut = $don['statut'];
        Don::updateStatut($id, $statut);

        $actionMap = [
            'accepte'    => 'don_accepte',
            'refuse'     => 'don_refuse',
            'distribue'  => 'don_distribue',
            'cloture'    => 'don_cloture',
            'reserve'    => 'don_reserve',
            'partiellement_distribue' => 'distribution_partielle',
            'en_attente' => 'soumis_verification',
        ];
        DonHistorique::log(
            $id,
            $actionMap[$statut] ?? 'don_modifie',
            $ancienStatut,
            $statut,
            AuthContext::actorSnapshot(),
            $commentaire !== '' ? $commentaire : 'Changement de statut par l\'administrateur.'
        );

        $ancienLabel  = Don::STATUTS[$ancienStatut] ?? $ancienStatut;
        $nouveauLabel = Don::STATUTS[$statut] ?? $statut;

        $notifMsg = "Le statut de votre don « {$don['titre']} » est passé de « {$ancienLabel} » à « {$nouveauLabel} ».";
        if ($commentaire !== '') {
            $notifMsg .= ' Message admin : ' . $commentaire;
        }

        if ($statut === 'accepte' && $ancienStatut === 'en_attente') {
            Notification::publication('don', $id);
        }

        $emailDest = trim((string)($don['email_donateur'] ?? ''));
        $mailRes = $emailDest !== ''
            ? Mailer::sendStatusNotification($emailDest, $don['titre'], $statut, $nouveauLabel, $commentaire)
            : ['statut' => 'aucun_email', 'detail' => 'Aucune adresse email renseignée par le donateur.'];

        Notification::create([
            'id_dons'        => $id,
            'type_notif'     => 'statut',
            'titre_don'      => $don['titre'],
            'ancien_statut'  => $ancienStatut,
            'nouveau_statut' => $statut,
            'message'        => $notifMsg,
            'email_dest'     => $emailDest !== '' ? $emailDest : null,
            'email_statut'   => $mailRes['statut'],
            'email_detail'   => mb_strimwidth($mailRes['detail'], 0, 250, '…'),
            'id_user_dest'   => $don['id_user'] ?? null,
            'target_token'   => $don['owner_token'] ?? null,
            'lien_url'       => url('front', 'don', 'show', ['id' => $id]),
        ]);

        if ($mailRes['statut'] === 'envoye') {
            flash("Statut mis à jour ({$nouveauLabel}) et email envoyé automatiquement à {$emailDest}.");
        } elseif ($mailRes['statut'] === 'non_configure') {
            flash("Statut mis à jour ({$nouveauLabel}) et notification interne enregistrée. (Configurez SMTP dans config.php pour l'envoi effectif à {$emailDest}.)");
        } elseif ($mailRes['statut'] === 'erreur') {
            flash("Statut mis à jour ({$nouveauLabel}) et notification interne enregistrée, mais erreur email : {$mailRes['detail']}", 'error');
        } else {
            flash("Statut mis à jour ({$nouveauLabel}) et notification interne enregistrée.");
        }

        redirect(url('back', 'don'));
    }

    /** Enregistrer une distribution partielle/complète depuis le Back Office. */
    public function distribute(?int $id = null): void
    {
        $this->mustPost();
        Security::verifyCsrf();

        $idDon = (int)($id ?? ($_POST['id_dons'] ?? 0));
        $qty   = (int)($_POST['quantite_distribuee'] ?? 0);
        $ben   = trim((string)($_POST['beneficiaire_nom'] ?? ''));
        $rem   = trim((string)($_POST['remarque'] ?? ''));

        if ($qty < 1 || $ben === '') {
            flash('Veuillez renseigner le bénéficiaire et une quantité >= 1.', 'error');
            redirect(url('back', 'don', 'show', ['id' => $idDon]));
        }

        try {
            Distribution::recordDirect($idDon, $qty, $ben, $rem, AuthContext::actorSnapshot());
            flash("Distribution de {$qty} unité(s) enregistrée.");
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }

        redirect(url('back', 'don', 'show', ['id' => $idDon]));
    }

    public function delete(?int $id = null): void
    {
        $this->mustPost();
        Security::verifyCsrf();

        $id  = (int)($id ?? ($_POST['id_dons'] ?? 0));
        $don = Don::find($id);

        Don::delete($id);

        if ($don) {
            foreach ($don['photos'] ?? [] as $p) {
                Security::removeUploadedFile($p['fichier'] ?? null);
            }
            if (!empty($don['photo'])) {
                Security::removeUploadedFile($don['photo']);
            }
        }

        flash('Don supprimé.');
        redirect(url('back', 'don'));
    }

    private function mustPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('back', 'don'));
        }
    }
}
