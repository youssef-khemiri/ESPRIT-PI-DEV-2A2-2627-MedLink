<?php
/**
 * Point d'entrée et Routeur unique du module Rendez-vous (MEDLINK)
 */

session_start();

// ---------------------------------------------------------------------------
// Intégration avec le module gestions-utilisateur (page de login)
//   false : le Front Office s'affiche directement (pour tester le module seul)
//   true  : si personne n'est connecté, redirection vers la page de login
// ---------------------------------------------------------------------------
$REQUIRE_LOGIN = true;

$loginPath = 'Etudiant_1_Yasmine_Ben_Miled/views/FrontOffice/login.php';

// Le login du module utilisateurs enregistre $_SESSION['user_id']
$isLoggedIn = !empty($_SESSION['user_id']);

if ($REQUIRE_LOGIN && !$isLoggedIn && file_exists(__DIR__ . '/' . $loginPath)) {
    header('Location: ' . $loginPath);
    exit;
}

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
