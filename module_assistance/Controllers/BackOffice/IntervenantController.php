<?php
class BackIntervenantController {
    private $m;

    public function __construct() {
        $this->m = new IntervenantInterne();
    }

    public function index(): void {
        $intervenants = $this->m->all();
        $grouped = [];
        foreach (IntervenantInterne::CATEGORIES as $k => $lbl) {
            $grouped[$k] = [];
        }
        foreach ($intervenants as $iv) {
            $c = $iv['categorie'] ?? 'transport_medical';
            if (!isset($grouped[$c])) $grouped[$c] = [];
            $grouped[$c][] = $iv;
        }
        $busyMap = $this->m->busySlotsMap(true);
        require __DIR__ . '/../../Views/BackOffice/intervenant/index.php';
    }

    public function addBusySlot(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idIv = (int)($_POST['idintervenant'] ?? 0);
            $date = trim((string)($_POST['date_occupe'] ?? ''));
            $hStart = trim((string)($_POST['heure_debut'] ?? '00:00')) ?: '00:00';
            $hEnd = trim((string)($_POST['heure_fin'] ?? '23:59')) ?: '23:59';
            $motif = trim((string)($_POST['motif'] ?? 'Indisponible'));
            if ($idIv > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $this->m->addBusySlot($idIv, $date, $hStart, $hEnd, $motif);
            }
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=intervenant');
        exit;
    }

    public function removeBusySlot($id): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->removeBusySlot((int)$id);
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=intervenant');
        exit;
    }

    public function create(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (trim((string)($_POST['nom_complet'] ?? '')) !== '' && trim((string)($_POST['telephone'] ?? '')) !== '') {
                $this->m->create([
                    'categorie' => $_POST['categorie'] ?? 'transport_medical',
                    'nom_complet' => $_POST['nom_complet'] ?? '',
                    'telephone' => $_POST['telephone'] ?? '',
                    'vehicule_ou_specialite' => $_POST['vehicule_ou_specialite'] ?? '',
                    'zone' => $_POST['zone'] ?? 'Grand Tunis',
                    'disponible' => isset($_POST['disponible']) ? 1 : 0,
                    'notes' => $_POST['notes'] ?? '',
                ]);
            }
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=intervenant');
        exit;
    }

    public function toggle($id): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->toggleDisponible((int)$id);
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=intervenant');
        exit;
    }

    public function delete($id): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->delete((int)$id);
        }
        header('Location: ' . BASE_URL . '/views/BackOffice/assistance.php?entity=intervenant');
        exit;
    }
}
