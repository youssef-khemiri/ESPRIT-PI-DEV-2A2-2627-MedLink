<?php

class FrontPatientController {
    private $m;

    function __construct() {
        $this->m = new Patient();
    }

    private function currentUserId(): int {
        $userId = (int)($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            http_response_code(403);
            exit('Accès non autorisé. Veuillez vous connecter.');
        }

        return $userId;
    }

    function index() {
        $userId = $this->currentUserId();
        $patients = $this->m->allByUser($userId);

        require __DIR__ . '/../../Views/FrontOffice/patient/index.php';
    }

    function show($id) {
        $userId = $this->currentUserId();
        $patient = $this->m->findByUser((int)$id, $userId);

        if (!$patient) {
            http_response_code(404);
            exit('Patient introuvable.');
        }

        require __DIR__ . '/../../Views/FrontOffice/patient/details.php';
    }

    function create() {
        $userId = $this->currentUserId();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->m->createForUser($this->data(), $userId);

            header('Location: ' . BASE_URL . '/views/FrontOffice/assistance.php?entity=patient');
            exit;
        }

        $patient = null;

        require __DIR__ . '/../../Views/FrontOffice/patient/form.php';
    }

    function update($id) {
        $userId = $this->currentUserId();
        $patient = $this->m->findByUser((int)$id, $userId);

        if (!$patient) {
            http_response_code(404);
            exit('Patient introuvable ou accès non autorisé.');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = $this->data($patient['photo'] ?? null);

            $this->m->updateByUser((int)$id, $data, $userId);

            header('Location: ' . BASE_URL . '/views/FrontOffice/assistance.php?entity=patient');
            exit;
        }

        require __DIR__ . '/../../Views/FrontOffice/patient/form.php';
    }

    function delete($id) {
        $userId = $this->currentUserId();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $patient = $this->m->findByUser((int)$id, $userId);

            if (!$patient) {
                http_response_code(404);
                exit('Patient introuvable ou accès non autorisé.');
            }

            $this->m->deleteByUser((int)$id, $userId);
            $this->deletePhoto($patient['photo'] ?? null);
        }

        header('Location: ' . BASE_URL . '/views/FrontOffice/assistance.php?entity=patient');
        exit;
    }

    private function data(?string $existingPhoto = null): array {
        foreach (['tel', 'contact_urgence'] as $n) {
            $v = trim($_POST[$n] ?? '');

            if (!preg_match('/^[0-9]{8}$/', $v)) {
                http_response_code(422);
                exit('Les numéros de téléphone doivent contenir exactement 8 chiffres.');
            }
        }

        $lat = (
            isset($_POST['lat']) &&
            $_POST['lat'] !== '' &&
            is_numeric($_POST['lat'])
        ) ? (float)$_POST['lat'] : null;

        $lon = (
            isset($_POST['lon']) &&
            $_POST['lon'] !== '' &&
            is_numeric($_POST['lon'])
        ) ? (float)$_POST['lon'] : null;

        return [
            'nom' => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
            'date_naissance' => $_POST['date_naissance'] ?? '',
            'tel' => trim($_POST['tel'] ?? ''),
            'adresse' => trim($_POST['adresse'] ?? ''),
            'lat' => $lat,
            'lon' => $lon,
            'contact_urgence' => trim($_POST['contact_urgence'] ?? ''),
            'photo' => $this->handlePhoto($existingPhoto)
        ];
    }

    private function handlePhoto(?string $existing = null): ?string {
        if (!empty($_POST['remove_photo'])) {
            $this->deletePhoto($existing);
            $existing = null;
        }

        if (
            empty($_FILES['photo']) ||
            ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        ) {
            return $existing;
        }

        $f = $_FILES['photo'];

        if (($f['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            http_response_code(422);
            exit('Échec du téléversement de la photo.');
        }

        if (($f['size'] ?? 0) > 3 * 1024 * 1024) {
            http_response_code(422);
            exit('La photo ne doit pas dépasser 3 Mo.');
        }

        $info = @getimagesize($f['tmp_name']);

        $map = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp'
        ];

        if (!$info || !isset($map[$info[2]])) {
            http_response_code(422);
            exit('Photo invalide (JPG, PNG ou WEBP uniquement).');
        }

        $dir = __DIR__ . '/../../uploads/patients';

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $name = 'patient_' . uniqid('', true) . '.' . $map[$info[2]];

        if (move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
            $this->deletePhoto($existing);
            return $name;
        }

        return $existing;
    }

    private function deletePhoto(?string $name): void {
        if ($name) {
            $p = __DIR__ . '/../../uploads/patients/' . basename($name);

            if (is_file($p)) {
                @unlink($p);
            }
        }
    }

    // Fiche PDF d'un patient de l'utilisateur, avec ses demandes.
    function fiche($id) {
        $userId = $this->currentUserId();
        $patient = $this->m->findByUser((int)$id, $userId);
        if (!$patient) {
            http_response_code(404);
            exit('Patient introuvable.');
        }
        $demandes = array_values(array_filter(
            (new DemandeAssistance())->allByUser($userId),
            static fn($d) => (int)$d['idpatient'] === (int)$patient['idpatient']
        ));
        $titre = 'Dossier de ' . trim($patient['prenom'] . ' ' . $patient['nom']);
        $retour = BASE_URL . '/views/FrontOffice/assistance.php?entity=patient';
        require __DIR__ . '/../../Views/Shared/fiche_report.php';
    }
}
