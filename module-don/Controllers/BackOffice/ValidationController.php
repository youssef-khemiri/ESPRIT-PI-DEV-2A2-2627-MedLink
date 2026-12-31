<?php
/**
 * Back office : l'administrateur confirme ou rejette chaque action faite dans le front office
 * (don publié, demande de don, réservation, rendez-vous).
 */
class BackValidationController
{
    public function index(): void
    {
        render('BackOffice/validation/index', ['groupes' => self::pending()], 'back');
    }

    /** Tout ce qui attend une décision, par type. Chaque ligne : id, titre, qui, detail, date. */
    public static function pending(): array
    {
        $rows = static fn(string $sql): array => Database::pdo()->query($sql)->fetchAll();
        return [
            'don' => $rows(
                "SELECT id_dons AS id, titre, TRIM(CONCAT(COALESCE(prenom_contact,''), ' ', COALESCE(nom_contact,''))) AS qui,
                        CONCAT(quantite, ' unité(s) · ', COALESCE(ville, localisation)) AS detail, date_publication AS date
                 FROM dons WHERE statut = 'en_attente' ORDER BY date_publication"
            ),
            'demande' => $rows(
                "SELECT id_demande AS id, titre, TRIM(CONCAT(COALESCE(prenom_contact,''), ' ', COALESCE(nom_contact,''))) AS qui,
                        CONCAT(quantite_necessaire, ' unité(s) · ', ville) AS detail, date_publication AS date
                 FROM demandes_dons WHERE moderation_statut NOT IN ('approuve','rejete') AND statut <> 'annulee' ORDER BY date_publication"
            ),
            'reservation' => $rows(
                "SELECT r.id_reservation AS id, d.titre, r.nom_beneficiaire AS qui,
                        CONCAT(r.quantite_reservee, ' unité(s)') AS detail, r.date_reservation AS date
                 FROM reservations r INNER JOIN dons d ON d.id_dons = r.id_dons
                 WHERE r.statut = 'active' AND r.validation_admin = 'en_attente' ORDER BY r.date_reservation"
            ),
            'rdv' => $rows(
                "SELECT rv.id_rdv AS id, d.titre, rv.beneficiaire_nom AS qui,
                        CONCAT(DATE_FORMAT(rv.date_rdv, '%d/%m/%Y'), ' · ', rv.creneau_horaire, ' · ', COALESCE(rv.lieu, '')) AS detail, rv.date_rdv AS date
                 FROM rendez_vous rv INNER JOIN dons d ON d.id_dons = rv.id_dons
                 WHERE rv.statut = 'en_attente' ORDER BY rv.date_rdv"
            ),
        ];
    }

    public function decide(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('back', 'validation'));
        }
        Security::verifyCsrf();

        $type = (string)($_POST['type'] ?? '');
        $id   = (int)($_POST['id'] ?? 0);
        $ok   = ($_POST['decision'] ?? '') === 'confirmer';
        if (!$ok && ($_POST['decision'] ?? '') !== 'rejeter') {
            redirect(url('back', 'validation'));
        }

        try {
            // On ne décide que ce qui est encore en attente (double clic, deux administrateurs).
            if (!in_array($id, array_map('intval', array_column(self::pending()[$type] ?? [], 'id')), true)) {
                throw new RuntimeException('Cette demande a déjà été traitée.');
            }
            $actor = AuthContext::actorSnapshot();
            if ($type === 'don') {
                $don = Don::find($id);
                $statut = $ok ? 'accepte' : 'refuse';
                Don::updateStatut($id, $statut);
                DonHistorique::log($id, $ok ? 'don_accepte' : 'don_refuse', 'en_attente', $statut, $actor, 'Décision de l\'administrateur.');
                Notification::decision('don', $id, $ok);
                if ($ok) {
                    Notification::publication('don', $id);
                }
            } elseif ($type === 'demande') {
                DemandeDon::updateStatut($id, $ok ? 'en_attente' : 'annulee');
                Notification::decision('demande', $id, $ok);
                if ($ok) {
                    Notification::publication('demande', $id);
                }
            } elseif ($type === 'reservation') {
                $res = Reservation::find($id);
                Reservation::decideByAdmin($id, $ok, $actor);
                self::notify($res['don_titre'], $ok, 'votre réservation', $res['id_user_beneficiaire'], $res['claimer_token'], url('front', 'reservation'), (int)$res['id_dons']);
            } else {
                RendezVous::updateStatus($id, $ok ? 'confirme' : 'annule', $actor);   // notifie déjà le demandeur
            }
            flash($ok ? 'Confirmé.' : 'Rejeté.');
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }

        redirect(url('back', 'validation'));
    }

    private static function notify(string $titre, bool $ok, string $objet, $userId, ?string $token, string $lien, ?int $idDon = null): void
    {
        Notification::create([
            'id_dons'        => $idDon,
            'type_notif'     => 'statut',
            'titre_don'      => $titre,
            'nouveau_statut' => $ok ? 'accepte' : 'refuse',
            'message'        => ucfirst($objet) . " « {$titre} » : " . ($ok ? 'confirmation effectuée.' : 'demande rejetée.'),
            'id_user_dest'   => $userId,
            'target_token'   => $token,
            'lien_url'       => $lien,
        ]);
    }
}
