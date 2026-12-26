<?php
/**
 * Contrôleur front office pour enregistrer une distribution partielle ou totale (donateur).
 */
class FrontDistributionController
{
    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'don'));
        }
        Security::verifyCsrf();

        $idDon = (int)($_POST['id_dons'] ?? 0);
        $don   = Don::find($idDon);
        if (!$don) {
            flash(t('flash_not_found'), 'error');
            redirect(url('front', 'don'));
        }

        $isOwner = AuthContext::owns(
            $don['id_user'] !== null ? (int)$don['id_user'] : null,
            $don['owner_token'] ?? null
        );
        if (!$isOwner && !AuthContext::isAdmin()) {
            flash('Accès refusé : seul le donateur ou l\'administrateur peut enregistrer une remise.', 'error');
            redirect(url('front', 'don', 'show', ['id' => $idDon]));
        }

        $qty  = (int)($_POST['quantite_distribuee'] ?? 0);
        $ben  = trim((string)($_POST['beneficiaire_nom'] ?? ''));
        $rem  = trim((string)($_POST['remarque'] ?? ''));

        if ($qty < 1 || $ben === '') {
            flash('Veuillez indiquer le bénéficiaire et une quantité >= 1.', 'error');
            redirect(url('front', 'don', 'show', ['id' => $idDon]));
        }

        try {
            Distribution::recordDirect($idDon, $qty, $ben, $rem, AuthContext::actorSnapshot());
            flash("Distribution de {$qty} unité(s) enregistrée avec succès.");
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }

        redirect(url('front', 'don', 'show', ['id' => $idDon]));
    }
}
