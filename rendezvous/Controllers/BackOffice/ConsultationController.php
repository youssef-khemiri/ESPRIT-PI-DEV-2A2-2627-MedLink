<?php

namespace BackOffice;

use Consultation;
use TunisiaHelper;

class ConsultationController
{
    private Consultation $consultationModel;

    public function __construct()
    {
        $this->consultationModel = new Consultation();
    }

    public function index(): void
    {
        $filters = [
            'type_consultation' => trim($_GET['type_consultation'] ?? ''),
            'statut'            => trim($_GET['statut'] ?? ''),
            'localisation'      => trim($_GET['localisation'] ?? ''),
        ];

        $consultations = $this->consultationModel->getAllWithPraticiens($filters);

        $calendarEvents = [];
        foreach ($consultations as $c) {
            $pratName = !empty($c['medecin_id'])
                ? TunisiaHelper::formatDrName($c['medecin_prenom'] ?? '', $c['medecin_nom'] ?? '')
                : trim(($c['role_prenom'] ?? '') . ' ' . ($c['role_nom'] ?? ''));
            $calendarEvents[] = [
                'id'    => (int) $c['id'],
                'title' => substr($c['heure_rdv'], 0, 5) . ' · ' . $c['patient_nom'] . ' (' . $pratName . ')',
                'start' => $c['date_rdv'] . 'T' . substr($c['heure_rdv'], 0, 5) . ':00',
                'color' => ($c['type_consultation'] === 'whatsapp') ? '#FF5A4E' : '#141B2D',
            ];
        }

        $activeSide = 'consultations';
        $pageTitle  = 'Back Office — Consultations';

        require __DIR__ . '/../../Views/BackOffice/consultation/index.php';
    }

    public function updateStatut(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=back&controller=consultation&action=index');
            exit;
        }

        $statut = trim($_POST['statut'] ?? '');
        if ($this->consultationModel->updateStatut($id, $statut)) {
            $_SESSION['flash_success'] = "Statut de la consultation #{$id} mis à jour ({$statut}).";
        } else {
            $_SESSION['flash_error'] = "Impossible de modifier le statut de la consultation #{$id}.";
        }

        // Retour vers une page du module uniquement (pas de redirection vers un autre site)
        $redirect = safe_redirect_target($_POST['redirect'] ?? null, 'index.php?space=back&controller=consultation&action=index');
        header('Location: ' . $redirect);
        exit;
    }
}
