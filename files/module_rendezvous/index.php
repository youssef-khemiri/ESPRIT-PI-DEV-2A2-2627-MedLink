
<?php
/**
 * Point d'entrée et Routeur unique du module Rendez-vous (MEDLINK)
 */

// Partage de la session avec le module Gestion Utilisateur
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_name('MEDLINKSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

require_once __DIR__ . '/config.php';

// Chargement des Services
require_once __DIR__ . '/Services/TunisiaHelper.php';
require_once __DIR__ . '/Services/ClaraMessenger.php';
require_once __DIR__ . '/Services/GeminiAssistant.php';
require_once __DIR__ . '/Services/AssistanceSync.php';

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

        case 'demande_module':
            $ctrl->receiveModuleDemande();
            break;

        case 'book':
            $ctrl->bookFromAssistance();
            break;

        default:
            $ctrl->index();
            break;
    }

    exit;
}

// MEDLINK_ADMIN_GATE
if ($space === 'back') {
    $currentUserId = (int) ($_SESSION['user_id'] ?? 0);
    if ($currentUserId <= 0) { header('Location: ../views/FrontOffice/login.php'); exit; }
    try {
        $authDb = new PDO('mysql:host=localhost;dbname=gestion_utilisateurs;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $authQuery = $authDb->prepare('SELECT type FROM users WHERE id = :id LIMIT 1');
        $authQuery->execute([':id' => $currentUserId]);
        $authUser = $authQuery->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { http_response_code(503); exit('Service authentification indisponible.'); }
    if (!$authUser || ($authUser['type'] ?? '') !== 'admin') { header('Location: ../views/FrontOffice/index.php'); exit; }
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
