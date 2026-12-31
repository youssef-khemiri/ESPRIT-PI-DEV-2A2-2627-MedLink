<?php
/**
 * Orchestration et persistance de la collaboration entre
 * l'Agent IA 1 (module Assistance) et l'Agent IA 2 (module Rendez-vous).
 */
class AssistanceRdvSync {
    private $db;

    public const WORKFLOW_STATUSES = [
        'Nouvelle demande',
        "En cours d'analyse",
        'Recherche de professionnel',
        'Professionnels trouvés',
        'En attente du patient',
        'En attente de confirmation',
        'Rendez-vous confirmé',
        'Assistance terminée',
        'Aucun professionnel disponible',
        'Validation humaine requise',
    ];

    public function __construct() {
        $this->db = Database::get();
        $this->ensureTable();
    }

    private function ensureTable(): void {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS ASSISTANCE_RDV_SYNC (
                idsync INT AUTO_INCREMENT PRIMARY KEY,
                iddemande INT NOT NULL UNIQUE,
                workflow_status VARCHAR(60) NOT NULL DEFAULT 'Nouvelle demande',
                ai_analysis_json LONGTEXT NULL,
                professionals_json LONGTEXT NULL,
                api_error TEXT NULL,
                id_professionnel VARCHAR(64) NULL,
                professionnel_nom VARCHAR(150) NULL,
                id_rdv VARCHAR(64) NULL,
                date_rdv DATE NULL,
                heure_rdv VARCHAR(20) NULL,
                rdv_statut VARCHAR(60) NULL,
                human_validated TINYINT(1) NOT NULL DEFAULT 0,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_sync_demande FOREIGN KEY(iddemande) REFERENCES DEMANDE_ASSISTANCE(iddemande) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        // Professionnels qui n'ont pas confirmé : ils ne sont plus proposés pour cette demande.
        if (!$this->db->query("SHOW COLUMNS FROM ASSISTANCE_RDV_SYNC LIKE 'pros_refuses'")->fetch()) {
            $this->db->exec('ALTER TABLE ASSISTANCE_RDV_SYNC ADD pros_refuses TEXT NULL');
        }
    }

    public function findByDemande(int $idDemande): ?array {
        $s = $this->db->prepare('SELECT * FROM ASSISTANCE_RDV_SYNC WHERE iddemande = ?');
        $s->execute([$idDemande]);
        $row = $s->fetch();
        return $row ?: null;
    }

    public function allMap(): array {
        $rows = $this->db->query('SELECT * FROM ASSISTANCE_RDV_SYNC')->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['iddemande']] = $r;
        }
        return $map;
    }

    public function upsert(int $idDemande, array $fields): void {
        $existing = $this->findByDemande($idDemande);
        if (!$existing) {
            $s = $this->db->prepare(
                'INSERT INTO ASSISTANCE_RDV_SYNC (iddemande, workflow_status, ai_analysis_json, professionals_json, api_error, id_professionnel, professionnel_nom, id_rdv, date_rdv, heure_rdv, rdv_statut, human_validated)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $s->execute([
                $idDemande,
                $fields['workflow_status'] ?? 'Nouvelle demande',
                $fields['ai_analysis_json'] ?? null,
                $fields['professionals_json'] ?? null,
                $fields['api_error'] ?? null,
                $fields['id_professionnel'] ?? null,
                $fields['professionnel_nom'] ?? null,
                $fields['id_rdv'] ?? null,
                $fields['date_rdv'] ?? null,
                $fields['heure_rdv'] ?? null,
                $fields['rdv_statut'] ?? null,
                !empty($fields['human_validated']) ? 1 : 0,
            ]);
            return;
        }

        $sets = [];
        $vals = [];
        foreach ($fields as $k => $v) {
            $sets[] = "$k = ?";
            $vals[] = $v;
        }
        if (empty($sets)) return;
        $vals[] = $idDemande;
        $s = $this->db->prepare('UPDATE ASSISTANCE_RDV_SYNC SET ' . implode(', ', $sets) . ' WHERE iddemande = ?');
        $s->execute($vals);
    }

    /**
     * Exécute le pipeline complet côté module Assistance :
     * Passe 1 Agent IA -> Appel API `rendezvous` -> Passe 2 Agent IA -> Notification patient.
     */
    public function processDemande(int $idDemande, bool $forceHumanApproved = false): array {
        $demandeModel = new DemandeAssistance();
        $patientModel = new Patient();
        $demande = $demandeModel->find($idDemande);
        if (!$demande) {
            return ['ok' => false, 'error' => 'Demande introuvable'];
        }
        $patient = $patientModel->find((int)$demande['idpatient']) ?: null;

        $this->upsert($idDemande, [
            'workflow_status' => "En cours d'analyse",
            'api_error' => null,
        ]);

        // Passe 1 : Agent IA 1
        $agent = new AssistanceAnalyzerAgent();
        $analysis = $agent->analyzeRequest($demande, $patient);
        $analysisJson = json_encode($analysis, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (empty($analysis['requires_rdv_search'])) {
            $this->upsert($idDemande, [
                'workflow_status' => 'Gestion interne Admin',
                'ai_analysis_json' => $analysisJson,
                'professionals_json' => json_encode([], JSON_UNESCAPED_UNICODE),
                'api_error' => null,
            ]);
            return ['ok' => true, 'workflow_status' => 'Gestion interne Admin', 'analysis' => $analysis];
        }

        if (!empty($analysis['needs_human_validation']) && !$forceHumanApproved) {
            $this->upsert($idDemande, [
                'workflow_status' => 'Validation humaine requise',
                'ai_analysis_json' => $analysisJson,
                'human_validated' => 0,
            ]);
            return ['ok' => true, 'workflow_status' => 'Validation humaine requise', 'analysis' => $analysis];
        }

        // Préparation du payload sécurisé pour `rendezvous`
        $this->upsert($idDemande, [
            'workflow_status' => 'Recherche de professionnel',
            'ai_analysis_json' => $analysisJson,
            'human_validated' => $forceHumanApproved ? 1 : 0,
        ]);

        $payload = [
            'id_demande' => $idDemande,
            'type_assistance' => (string)$demande['type_assistance'],
            'profession_recherchee' => (string)$analysis['profession_recherchee'],
            'specialite' => (string)$analysis['specialite'],
            'mode_intervention' => (string)$analysis['mode_intervention'],
            'localisation' => (string)$analysis['localisation'],
            'date_souhaitee' => (string)$analysis['date_souhaitee'],
            'heure_souhaitee' => (string)$analysis['heure_souhaitee'],
            'contraintes' => $analysis['contraintes'] ?? [],
        ];

        $client = new RendezVousApiClient();
        $res = $client->searchProfessionals($payload);

        if (!$res['ok']) {
            $this->upsert($idDemande, [
                'workflow_status' => 'Validation humaine requise',
                'api_error' => (string)($res['error'] ?? 'Erreur de communication avec le module Rendez-vous.'),
            ]);
            return ['ok' => false, 'workflow_status' => 'Validation humaine requise', 'error' => $res['error']];
        }

        // Passe 2 : Filtrage & classement par l'Agent IA 1 sur les données vérifiées uniquement
        $ranked = $agent->rankProfessionals($demande, $analysis, $res['professionals']);

        if (empty($ranked)) {
            $this->upsert($idDemande, [
                'workflow_status' => 'Aucun professionnel disponible',
                'professionals_json' => json_encode([], JSON_UNESCAPED_UNICODE),
                'api_error' => null,
            ]);
            (new Notification())->createForWorkflow(
                $idDemande,
                (int)$demande['idpatient'],
                "Recherche en attente (#$idDemande)",
                "Aucun professionnel disponible n'a été trouvé pour le moment pour votre demande #$idDemande. Notre équipe examine votre dossier.",
                'Aucun professionnel disponible'
            );
            return ['ok' => true, 'workflow_status' => 'Aucun professionnel disponible', 'professionals' => []];
        }

        $this->upsert($idDemande, [
            'workflow_status' => 'En attente du patient',
            'professionals_json' => json_encode($ranked, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'api_error' => null,
        ]);

        (new Notification())->createForWorkflow(
            $idDemande,
            (int)$demande['idpatient'],
            count($ranked) . " professionnel(s) trouvé(s) (#$idDemande)",
            "L'assistant IA a sélectionné " . count($ranked) . " professionnel(s) adapté(s) à votre demande #$idDemande. Consultez leurs fiches et prenez rendez-vous.",
            'Professionnels trouvés',
            'accepted'
        );

        return ['ok' => true, 'workflow_status' => 'En attente du patient', 'professionals' => $ranked];
    }

    /** Délai de confirmation, en SQL : 2 h si le rendez-vous est le jour même ou le lendemain, sinon 2 jours. */
    private const DEADLINE_SQL = 'created_at + INTERVAL IF(DATEDIFF(date_rdv, DATE(created_at)) <= 1, 2, 48) HOUR';

    /**
     * Met les demandes du compte à jour d'après le rendez-vous : confirmé par l'admin, refusé, ou délai dépassé.
     * Appelée à l'affichage des demandes et des notifications (dont la vérification automatique en arrière-plan).
     */
    public function refreshConfirmations(int $userId): void {
        $s = $this->db->prepare(
            "SELECT s.iddemande, s.rdv_statut, s.professionnel_nom, s.pros_refuses, d.idpatient,
                    c.id AS rdv, c.statut, c.role_medical_id, c.medecin_id, NOW() > " . str_replace(['created_at', 'date_rdv'], ['c.created_at', 'c.date_rdv'], self::DEADLINE_SQL) . " AS expire
             FROM ASSISTANCE_RDV_SYNC s
             JOIN DEMANDE_ASSISTANCE d ON d.iddemande = s.iddemande
             JOIN PATIENT p ON p.idpatient = d.idpatient
             JOIN consultations c ON c.id = s.id_rdv AND c.user_id = p.iduser
             WHERE p.iduser = ? AND s.rdv_statut IN ('En attente', 'Confirmé')"
        );
        $s->execute([$userId]);

        foreach ($s->fetchAll() as $r) {
            if (in_array($r['statut'], ['confirmee', 'terminee'], true)) {
                $new = 'Confirmé';
            } elseif ($r['statut'] === 'annulee' || ($r['statut'] === 'en_attente' && $r['expire'])) {
                $new = 'Non confirmé';
            } else {
                $new = 'En attente';
            }
            if ($new === $r['rdv_statut']) continue;

            $id = (int)$r['iddemande'];
            $refused = json_decode((string)$r['pros_refuses'], true) ?: [];
            if ($new === 'Non confirmé') {
                $refused[] = $r['role_medical_id'] ? 'role:' . $r['role_medical_id'] : 'medecin:' . $r['medecin_id'];
            }
            $workflow = ['Confirmé' => 'Rendez-vous confirmé', 'Non confirmé' => 'En attente du patient', 'En attente' => 'En attente de confirmation'][$new];
            $u = $this->db->prepare('UPDATE ASSISTANCE_RDV_SYNC SET rdv_statut = ?, workflow_status = ?, pros_refuses = ? WHERE iddemande = ? AND rdv_statut = ?');
            $u->execute([$new, $workflow, json_encode(array_values(array_unique($refused))), $id, $r['rdv_statut']]);
            if (!$u->rowCount()) continue; // déjà traité par une autre requête

            (new DemandeAssistance())->status($id, $new === 'Non confirmé' ? 'En attente' : 'Traitée');
            $pro = $r['professionnel_nom'] ?: 'le professionnel';
            if ($new === 'Non confirmé') {
                $this->db->prepare("UPDATE consultations SET statut = 'annulee' WHERE id = ? AND statut = 'en_attente'")->execute([$r['rdv']]);
                (new Notification())->createForWorkflow($id, (int)$r['idpatient'], "Rendez-vous non confirmé (#$id)",
                    "Votre rendez-vous avec $pro n'a pas été confirmé. Ouvrez la demande #$id et choisissez un autre professionnel.", $workflow);
            } elseif ($new === 'Confirmé') {
                (new Notification())->createForWorkflow($id, (int)$r['idpatient'], "Rendez-vous confirmé (#$id)",
                    "Votre rendez-vous avec $pro est confirmé.", $workflow, 'accepted');
            }
        }
    }

    /** Heure limite de confirmation d'un rendez-vous (« d/m/Y à H:i »), ou null. */
    public function confirmationDeadline(int $rdvId): ?string {
        $s = $this->db->prepare('SELECT ' . self::DEADLINE_SQL . ' FROM consultations WHERE id = ?');
        $s->execute([$rdvId]);
        $limit = $s->fetchColumn();
        return $limit ? date('d/m/Y à H:i', strtotime($limit)) : null;
    }

    /**
     * Reçoit la synchronisation envoyée par le module `rendezvous` après réservation, modification ou annulation.
     */
    public function handleRdvCallback(array $data): array {
        $idDemande = (int)($data['id_demande'] ?? 0);
        if ($idDemande <= 0) {
            return ['ok' => false, 'error' => 'id_demande manquant'];
        }
        $demandeModel = new DemandeAssistance();
        $demande = $demandeModel->find($idDemande);
        if (!$demande) {
            return ['ok' => false, 'error' => 'Demande introuvable'];
        }

        $statutConf = mb_strtolower(trim((string)($data['statut_confirmation'] ?? 'confirmé')), 'UTF-8');
        $dateRdv = !empty($data['date_rdv']) ? (string)$data['date_rdv'] : null;
        $heureRdv = !empty($data['heure_rdv']) ? (string)$data['heure_rdv'] : null;
        $idPro = !empty($data['id_professionnel']) ? (string)$data['id_professionnel'] : null;
        $proNom = !empty($data['professionnel_nom']) ? (string)$data['professionnel_nom'] : null;
        $idRdv = !empty($data['id_rdv']) ? (string)$data['id_rdv'] : null;

        if (strpos($statutConf, 'annul') !== false) {
            $workflow = 'En attente du patient';
            $rdvStatut = 'Annulé';
            $demandeModel->status($idDemande, 'En attente');
            $notifTitre = "Rendez-vous annulé (#$idDemande)";
            $notifMsg = "Votre rendez-vous lié à la demande #$idDemande a été annulé. Vous pouvez choisir un autre créneau ou un autre professionnel.";
        } elseif (strpos($statutConf, 'termin') !== false) {
            $workflow = 'Assistance terminée';
            $rdvStatut = 'Terminé';
            $demandeModel->status($idDemande, 'Traitée');
            $notifTitre = "Assistance terminée (#$idDemande)";
            $notifMsg = "Votre rendez-vous du $dateRdv à $heureRdv est terminé. Merci de votre confiance envers MEDLink.";
        } elseif (strpos($statutConf, 'attente') !== false) {
            $workflow = 'En attente de confirmation';
            $rdvStatut = 'En attente';
            $demandeModel->status($idDemande, 'Traitée'); // Clara a traité la demande
            $notifTitre = "Demande traitée, en attente de confirmation (#$idDemande)";
            $notifMsg = "Clara a transmis votre rendez-vous" . ($proNom ? " avec $proNom" : "") . " du $dateRdv à $heureRdv. Il reste à le confirmer.";
        } else {
            $workflow = 'Rendez-vous confirmé';
            $rdvStatut = 'Confirmé';
            $demandeModel->status($idDemande, 'Traitée'); // rendez-vous pris : demande traitée
            $notifTitre = "Rendez-vous confirmé (#$idDemande)";
            $notifMsg = "Votre rendez-vous" . ($proNom ? " avec $proNom" : "") . " est confirmé pour le $dateRdv à $heureRdv.";
        }

        $this->upsert($idDemande, [
            'workflow_status' => $workflow,
            'id_professionnel' => $idPro,
            'professionnel_nom' => $proNom,
            'id_rdv' => $idRdv,
            'date_rdv' => $dateRdv,
            'heure_rdv' => $heureRdv,
            'rdv_statut' => $rdvStatut,
        ]);

        (new Notification())->createForWorkflow(
            $idDemande,
            (int)$demande['idpatient'],
            $notifTitre,
            $notifMsg,
            $workflow,
            $rdvStatut === 'Annulé' ? 'status_change' : 'accepted'
        );

        return ['ok' => true, 'workflow_status' => $workflow, 'rdv_statut' => $rdvStatut];
    }
}
