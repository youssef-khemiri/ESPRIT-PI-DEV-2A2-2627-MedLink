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
        } else {
            $workflow = 'Rendez-vous confirmé';
            $rdvStatut = 'Confirmé';
            $demandeModel->status($idDemande, 'En cours');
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
