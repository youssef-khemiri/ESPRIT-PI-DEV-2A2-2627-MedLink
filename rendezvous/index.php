<?php
/**
 * Point d'entrée et Routeur unique du module Rendez-vous (MEDLINK)
 */

// config.php ouvre la session commune (MEDLINKSESSID) avec le projet Utilisateurs
require_once __DIR__ . '/config.php';

// Chargement des Services
require_once __DIR__ . '/Services/TunisiaHelper.php';
require_once __DIR__ . '/Services/ClaraMessenger.php';
require_once __DIR__ . '/Services/GeminiAssistant.php';

// Chargement des Modèles
require_once __DIR__ . '/Models/Medecin.php';
require_once __DIR__ . '/Models/RoleMedical.php';
require_once __DIR__ . '/Models/Consultation.php';
require_once __DIR__ . '/Models/Reclamation.php';

// Chargement des Contrôleurs Front Office & Back Office
require_once __DIR__ . '/Controllers/FrontOffice/ConsultationController.php';
require_once __DIR__ . '/Controllers/BackOffice/MedecinController.php';
require_once __DIR__ . '/Controllers/BackOffice/RoleMedicalController.php';
require_once __DIR__ . '/Controllers/BackOffice/ConsultationController.php';

$space      = $_GET['space']      ?? 'front';
$controller = $_GET['controller'] ?? ($space === 'back' ? 'medecin' : 'consultation');
$action     = $_GET['action']     ?? ($space === 'back' && $controller === 'medecin' ? 'dashboard' : 'index');
$id         = isset($_GET['id']) ? (int) $_GET['id'] : null;

// ---- Contrôle d'accès (projet Utilisateurs) ----
// Front Office : compte connecté obligatoire. Back Office : administrateurs uniquement.
if ($space === 'back') {
    require_admin();
} else {
    require_login();
}

// ---- Actions qui modifient des données : POST + jeton CSRF obligatoires ----
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$postOnly = [
    'front'        => ['create', 'update', 'delete', 'ai_reclamation'],
    'medecin'      => ['create', 'update', 'delete', 'toggle_dispo', 'save_instructions', 'test_clara_dispatch', 'update_reclamation'],
    'role_medical' => ['create', 'update', 'delete', 'toggle_dispo'],
    'consultation' => ['update_statut'],
];
$postKey   = $space === 'back' ? $controller : 'front';
$needsPost = in_array($action, $postOnly[$postKey] ?? [], true);

if ($isPost && !csrf_valid()) {
    if ($action === 'ai_chat' || $action === 'ai_reclamation') {
        header('Content-Type: application/json; charset=utf-8', true, 403);
        echo json_encode(['ok' => false, 'error' => 'Session expirée : rechargez la page.']);
        exit;
    }
    $_SESSION['flash_error'] = "Session expirée ou formulaire invalide : veuillez réessayer.";
    header('Location: ' . ($space === 'back'
        ? 'index.php?space=back&controller=' . rawurlencode($controller) . '&action=index'
        : 'index.php?space=front&controller=consultation&action=index'));
    exit;
}
if ($needsPost && !$isPost) {
    // Suppression, changement de disponibilité... jamais par un simple lien
    $_SESSION['flash_error'] = "Action refusée : elle doit être confirmée depuis son bouton.";
    header('Location: ' . ($space === 'back'
        ? 'index.php?space=back&controller=' . rawurlencode($controller) . '&action=index'
        : 'index.php?space=front&controller=consultation&action=index'));
    exit;
}

// Routage Front Office
if ($space === 'front') {
    $ctrl = new FrontOffice\ConsultationController();

    switch ($action) {
        case 'index':
            $ctrl->index();
            break;
        case 'details':
        case 'show':
            $ctrl->show($id ?? 0);
            break;
        case 'form':
            $ctrl->form();
            break;
        case 'create':
            $ctrl->create();
            break;
        case 'edit':
            $ctrl->edit($id ?? 0);
            break;
        case 'update':
            $ctrl->update($id ?? 0);
            break;
        case 'delete':
            $ctrl->delete($id ?? 0);
            break;
        case 'reclamation':
            $ctrl->submitReclamation();
            break;
        case 'ai_chat':
            $ctrl->aiChatAjax();
            break;
        case 'ai_reclamation':
            $ctrl->submitReclamationAjax();
            break;
        case 'slots_ajax':
            $ctrl->slotsAjax();
            break;
        default:
            $ctrl->index();
            break;
    }
    exit;
}

// Routage Back Office
if ($space === 'back') {
    switch ($controller) {
        case 'medecin':
            $ctrl = new BackOffice\MedecinController();
            switch ($action) {
                case 'dashboard':
                    $ctrl->dashboard();
                    break;
                case 'index':
                    $ctrl->index();
                    break;
                case 'create':
                    $ctrl->create();
                    break;
                case 'update':
                    $ctrl->update($id ?? 0);
                    break;
                case 'delete':
                    $ctrl->delete($id ?? 0);
                    break;
                case 'toggle_dispo':
                    $ctrl->toggleDispo($id ?? 0);
                    break;
                case 'save_instructions':
                    $ctrl->saveSecretaireConfig();
                    break;
                case 'test_clara_dispatch':
                    $ctrl->testClaraDispatch();
                    break;
                case 'update_reclamation':
                    $ctrl->updateReclamationStatus($id ?? 0);
                    break;
                default:
                    $ctrl->dashboard();
                    break;
            }
            break;

        case 'role_medical':
            $ctrl = new BackOffice\RoleMedicalController();
            switch ($action) {
                case 'index':
                    $ctrl->index();
                    break;
                case 'create':
                    $ctrl->create();
                    break;
                case 'update':
                    $ctrl->update($id ?? 0);
                    break;
                case 'delete':
                    $ctrl->delete($id ?? 0);
                    break;
                case 'toggle_dispo':
                    $ctrl->toggleDispo($id ?? 0);
                    break;
                default:
                    $ctrl->index();
                    break;
            }
            break;

        case 'consultation':
            $ctrl = new BackOffice\ConsultationController();
            switch ($action) {
                case 'update_statut':
                    $ctrl->updateStatut($id ?? 0);
                    break;
                default:
                    $ctrl->index();
                    break;
            }
            break;

        default:
            $ctrl = new BackOffice\MedecinController();
            $ctrl->dashboard();
            break;
    }
    exit;
}

$ctrl = new FrontOffice\ConsultationController();
$ctrl->index();
