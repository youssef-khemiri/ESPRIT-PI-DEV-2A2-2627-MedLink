<?php
/**
 * Gateway sécurisé du module Assistance - Back Office MEDLink.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../controllers/UserController.php';

// Sécurité : vérifier le rôle avant de charger le module.
$userController = new UserController();
$userController->requireAdmin();

// Charger les modèles et contrôleurs du module.
require_once __DIR__ . '/../../module_assistance/Controllers/Gateway/bootstrap.php';

$_GET['area'] = 'back';
unset($_GET['url']);

$entity = $_GET['entity'] ?? 'demande';
$action = $_GET['action'] ?? 'index';

$routes = [
    'demande' => [
        'controller' => 'BackDemandeController',
        'actions' => [
            'index', 'fiche',
            'show',
            'create',
            'update',
            'editStatus',
            'delete',
            'analyzeRdv',
            'assignIntervenant',
            'exportPdf',
            'exportExcel',
            'monthlyReport',
            'downloadReport',
            'messages',
            'replyMessage',
        ],
    ],

    'patient' => [
        'controller' => 'BackPatientController',
        'actions' => [
            'index', 'fiche',
            'show',
            'create',
            'update',
            'delete',
        ],
    ],

    'intervenant' => [
        'controller' => 'BackIntervenantController',
        'actions' => [
            'index',
            'create',
            'toggle',
            'delete',
            'addBusySlot',
            'removeBusySlot',
        ],
    ],

    'calendrier' => [
        'controller' => 'BackCalendrierController',
        'actions' => [
            'index',
            'create',
            'editStatus',
            'delete',
        ],
    ],
];

if (!isset($routes[$entity])) {
    http_response_code(404);
    exit('Page Back Office introuvable.');
}

$route = $routes[$entity];

if (!in_array($action, $route['actions'], true)) {
    http_response_code(404);
    exit('Action Back Office non autorisée.');
}

$controllerClass = $route['controller'];

if (!class_exists($controllerClass)) {
    http_response_code(500);
    exit('Contrôleur Back Office introuvable.');
}

$controller = new $controllerClass();

if (!method_exists($controller, $action)) {
    http_response_code(404);
    exit('Méthode Back Office introuvable.');
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$actionsWithId = ['fiche', 
    'show',
    'update',
    'editStatus',
    'delete',
    'analyzeRdv',
    'assignIntervenant',
    'messages',
    'replyMessage',
    'toggle',
    'removeBusySlot',
];

if (in_array($action, $actionsWithId, true)) {
    $controller->$action($id);
} else {
    $controller->$action();
}