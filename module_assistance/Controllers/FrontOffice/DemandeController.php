
<?php
class FrontDemandeController {
    private $m;
    private $p;

    public function __construct() {
        $this->m = new DemandeAssistance();
        $this->p = new Patient();
    }

    private function currentUserId(): int {
        $userId = (int)($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            http_response_code(403);
            exit('Accès non autorisé.');
        }

        return $userId;
    }

    private function redirect(string $url): void {
        header('Location: ' . BASE_URL . '/views/FrontOffice/assistance.php' . $url);
        exit;
    }

    public function index() {
        $userId = $this->currentUserId();
        (new AssistanceRdvSync())->refreshConfirmations($userId);

        $demandes = $this->m->allByUser($userId);
        $syncMap = (new AssistanceRdvSync())->allMap();

        require __DIR__ . '/../../Views/FrontOffice/demande/index.php';
    }

    public function show($id) {
        $userId = $this->currentUserId();
        $id = (int)$id;

        (new AssistanceRdvSync())->refreshConfirmations($userId);
        $demande = $this->m->findByUser($id, $userId);

        if (!$demande) {
            http_response_code(404);
            exit('Demande introuvable.');
        }

        $msgModel = new DemandeMessage();

        $msgModel->markReadByRoleByUser($id, 'client', $userId);
        $messages = $msgModel->forDemandeByUser($id, $userId);

        $sync = (new AssistanceRdvSync())->findByDemande($id);

        require __DIR__ . '/../../Views/FrontOffice/demande/details.php';
    }

    public function sendMessage($id) {
        $userId = $this->currentUserId();
        $id = (int)$id;

        $demande = $this->m->findByUser($id, $userId);

        if (!$demande) {
            http_response_code(404);
            exit('Demande introuvable.');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $text = trim((string)($_POST['message'] ?? ''));

            if ($text !== '') {
                (new DemandeMessage())->sendByUser($id, $userId, $text);
            }
        }

        $this->redirect('?entity=demande&action=show&id=' . $id . '#chat-demande');
    }

    public function create() {
        $userId = $this->currentUserId();

        $patients = $this->p->allByUser($userId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $newId = $this->m->createForUser($this->data(), $userId);

            if ($newId > 0) {
                (new AssistanceRdvSync())->processDemande($newId);
                $this->redirect('?entity=demande&action=show&id=' . $newId);
            }

            $this->redirect('?entity=demande');
        }

        $demande = null;

        require __DIR__ . '/../../Views/FrontOffice/demande/form.php';
    }

    public function update($id) {
        $userId = $this->currentUserId();
        $id = (int)$id;

        $demande = $this->m->findByUser($id, $userId);

        if (!$demande) {
            http_response_code(404);
            exit('Demande introuvable.');
        }

        $patients = $this->p->allByUser($userId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = $this->data(
                $demande['piece_jointe'] ?? null,
                $demande['details_json'] ?? null
            );

            $this->m->updateByUser($id, $data, $userId);

            (new AssistanceRdvSync())->processDemande($id);

            $this->redirect('?entity=demande&action=show&id=' . $id);
        }

        require __DIR__ . '/../../Views/FrontOffice/demande/form.php';
    }

    public function delete($id) {
        $userId = $this->currentUserId();
        $id = (int)$id;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $demande = $this->m->findByUser($id, $userId);

            if ($demande) {
                $this->m->deleteByUser($id, $userId);
            }
        }

        $this->redirect('?entity=demande');
    }

    public function geocode() {
        $this->currentUserId();

        header('Content-Type: application/json; charset=utf-8');

        $q = trim((string)($_GET['q'] ?? ''));

        if ($q === '') {
            echo json_encode(['found' => false]);
            return;
        }

        $results = [];

        if (function_exists('curl_init')) {
            $queries = [$q, $q . ', Tunisie'];

            foreach ($queries as $query) {
                $url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&accept-language=fr&countrycodes=tn&q=' . rawurlencode($query);

                $ch = curl_init($url);

                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 6,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_HTTPHEADER => ['User-Agent: MEDLINK-Assistance/1.0'],
                ]);

                $raw = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

                curl_close($ch);

                if (is_string($raw) && $code >= 200 && $code < 300) {
                    $decoded = json_decode($raw, true);

                    if (is_array($decoded) && !empty($decoded[0])) {
                        $results = $decoded;
                        break;
                    }
                }
            }
        }

        if (!empty($results[0])) {
            echo json_encode([
                'found' => true,
                'lat' => (float)$results[0]['lat'],
                'lon' => (float)$results[0]['lon'],
                'display_name' => (string)$results[0]['display_name'],
            ], JSON_UNESCAPED_UNICODE);

            return;
        }

        echo json_encode(['found' => false]);
    }

    public function exportPdf() {
        $userId = $this->currentUserId();

        $demandes = $this->m->allByUser($userId);

        require __DIR__ . '/../../Views/Shared/demande_report.php';
    }

    public function downloadReport() {
        $userId = $this->currentUserId();

        $demandes = $this->m->allByUser($userId);

        $filename = 'rapport_demandes_' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');

        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'ID',
            'Patient',
            'Type d\'assistance',
            'Description',
            'Détails spécifiques',
            'Localisation',
            'Date',
            'Priorité',
            'Statut'
        ], ';');

        foreach ($demandes as $d) {
            $formattedDetails = DemandeAssistance::formatDetails($d);

            $detailsSummary = implode(' | ', array_map(
                function($item) {
                    return $item['label'] . ': ' . $item['value'];
                },
                $formattedDetails
            ));

            fputcsv($out, [
                $d['iddemande'],
                trim(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? '')),
                $d['type_assistance'],
                $d['description'],
                $detailsSummary,
                $d['localisation'],
                $d['date_demande'],
                $d['priorite'],
                $d['statut']
            ], ';');
        }

        fclose($out);
        exit;
    }

    private function data(
        ?string $existingAttachment = null,
        ?string $existingDetailsJson = null
    ) {
        $prio = $_POST['priorite'] ?? 'Faible';

        if (!in_array($prio, ['Faible', 'Moyen', 'Élevé'], true)) {
            $prio = 'Faible';
        }

        $idPatient = (int)($_POST['idpatient'] ?? 0);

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

        [$pointService, $distanceKm] = $this->nearestServicePoint($lat, $lon);

        $typeAssistance = trim((string)($_POST['type_assistance'] ?? ''));

        $typesConfig = DemandeAssistance::typesConfig();

        $existingDetails = DemandeAssistance::decodeDetails($existingDetailsJson);

        $postedDetails = is_array($_POST['details'] ?? null)
            ? $_POST['details']
            : [];

        $cleanDetails = [];

        if (isset($typesConfig[$typeAssistance])) {
            foreach ($typesConfig[$typeAssistance]['fields'] as $field) {
                $k = $field['key'];

                if ($field['type'] === 'file') {
                    $uploaded = $this->handleUploadField(
                        'details_file_' . $k,
                        $existingDetails[$k] ?? null
                    );

                    if ($uploaded !== null && $uploaded !== '') {
                        $cleanDetails[$k] = $uploaded;
                    }
                } else {
                    $val = trim((string)($postedDetails[$k] ?? ''));

                    if ($val !== '') {
                        $cleanDetails[$k] = $val;
                    }
                }
            }
        }

        $desc = trim((string)($_POST['description'] ?? ''));

        if ($desc === '') {
            foreach ([
                'description_besoins',
                'description_situation',
                'infos_supplementaires',
                'instructions'
            ] as $fallbackKey) {
                if (!empty($cleanDetails[$fallbackKey])) {
                    $desc = $cleanDetails[$fallbackKey];
                    break;
                }
            }
        }

        $loc = trim((string)($_POST['localisation'] ?? ''));

        if ($loc === '') {
            foreach ([
                'adresse_intervention',
                'adresse_livraison',
                'adresse_personne',
                'destination',
                'adresse_depart'
            ] as $locKey) {
                if (!empty($cleanDetails[$locKey])) {
                    $loc = $cleanDetails[$locKey];
                    break;
                }
            }
        }

        return [
            'idpatient' => $idPatient,
            'type_assistance' => $typeAssistance,
            'description' => $desc,
            'details_json' => !empty($cleanDetails)
                ? json_encode($cleanDetails, JSON_UNESCAPED_UNICODE)
                : null,
            'localisation' => $loc,
            'date_demande' => $_POST['date_demande'] ?? date('Y-m-d'),
            'priorite' => $prio,
            'piece_jointe' => $this->handleUpload($existingAttachment),
            'lat' => $lat,
            'lon' => $lon,
            'point_service' => $pointService,
            'distance_km' => $distanceKm,
        ];
    }

    private function nearestServicePoint(?float $lat, ?float $lon): array {
        if ($lat === null || $lon === null) {
            return [null, null];
        }

        $assistants = [
            ['Équipe Tunis Centre', 36.8065, 10.1815],
            ['Équipe Ariana / Nord', 36.8665, 10.1647],
            ['Équipe Ben Arous / Sud', 36.7531, 10.2189],
            ['Équipe Nabeul / Cap Bon', 36.4561, 10.7376],
            ['Équipe Bizerte', 37.2744, 9.8739],
            ['Équipe Sousse / Sahel', 35.8256, 10.6369],
            ['Équipe Monastir', 35.7643, 10.8113],
            ['Équipe Sfax', 34.7406, 10.7603],
            ['Équipe Kairouan', 35.6781, 10.0963],
            ['Équipe Gabès', 33.8815, 10.0982],
            ['Équipe Gafsa', 34.4250, 8.7842],
            ['Équipe Médenine / Djerba', 33.3549, 10.5055],
        ];

        $bestName = null;
        $bestKm = INF;

        foreach ($assistants as [$name, $aLat, $aLon]) {
            $dLat = deg2rad($aLat - $lat);
            $dLon = deg2rad($aLon - $lon);

            $a = sin($dLat / 2) ** 2
                + cos(deg2rad($lat))
                * cos(deg2rad($aLat))
                * sin($dLon / 2) ** 2;

            $km = 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));

            if ($km < $bestKm) {
                $bestKm = $km;
                $bestName = $name;
            }
        }

        return [
            $bestName,
            $bestName !== null ? round($bestKm, 2) : null
        ];
    }

    private function handleUpload(?string $existing = null): ?string {
        return $this->handleUploadField('piece_jointe', $existing);
    }

    private function handleUploadField(
        string $fieldName,
        ?string $existing = null
    ): ?string {
        if (
            empty($_FILES[$fieldName]) ||
            ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        ) {
            return $existing;
        }

        $file = $_FILES[$fieldName];

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return $existing;
        }

        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            http_response_code(422);
            exit('Le fichier ne doit pas dépasser 5 Mo.');
        }

        $ext = strtolower(
            pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION)
        );

        $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'];

        if (!in_array($ext, $allowed, true)) {
            http_response_code(422);
            exit('Format de fichier non autorisé (PDF, JPG, PNG, WEBP, DOC, DOCX uniquement).');
        }

        $dir = __DIR__ . '/../../uploads/demandes';

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $filename = 'demande_' . uniqid('', true) . '.' . $ext;

        if (move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            return $filename;
        }

        return $existing;
    }

    // Fiche PDF d'une demande appartenant à l'utilisateur.
    public function fiche($id) {
        $demande = $this->m->findByUser((int)$id, $this->currentUserId());
        if (!$demande) {
            http_response_code(404);
            exit('Demande introuvable.');
        }
        $patient = null;
        $demandes = [$demande];
        $titre = 'Demande MED-' . str_pad((string)$demande['iddemande'], 5, '0', STR_PAD_LEFT);
        $retour = BASE_URL . '/views/FrontOffice/assistance.php?entity=demande';
        require __DIR__ . '/../../Views/Shared/fiche_report.php';
    }
}
