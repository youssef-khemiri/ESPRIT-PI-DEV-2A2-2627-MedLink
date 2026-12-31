<?php
class BackDemandeController {
    private $m, $p;
    function __construct() {
        $this->m = new DemandeAssistance();
        $this->p = new Patient();
    }
    function index() {
        $demandes = $this->m->allPrioritized();
        $patients = $this->p->all();
        $unreadMsgMap = (new DemandeMessage())->unreadCountsForAdmin();
        $syncMap = (new AssistanceRdvSync())->allMap();
        require __DIR__ . '/../../Views/BackOffice/demande/index.php';
    }
    function show($id) {
        $demande = $this->m->find((int)$id);
        if (!$demande) {
            header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=demande');
            exit;
        }
        $patient = $this->p->find((int)$demande['idpatient']);
        $unreadMap = (new DemandeMessage())->unreadCountsForAdmin();
        $unreadMsgCount = $unreadMap[(int)$demande['iddemande']] ?? 0;
        $sync = (new AssistanceRdvSync())->findByDemande((int)$id);
        $internalCat = IntervenantInterne::categoryForType((string)($demande['type_assistance'] ?? ''));
        $ivModel = new IntervenantInterne();
        $availableIntervenants = $internalCat ? $ivModel->byCategory($internalCat, true) : [];
        $busyMap = $ivModel->busySlotsMap(true);
        require __DIR__ . '/../../Views/BackOffice/demande/details.php';
    }
    function analyzeRdv($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new AssistanceRdvSync())->processDemande((int)$id, true);
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=demande&action=show&id=' . (int)$id);
        exit;
    }
    function assignIntervenant($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idDemande = (int)$id;
            $idIntervenant = (int)($_POST['idintervenant'] ?? 0);
            $demande = $this->m->find($idDemande);
            $iv = $idIntervenant > 0 ? (new IntervenantInterne())->find($idIntervenant) : null;
            if ($demande && $iv) {
                $patient = $this->p->find((int)$demande['idpatient']);
                $patientName = trim(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? ''));
                $dateRdv = trim((string)($_POST['date_rdv'] ?? ($demande['date_demande'] ?? date('Y-m-d'))));
                $heureRdv = trim((string)($_POST['heure_rdv'] ?? '09:00'));
                $heureFin = trim((string)($_POST['heure_fin'] ?? ''));
                if ($heureFin === '' && preg_match('/^\d{2}:\d{2}$/', $heureRdv)) {
                    $heureFin = date('H:i', strtotime($heureRdv . ' +2 hours'));
                }
                $heureDisplay = ($heureRdv && $heureFin) ? ($heureRdv . ' - ' . $heureFin) : $heureRdv;

                // 1. Marquer la demande comme Traitée après l'envoi des coordonnées
                $oldStatus = (string)($demande['statut'] ?? 'En attente');
                $this->m->status($idDemande, 'Traitée');
                if ($oldStatus !== 'Traitée') {
                    (new Notification())->createForStatusChange($demande, $oldStatus, 'Traitée');
                }

                // 2. Sauvegarder l'intervenant assigné dans ASSISTANCE_RDV_SYNC
                $assignedPayload = [[
                    'id' => 'INT-' . (int)$iv['idintervenant'],
                    'is_internal' => true,
                    'nom' => $iv['nom_complet'],
                    'prenom' => '',
                    'profession' => IntervenantInterne::CATEGORIES[$iv['categorie']] ?? $demande['type_assistance'],
                    'specialite' => $iv['vehicule_ou_specialite'],
                    'zone_intervention' => $iv['zone'],
                    'type_service' => 'Prise en charge directe MEDLink',
                    'coordonnees' => $iv['telephone'],
                    'presentation' => $iv['notes'] ?? '',
                    'disponibilites' => [$dateRdv . ($heureRdv ? ' ' . $heureRdv : '')],
                ]];
                (new AssistanceRdvSync())->upsert($idDemande, [
                    'workflow_status' => 'Coordonnées envoyées par Admin',
                    'id_professionnel' => 'INT-' . (int)$iv['idintervenant'],
                    'professionnel_nom' => $iv['nom_complet'],
                    'date_rdv' => $dateRdv ?: null,
                    'heure_rdv' => $heureRdv ?: null,
                    'rdv_statut' => 'Assigné',
                    'professionals_json' => json_encode($assignedPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'human_validated' => 1,
                ]);

                // 3. Envoyer les coordonnées au patient par messagerie + notification
                $msgText = "Votre demande (#$idDemande - {$demande['type_assistance']}) a été acceptée. "
                    . "Veuillez contacter {$iv['nom_complet']} ({$iv['vehicule_ou_specialite']}) au {$iv['telephone']} "
                    . "le jour J ($dateRdv" . ($heureRdv ? " à $heureRdv" : '') . "). Zone : {$iv['zone']}.";
                (new DemandeMessage())->send($idDemande, 'admin', $msgText);
                (new Notification())->createForWorkflow(
                    $idDemande,
                    (int)$demande['idpatient'],
                    "Coordonnées envoyées (#$idDemande)",
                    $msgText,
                    'Coordonnées envoyées',
                    'accepted'
                );

                // 4. Ajouter au calendrier Back Office + marquer l'intervenant occupé automatiquement
                (new BoCalendrier())->create([
                    'iddemande' => $idDemande,
                    'titre' => $demande['type_assistance'] . ' — ' . $patientName,
                    'categorie' => $demande['type_assistance'],
                    'intervenant_nom' => $iv['nom_complet'],
                    'intervenant_tel' => $iv['telephone'],
                    'patient_nom' => $patientName,
                    'date_event' => $dateRdv ?: date('Y-m-d'),
                    'heure_event' => $heureDisplay,
                    'statut' => 'Confirmé',
                    'notes' => $iv['vehicule_ou_specialite'] . ' · ' . $demande['localisation'],
                ]);
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateRdv)) {
                    (new IntervenantInterne())->addBusySlot(
                        (int)$iv['idintervenant'],
                        $dateRdv,
                        preg_match('/^\d{2}:\d{2}$/', $heureRdv) ? $heureRdv : '00:00',
                        preg_match('/^\d{2}:\d{2}$/', $heureFin) ? $heureFin : '23:59',
                        $demande['type_assistance'] . ' — ' . $patientName,
                        $idDemande
                    );
                }
            }
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=demande&action=show&id=' . (int)$id);
        exit;
    }
    function create() { header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=demande'); }
    function update($id) { header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=demande&action=update&id=' . $id); }
    function editStatus($id) {
        $s = $_POST['statut'] ?? '';
        if (in_array($s, ['En attente', 'En cours', 'Traitée', 'Refusée'], true)) {
            $demande = $this->m->find($id);
            if ($demande && ($demande['statut'] ?? '') !== $s) {
                $this->m->status($id, $s);
                (new Notification())->createForStatusChange($demande, (string)$demande['statut'], $s);
            }
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=demande');
        exit;
    }
    function delete($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->delete($id);
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=demande');
        exit;
    }
    function exportPdf() {
        $month = trim((string)($_GET['month'] ?? ''));
        $demandes = $this->m->all();
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $demandes = array_values(array_filter($demandes, function ($d) use ($month) {
                return strpos((string)($d['date_demande'] ?? ''), $month) === 0;
            }));
        }
        $reportMonth = preg_match('/^\d{4}-\d{2}$/', $month) ? $month : '';
        require __DIR__ . '/../../Views/Shared/demande_report.php';
    }
    function monthlyReport() {
        $month = trim((string)($_GET['month'] ?? date('Y-m')));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }
        $allDemandes = $this->m->all();
        $demandes = array_values(array_filter($allDemandes, function ($d) use ($month) {
            return strpos((string)($d['date_demande'] ?? ''), $month) === 0;
        }));
        $reportMonth = $month;
        require __DIR__ . '/../../Views/Shared/demande_report.php';
    }
    function exportExcel() {
        $month = trim((string)($_GET['month'] ?? ''));
        $demandes = $this->m->all();
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $demandes = array_values(array_filter($demandes, function ($d) use ($month) {
                return strpos((string)($d['date_demande'] ?? ''), $month) === 0;
            }));
        }
        $suffix = preg_match('/^\d{4}-\d{2}$/', $month) ? '_' . $month : '_' . date('Y-m-d');
        $filename = 'medlink_demandes' . $suffix . '.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo "\xEF\xBB\xBF";
        echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8"></head><body>';
        echo '<table border="1" cellspacing="0" cellpadding="6">';
        echo '<tr style="background:#0f110d;color:#FFFFFF;font-weight:bold;">';
        foreach (['ID', 'Code Suivi', 'Patient', "Type d'assistance", 'Description', 'Détails spécifiques', 'Localisation', 'Date', 'Priorité', 'Statut', 'Point de service', 'Distance (km)'] as $col) {
            echo '<th>' . htmlspecialchars($col, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        echo '</tr>';
        foreach ($demandes as $d) {
            $code = 'MED-' . str_pad((string)$d['iddemande'], 5, '0', STR_PAD_LEFT);
            $formattedDetails = DemandeAssistance::formatDetails($d);
            $detailsSummary = implode(' | ', array_map(function($item) {
                return $item['label'] . ': ' . $item['value'];
            }, $formattedDetails));
            echo '<tr>';
            echo '<td>' . (int)$d['iddemande'] . '</td>';
            echo '<td>' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars(trim(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? '')), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)($d['type_assistance'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)($d['description'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars($detailsSummary, ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)($d['localisation'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)($d['date_demande'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)($d['priorite'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)($d['statut'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . htmlspecialchars((string)($d['point_service'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            echo '<td>' . ($d['distance_km'] !== null ? htmlspecialchars((string)$d['distance_km'], ENT_QUOTES, 'UTF-8') : '') . '</td>';
            echo '</tr>';
        }
        echo '</table></body></html>';
        exit;
    }
    function messages($id) {
        $demande = $this->m->find($id);
        if (!$demande) {
            header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=demande');
            exit;
        }
        $patient = $this->p->find((int)$demande['idpatient']);
        $demandes = $this->m->allPrioritized();
        $patients = $this->p->all();
        $msgModel = new DemandeMessage();
        $msgModel->markReadByRole((int)$id, 'admin');
        $messages = $msgModel->forDemande((int)$id);
        require __DIR__ . '/../../Views/BackOffice/demande/messages.php';
    }
    function replyMessage($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $text = trim($_POST['message'] ?? '');
            $demande = $this->m->find($id);
            if ($text !== '' && $demande) {
                (new DemandeMessage())->send((int)$id, 'admin', $text);
                (new Notification())->createForAdminMessage($demande, $text);
            }
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=demande&action=messages&id=' . (int)$id);
        exit;
    }
    function downloadReport() {
        $demandes = $this->m->all();
        $filename = 'rapport_demandes_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Patient', "Type d'assistance", 'Description', 'Localisation', 'Date', 'Priorité', 'Statut'], ';');
        foreach ($demandes as $d) {
            fputcsv($out, [
                $d['iddemande'],
                trim(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? '')),
                $d['type_assistance'],
                $d['description'],
                $d['localisation'],
                $d['date_demande'],
                $d['priorite'],
                $d['statut']
            ], ';');
        }
        fclose($out);
        exit;
    }

    function fiche($id) {
        $demandes = array_values(array_filter($this->m->all(), static fn($d) => (int)$d['iddemande'] === (int)$id));
        if (!$demandes) {
            http_response_code(404);
            exit('Demande introuvable.');
        }
        $patient = null;
        $titre = 'Demande MED-' . str_pad((string)(int)$id, 5, '0', STR_PAD_LEFT);
        $retour = BASE_URL . '/views/BackOffice/assistance.php?entity=demande';
        require __DIR__ . '/../../Views/Shared/fiche_report.php';
    }
}
