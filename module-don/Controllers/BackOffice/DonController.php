<?php
/**
 * Contrôleur back office des dons : dashboard, validation du statut, notifications et suppression.
 */
class BackDonController
{
    public function index(): void
    {
        render('BackOffice/don/index', [
            'dons'          => Don::all(),
            'editDon'       => null,
            'stats'         => Don::dashboardStats(),
            'notifications' => Notification::recent(10),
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

        render('BackOffice/don/index', [
            'dons'          => Don::all(),
            'editDon'       => $don,
            'stats'         => Don::dashboardStats(),
            'notifications' => Notification::recent(10),
        ], 'back');
    }

    public function update(?int $id = null): void
    {
        $this->mustPost();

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

        $ancienLabel  = Don::STATUTS[$ancienStatut] ?? $ancienStatut;
        $nouveauLabel = Don::STATUTS[$statut] ?? $statut;

        $notifMsg = "Le statut de votre don « {$don['titre']} » est passé de « {$ancienLabel} » à « {$nouveauLabel} ».";
        if ($commentaire !== '') {
            $notifMsg .= ' Message admin : ' . $commentaire;
        }

        // E-mail saisi dans le formulaire, sinon celui du compte MEDLINK qui a publié le don
        $emailDest = trim((string)($don['email_donateur'] ?? ''));
        if ($emailDest === '') {
            $emailDest = trim((string)($don['donateur_email'] ?? ''));
        }
        $mailRes = $emailDest !== ''
            ? Mailer::sendStatusNotification($emailDest, $don['titre'], $statut, $nouveauLabel, $commentaire)
            : ['statut' => 'aucun_email', 'detail' => 'Aucune adresse email renseignée par le donateur.'];

        Notification::create([
            'id_dons'        => $id,
            'id_user'        => $don['id_user'] ?? null,   // la notification apparaît dans la cloche du donateur
            'titre_don'      => $don['titre'],
            'ancien_statut'  => $ancienStatut,
            'nouveau_statut' => $statut,
            'message'        => $notifMsg,
            'email_dest'     => $emailDest !== '' ? $emailDest : null,
            'email_statut'   => $mailRes['statut'],
            'email_detail'   => mb_strimwidth($mailRes['detail'], 0, 250, '…'),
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

    public function delete(?int $id = null): void
    {
        $this->mustPost();

        $id  = (int)($id ?? ($_POST['id_dons'] ?? 0));
        $don = Don::find($id);

        Don::delete($id);

        if ($don) {
            foreach ($don['photos'] ?? [] as $p) {
                $this->removePhoto($p['fichier'] ?? null);
            }
            if (!empty($don['photo'])) {
                $this->removePhoto($don['photo']);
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

    private function removePhoto(?string $file): void
    {
        if ($file && is_file(UPLOAD_DIR . $file)) {
            @unlink(UPLOAD_DIR . $file);
        }
    }
}
