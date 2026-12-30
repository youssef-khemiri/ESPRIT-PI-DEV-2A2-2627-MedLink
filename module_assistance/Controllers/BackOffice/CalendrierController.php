<?php
class BackCalendrierController {
    private $m;

    public function __construct() {
        $this->m = new BoCalendrier();
    }

    public function index(): void {
        $year = (int)($_GET['y'] ?? date('Y'));
        $month = (int)($_GET['m'] ?? date('n'));
        if ($month < 1 || $month > 12) $month = (int)date('n');
        if ($year < 2020 || $year > 2040) $year = (int)date('Y');

        $events = $this->m->forMonth($year, $month);
        $upcoming = $this->m->upcoming(20);
        $intervenants = (new IntervenantInterne())->all();
        $demandes = (new DemandeAssistance())->all();

        require __DIR__ . '/../../Views/BackOffice/calendrier/index.php';
    }

    public function create(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $dateEv = trim((string)($_POST['date_event'] ?? date('Y-m-d')));
            $hStart = trim((string)($_POST['heure_event'] ?? ''));
            $hEnd   = trim((string)($_POST['heure_fin'] ?? ''));
            $ivName = trim((string)($_POST['intervenant_nom'] ?? ''));
            $titre  = trim((string)($_POST['titre'] ?? 'Rendez-vous'));
            $idDem  = !empty($_POST['iddemande']) ? (int)$_POST['iddemande'] : null;

            $heureLabel = $hStart;
            if ($hStart !== '' && $hEnd !== '') {
                $heureLabel = $hStart . ' - ' . $hEnd;
            }

            $this->m->create([
                'iddemande' => $idDem,
                'titre' => $titre,
                'categorie' => $_POST['categorie'] ?? 'Rendez-vous',
                'intervenant_nom' => $ivName,
                'intervenant_tel' => $_POST['intervenant_tel'] ?? '',
                'patient_nom' => $_POST['patient_nom'] ?? '',
                'date_event' => $dateEv,
                'heure_event' => $heureLabel,
                'statut' => $_POST['statut'] ?? 'Planifié',
                'notes' => $_POST['notes'] ?? '',
            ]);

            // Marquer automatiquement l'intervenant occupé sur ce jour et créneau horaire
            if ($ivName !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateEv)) {
                $ivModel = new IntervenantInterne();
                $iv = $ivModel->findByName($ivName);
                if ($iv) {
                    $slotStart = preg_match('/^\d{2}:\d{2}$/', $hStart) ? $hStart : '00:00';
                    $slotEnd   = preg_match('/^\d{2}:\d{2}$/', $hEnd) ? $hEnd : ($hStart !== '' ? date('H:i', strtotime($slotStart . ' +2 hours')) : '23:59');
                    $ivModel->addBusySlot((int)$iv['idintervenant'], $dateEv, $slotStart, $slotEnd, $titre, $idDem);
                }
            }
        }
        $ym = trim((string)($_POST['redirect_ym'] ?? ''));
        $q = '';
        if (preg_match('/^(\d{4})-(\d{1,2})$/', $ym, $m)) {
            $q = '&y=' . (int)$m[1] . '&m=' . (int)$m[2];
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=calendrier' . $q);
        exit;
    }

    public function editStatus($id): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->updateStatus((int)$id, (string)($_POST['statut'] ?? 'Planifié'));
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=calendrier');
        exit;
    }

    public function delete($id): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->delete((int)$id);
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=calendrier');
        exit;
    }
}
