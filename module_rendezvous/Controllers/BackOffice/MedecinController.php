<?php

namespace BackOffice;

use ClaraMessenger;
use Consultation;
use Medecin;
use Reclamation;
use RoleMedical;
use TunisiaHelper;

class MedecinController
{
    private Medecin $medecinModel;
    private RoleMedical $roleModel;
    private Consultation $consultationModel;
    private Reclamation $reclamationModel;

    public function __construct()
    {
        $this->medecinModel      = new Medecin();
        $this->roleModel         = new RoleMedical();
        $this->consultationModel = new Consultation();
        $this->reclamationModel  = new Reclamation();
    }

    public function dashboard(): void
    {
        $stats = [
            'medecins_total'         => $this->medecinModel->countAll(),
            'medecins_dispos'        => $this->medecinModel->countDisponibles(),
            'roles_total'            => $this->roleModel->countAll(),
            'roles_dispos'           => $this->roleModel->countDisponibles(),
            'praticiens_dispos'      => $this->medecinModel->countDisponibles() + $this->roleModel->countDisponibles(),
            'consultations_total'    => $this->consultationModel->countAll(),
            'consultations_mois'     => $this->consultationModel->countThisMonth(),
            'consultations_wa'       => $this->consultationModel->countByType('whatsapp'),
            'reclamations_new'       => $this->reclamationModel->countNouvellesReclamations(),
        ];

        $secretaireConfig    = $this->reclamationModel->getSecretaireConfig();
        $reclamations        = $this->reclamationModel->getAllReclamations();
        $demandesModules     = $this->reclamationModel->getDemandesModules();

        // Lecture optionnelle du flux Santé Mentale (APPLE) : specialist_referrals.json
        $santeMentaleReferrals = [];
        $refPaths = [
            __DIR__ . '/../../../Santé Mentale/storage/specialist_referrals.json',
            __DIR__ . '/../../storage/specialist_referrals.json',
        ];
        foreach ($refPaths as $rp) {
            if (file_exists($rp)) {
                $decoded = json_decode((string) file_get_contents($rp), true);
                if (is_array($decoded)) {
                    $santeMentaleReferrals = $decoded;
                    break;
                }
            }
        }
        $dispatchLogs        = $this->reclamationModel->getDispatchLogs(8);
        $allConsultations    = $this->consultationModel->getAllWithPraticiens();
        $recentConsultations = array_slice($allConsultations, 0, 6);

        // Données pour les graphiques Chart.js
        $monthlyRaw = $this->consultationModel->getStatsByMonth();
        $statutRaw  = $this->consultationModel->getStatsByStatut();

        // Calendrier Back Office
        $calendarEvents = [];
        foreach ($allConsultations as $c) {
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

        $activeSide = 'dashboard';
        $pageTitle  = 'Back Office — Dashboard MEDLINK';

        require __DIR__ . '/../../Views/BackOffice/medecin/dashboard.php';
    }

    public function index(): void
    {
        $medecins    = $this->medecinModel->getAll();
        $editMedecin = null;

        if (isset($_GET['edit_id'])) {
            $editMedecin = $this->medecinModel->getById((int) $_GET['edit_id']);
            if ($editMedecin) {
                $editMedecin['telephone'] = TunisiaHelper::normalizePhone($editMedecin['telephone']);
            }
        }

        $activeSide = 'medecins';
        $pageTitle  = 'Back Office — Gestion des Médecins';

        require __DIR__ . '/../../Views/BackOffice/medecin/index.php';
    }

    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=back&controller=medecin&action=index');
            exit;
        }

        $validation = $this->validateMedecinInput($_POST);
        if (!empty($validation['errors'])) {
            $_SESSION['flash_error']  = implode('<br>', $validation['errors']);
            $_SESSION['field_errors'] = $validation['field_errors'];
            $_SESSION['old_input']    = $_POST;
            header('Location: index.php?space=back&controller=medecin&action=index');
            exit;
        }

        $data = $validation['data'];
        $uploadedPhoto = $this->handlePhotoUpload('photo_file');
        if ($uploadedPhoto !== null) {
            $data['photo'] = $uploadedPhoto;
        }

        $this->medecinModel->create($data);
        $drNom = TunisiaHelper::formatDrName($data['prenom'], $data['nom']);
        $_SESSION['flash_success'] = "{$drNom} a été ajouté(e) avec succès et géolocalisé(e) sur la carte MEDLINK !";

        header('Location: index.php?space=back&controller=medecin&action=index');
        exit;
    }

    public function update(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=back&controller=medecin&action=index');
            exit;
        }

        $existing = $this->medecinModel->getById($id);
        if (!$existing) {
            $_SESSION['flash_error'] = "Médecin introuvable.";
            header('Location: index.php?space=back&controller=medecin&action=index');
            exit;
        }

        $validation = $this->validateMedecinInput($_POST);
        if (!empty($validation['errors'])) {
            $_SESSION['flash_error']  = implode('<br>', $validation['errors']);
            $_SESSION['field_errors'] = $validation['field_errors'];
            $_SESSION['old_input']    = $_POST;
            header('Location: index.php?space=back&controller=medecin&action=index&edit_id=' . $id);
            exit;
        }

        $data = $validation['data'];
        if ($data['photo'] === '') {
            $data['photo'] = $existing['photo'];
        }
        $uploadedPhoto = $this->handlePhotoUpload('photo_file');
        if ($uploadedPhoto !== null) {
            $data['photo'] = $uploadedPhoto;
        }

        $this->medecinModel->update($id, $data);
        $drNom = TunisiaHelper::formatDrName($data['prenom'], $data['nom']);
        $_SESSION['flash_success'] = "Fiche de {$drNom} mise à jour avec succès.";

        header('Location: index.php?space=back&controller=medecin&action=index');
        exit;
    }

    public function delete(int $id): void
    {
        $existing = $this->medecinModel->getById($id);
        if (!$existing) {
            $_SESSION['flash_error'] = "Médecin introuvable.";
        } else {
            $this->medecinModel->delete($id);
            $_SESSION['flash_success'] = "Médecin supprimé avec succès.";
        }

        header('Location: index.php?space=back&controller=medecin&action=index');
        exit;
    }

    public function toggleDispo(int $id): void
    {
        $existing = $this->medecinModel->getById($id);
        if (!$existing) {
            $_SESSION['flash_error'] = "Médecin introuvable.";
        } else {
            $this->medecinModel->toggleDisponibilite($id);
            $newState = ((int) $existing['disponible'] === 1) ? 'Indisponible' : 'Disponible';
            $_SESSION['flash_success'] = "Disponibilité de " . TunisiaHelper::formatDrName($existing['prenom'], $existing['nom']) . " passée à : {$newState}.";
        }

        header('Location: index.php?space=back&controller=medecin&action=index');
        exit;
    }

    public function saveSecretaireConfig(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=back&controller=medecin&action=dashboard');
            exit;
        }

        $nom          = trim($_POST['nom_secretaire'] ?? '');
        $instructions = trim($_POST['instructions_globales'] ?? '');
        $whatsapp     = TunisiaHelper::normalizePhone($_POST['whatsapp_clinique'] ?? '');

        if (mb_strlen($nom) < 3 || mb_strlen($instructions) < 10) {
            $_SESSION['flash_error'] = "Veuillez saisir le nom de Clara et des instructions claires (au moins 10 caractères).";
            header('Location: index.php?space=back&controller=medecin&action=dashboard#config-clara');
            exit;
        }
        if (!TunisiaHelper::isValidTunisianPhone($whatsapp)) {
            $_SESSION['flash_error'] = "Le numéro WhatsApp clinique doit être un numéro tunisien valide à 8 chiffres (ex : 71000100).";
            header('Location: index.php?space=back&controller=medecin&action=dashboard#config-clara');
            exit;
        }

        $current = $this->reclamationModel->getSecretaireConfig();

        $this->reclamationModel->updateSecretaireConfig([
            'nom_secretaire'        => $nom,
            'instructions_globales' => $instructions,
            'whatsapp_clinique'     => $whatsapp,
            'whatsapp_api_provider' => trim($_POST['whatsapp_api_provider'] ?? 'none'),
            'whatsapp_api_instance' => trim($_POST['whatsapp_api_instance'] ?? ''),
            'whatsapp_api_token'    => trim($_POST['whatsapp_api_token'] ?? '') ?: ($current['whatsapp_api_token'] ?? ''),
            'gemini_api_key'        => trim($_POST['gemini_api_key'] ?? '') ?: ($current['gemini_api_key'] ?? ''),
            'gemini_model'          => trim($_POST['gemini_model'] ?? 'gemini-2.5-flash'),
        ]);

        $_SESSION['flash_success'] = "Configuration WhatsApp automatique de Clara & IA Gemini enregistrée avec succès !";
        header('Location: index.php?space=back&controller=medecin&action=dashboard#config-clara');
        exit;
    }

    public function testClaraDispatch(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=back&controller=medecin&action=dashboard#config-clara');
            exit;
        }

        $testPhone = TunisiaHelper::normalizePhone($_POST['test_phone'] ?? '');
        $config    = $this->reclamationModel->getSecretaireConfig();

        if (!TunisiaHelper::isValidTunisianPhone($testPhone)) {
            $_SESSION['flash_error'] = "Saisissez un numéro WhatsApp tunisien valide à 8 chiffres (ex : 20123456) pour tester l'envoi automatique.";
            header('Location: index.php?space=back&controller=medecin&action=dashboard#config-clara');
            exit;
        }

        $res = ClaraMessenger::testDispatch($testPhone, $config);

        $this->reclamationModel->logDispatch([
            'rdv_id'    => 0,
            'praticien' => 'Test Back Office',
            'phone'     => $res['phone'],
            'patient'   => 'Admin Test',
            'wa_sent'   => $res['wa_sent'],
            'wa_msg'    => $res['wa_msg'],
        ]);

        $_SESSION['clara_test_result'] = $res;
        if ($res['wa_sent']) {
            $_SESSION['flash_success'] = htmlspecialchars($res['wa_msg']);
        } else {
            $_SESSION['flash_error'] = htmlspecialchars($res['wa_msg']);
        }

        header('Location: index.php?space=back&controller=medecin&action=dashboard#config-clara');
        exit;
    }

    public function updateReclamationStatus(int $id): void
    {
        $statut = $_POST['statut'] ?? 'en_cours';
        if ($this->reclamationModel->updateReclamationStatut($id, $statut)) {
            $_SESSION['flash_success'] = "Statut de la réclamation #{$id} mis à jour.";
        } else {
            $_SESSION['flash_error'] = "Impossible de mettre à jour la réclamation.";
        }
        header('Location: index.php?space=back&controller=medecin&action=dashboard#reclamations');
        exit;
    }

    private function validateMedecinInput(array $post): array
    {
        $errors      = [];
        $fieldErrors = [];

        $nom          = trim($post['nom'] ?? '');
        $prenom       = trim($post['prenom'] ?? '');
        $specialite   = trim($post['specialite'] ?? '');
        $localisation = trim($post['localisation'] ?? '');
        $adresse      = trim($post['adresse_cabinet'] ?? '');
        $latRaw       = trim($post['latitude'] ?? '');
        $lngRaw       = trim($post['longitude'] ?? '');
        $telephone    = TunisiaHelper::normalizePhone($post['telephone'] ?? '');
        $email        = trim($post['email'] ?? '');
        $photo        = trim($post['photo'] ?? '');
        $disponible   = isset($post['disponible']) ? (int) $post['disponible'] : 0;
        $tarif        = (float) ($post['tarif'] ?? 60);
        $instructions = trim($post['instructions_secretaire'] ?? '');

        $joursRaw      = isset($post['jours_dispo']) && is_array($post['jours_dispo']) ? $post['jours_dispo'] : [];
        $joursValid    = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
        $jours         = array_values(array_intersect($joursValid, $joursRaw));
        $joursDispoStr = !empty($jours) ? implode(',', $jours) : 'Lun,Mar,Mer,Jeu,Ven';

        $heureDebut = trim($post['heure_debut'] ?? '08:30');
        $heureFin   = trim($post['heure_fin'] ?? '17:30');
        if (strlen($heureDebut) === 5) $heureDebut .= ':00';
        if (strlen($heureFin) === 5) $heureFin .= ':00';

        $hd       = substr($heureDebut, 0, 5);
        $hf       = substr($heureFin, 0, 5);
        $horaires = implode(', ', $jours) . ' : ' . $hd . ' - ' . $hf;

        if (mb_strlen($nom) < 2 || mb_strlen($prenom) < 2) {
            $errors[] = "Le nom et le prénom du médecin doivent contenir au moins 2 caractères.";
            $fieldErrors['nom'] = "Nom et prénom requis.";
        }
        if (mb_strlen($specialite) < 2) {
            $errors[] = "La spécialité médicale est obligatoire.";
            $fieldErrors['specialite'] = "Spécialité requise.";
        }
        if (mb_strlen($localisation) < 2 || mb_strlen($adresse) < 4) {
            $errors[] = "La localisation (ville/zone) et l'adresse complète du cabinet sont obligatoires.";
            $fieldErrors['localisation'] = "Localisation et adresse requises.";
        }
        if (!TunisiaHelper::isValidTunisianPhone($telephone)) {
            $msg = "Le numéro de téléphone tunisien du médecin doit contenir exactement 8 chiffres (ex : 22334455).";
            $errors[] = $msg;
            $fieldErrors['telephone'] = $msg;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = "Adresse e-mail invalide (ex : docteur@medlink.tn).";
            $errors[] = $msg;
            $fieldErrors['email'] = $msg;
        }
        if ($hd >= $hf) {
            $msg = "L'heure de fin doit être postérieure à l'heure de début.";
            $errors[] = $msg;
            $fieldErrors['heure_fin'] = $msg;
        }
        if ($tarif <= 0) {
            $msg = "Le tarif de consultation doit être supérieur à 0 DT.";
            $errors[] = $msg;
            $fieldErrors['tarif'] = $msg;
        }

        // Auto-résolution GPS si non saisi sur la carte
        if ($latRaw === '' || $lngRaw === '') {
            [$latAuto, $lngAuto] = TunisiaHelper::resolveCoordinates($localisation);
            $latVal = $latAuto;
            $lngVal = $lngAuto;
        } else {
            $latVal = (float) $latRaw;
            $lngVal = (float) $lngRaw;
        }

        return [
            'errors'       => $errors,
            'field_errors' => $fieldErrors,
            'data'         => [
                'nom'                     => $nom,
                'prenom'                  => $prenom,
                'specialite'              => $specialite,
                'localisation'            => $localisation,
                'adresse_cabinet'         => $adresse,
                'latitude'                => $latVal,
                'longitude'               => $lngVal,
                'telephone'               => $telephone,
                'email'                   => $email,
                'photo'                   => $photo,
                'disponible'              => $disponible ? 1 : 0,
                'jours_dispo'             => $joursDispoStr,
                'heure_debut'             => $heureDebut,
                'heure_fin'               => $heureFin,
                'horaires'                => $horaires,
                'tarif'                   => $tarif,
                'instructions_secretaire' => $instructions,
            ],
        ];
    }

    private function handlePhotoUpload(string $field): ?string
    {
        if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $ext     = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowed, true)) {
            return null;
        }

        $uploadDir = __DIR__ . '/../../Views/assets/img/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = 'med_' . uniqid() . '.' . $ext;
        $target   = $uploadDir . '/' . $filename;

        if (move_uploaded_file($_FILES[$field]['tmp_name'], $target)) {
            return 'Views/assets/img/uploads/' . $filename;
        }

        return null;
    }
}
