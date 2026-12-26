<?php

namespace BackOffice;

use RoleMedical;
use TunisiaHelper;

class RoleMedicalController
{
    private RoleMedical $roleModel;

    public function __construct()
    {
        $this->roleModel = new RoleMedical();
    }

    public function index(): void
    {
        $roles    = $this->roleModel->getAll();
        $editRole = null;

        if (isset($_GET['edit_id'])) {
            $editRole = $this->roleModel->getById((int) $_GET['edit_id']);
            if ($editRole) {
                $editRole['telephone'] = TunisiaHelper::normalizePhone($editRole['telephone']);
            }
        }

        $activeSide = 'roles';
        $pageTitle  = 'Back Office — Rôles Médicaux';

        require __DIR__ . '/../../Views/BackOffice/role_medical/index.php';
    }

    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=back&controller=role_medical&action=index');
            exit;
        }

        $validation = $this->validateRoleInput($_POST);
        if (!empty($validation['errors'])) {
            $_SESSION['flash_error']  = implode('<br>', $validation['errors']);
            $_SESSION['field_errors'] = $validation['field_errors'];
            $_SESSION['old_input']    = $_POST;
            header('Location: index.php?space=back&controller=role_medical&action=index');
            exit;
        }

        $data = $validation['data'];
        $uploadedPhoto = $this->handlePhotoUpload('photo_file');
        if ($uploadedPhoto !== null) {
            $data['photo'] = $uploadedPhoto;
        }

        $this->roleModel->create($data);
        $_SESSION['flash_success'] = "{$data['role_type']} {$data['prenom']} {$data['nom']} ajouté(e) avec succès !";

        header('Location: index.php?space=back&controller=role_medical&action=index');
        exit;
    }

    public function update(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?space=back&controller=role_medical&action=index');
            exit;
        }

        $existing = $this->roleModel->getById($id);
        if (!$existing) {
            $_SESSION['flash_error'] = "Rôle médical introuvable.";
            header('Location: index.php?space=back&controller=role_medical&action=index');
            exit;
        }

        $validation = $this->validateRoleInput($_POST);
        if (!empty($validation['errors'])) {
            $_SESSION['flash_error']  = implode('<br>', $validation['errors']);
            $_SESSION['field_errors'] = $validation['field_errors'];
            $_SESSION['old_input']    = $_POST;
            header('Location: index.php?space=back&controller=role_medical&action=index&edit_id=' . $id);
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

        $this->roleModel->update($id, $data);
        $_SESSION['flash_success'] = "Fiche {$data['role_type']} mise à jour avec succès.";

        header('Location: index.php?space=back&controller=role_medical&action=index');
        exit;
    }

    public function delete(int $id): void
    {
        $existing = $this->roleModel->getById($id);
        if (!$existing) {
            $_SESSION['flash_error'] = "Rôle médical introuvable.";
        } else {
            $this->roleModel->delete($id);
            $_SESSION['flash_success'] = "Rôle médical supprimé avec succès.";
        }

        header('Location: index.php?space=back&controller=role_medical&action=index');
        exit;
    }

    public function toggleDispo(int $id): void
    {
        $existing = $this->roleModel->getById($id);
        if (!$existing) {
            $_SESSION['flash_error'] = "Rôle médical introuvable.";
        } else {
            $this->roleModel->toggleDisponibilite($id);
            $newState = ((int) $existing['disponible'] === 1) ? 'Indisponible' : 'Disponible';
            $_SESSION['flash_success'] = "Statut de {$existing['prenom']} {$existing['nom']} passé à : {$newState}.";
        }

        header('Location: index.php?space=back&controller=role_medical&action=index');
        exit;
    }

    private function validateRoleInput(array $post): array
    {
        $errors      = [];
        $fieldErrors = [];

        $nom          = trim($post['nom'] ?? '');
        $prenom       = trim($post['prenom'] ?? '');
        $roleType     = trim($post['role_type'] ?? '');
        $service      = trim($post['service'] ?? '');
        $localisation = trim($post['localisation'] ?? '');
        $adresse      = trim($post['adresse'] ?? '');
        $latRaw       = trim($post['latitude'] ?? '');
        $lngRaw       = trim($post['longitude'] ?? '');
        $telephone    = TunisiaHelper::normalizePhone($post['telephone'] ?? '');
        $email        = trim($post['email'] ?? '');
        $photo        = trim($post['photo'] ?? '');
        $disponible   = isset($post['disponible']) ? (int) $post['disponible'] : 0;
        $tarif        = (float) ($post['tarif'] ?? 35);
        $instructions = trim($post['instructions_secretaire'] ?? '');

        $joursRaw      = isset($post['jours_dispo']) && is_array($post['jours_dispo']) ? $post['jours_dispo'] : [];
        $joursValid    = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
        $jours         = array_values(array_intersect($joursValid, $joursRaw));
        $joursDispoStr = !empty($jours) ? implode(',', $jours) : 'Lun,Mar,Mer,Jeu,Ven,Sam';

        $heureDebut = trim($post['heure_debut'] ?? '08:00');
        $heureFin   = trim($post['heure_fin'] ?? '19:00');
        if (strlen($heureDebut) === 5) $heureDebut .= ':00';
        if (strlen($heureFin) === 5) $heureFin .= ':00';

        $hd       = substr($heureDebut, 0, 5);
        $hf       = substr($heureFin, 0, 5);
        $horaires = implode(', ', $jours) . ' : ' . $hd . ' - ' . $hf;

        if (mb_strlen($nom) < 2 || mb_strlen($prenom) < 2) {
            $errors[] = "Le nom et le prénom doivent contenir au moins 2 caractères.";
            $fieldErrors['nom'] = "Nom et prénom requis.";
        }
        if (!in_array($roleType, RoleMedical::ROLES_AUTORISES, true)) {
            $errors[] = "Veuillez choisir un rôle valide (Infirmier, Aide-soignant, Sage-femme, Psychologue ou Nutritionniste).";
            $fieldErrors['role_type'] = "Rôle invalide.";
        }
        if (mb_strlen($service) < 3) {
            $errors[] = "Le service ou domaine d'intervention est obligatoire.";
            $fieldErrors['service'] = "Service requis.";
        }
        if (mb_strlen($localisation) < 2 || mb_strlen($adresse) < 4) {
            $errors[] = "La localisation et l'adresse complète sont obligatoires.";
            $fieldErrors['localisation'] = "Localisation et adresse requises.";
        }
        if (!TunisiaHelper::isValidTunisianPhone($telephone)) {
            $msg = "Le numéro de téléphone tunisien doit contenir exactement 8 chiffres (ex : 55112233).";
            $errors[] = $msg;
            $fieldErrors['telephone'] = $msg;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = "Adresse e-mail invalide (ex : praticien@medlink.tn).";
            $errors[] = $msg;
            $fieldErrors['email'] = $msg;
        }
        if ($hd >= $hf) {
            $msg = "L'heure de fin doit être postérieure à l'heure de début.";
            $errors[] = $msg;
            $fieldErrors['heure_fin'] = $msg;
        }
        if ($tarif <= 0) {
            $msg = "Le tarif doit être supérieur à 0 DT.";
            $errors[] = $msg;
            $fieldErrors['tarif'] = $msg;
        }

        if ($latRaw === '' || $lngRaw === '') {
            [$latAuto, $lngAuto] = TunisiaHelper::resolveCoordinates($localisation, null, null, 3);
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
                'role_type'               => $roleType,
                'service'                 => $service,
                'localisation'            => $localisation,
                'adresse'                 => $adresse,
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

        $filename = 'role_' . uniqid() . '.' . $ext;
        $target   = $uploadDir . '/' . $filename;

        if (move_uploaded_file($_FILES[$field]['tmp_name'], $target)) {
            return 'Views/assets/img/uploads/' . $filename;
        }

        return null;
    }
}
