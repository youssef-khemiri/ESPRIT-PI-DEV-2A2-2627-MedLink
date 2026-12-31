<?php
/**
 * Passerelle officielle MEDLink vers le module Assistance.
 * Réutilise la session et l'authentification du site principal.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../controllers/UserController.php';

// Vérifier que l'utilisateur est connecté à MEDLink.
$userController = new UserController();
if ($userController->currentUser() === null && ($_GET['action'] ?? '') === 'show') {
    $_SESSION['apres_connexion'] = (string) ($_SERVER['REQUEST_URI'] ?? '');
}
$user = $userController->requireLogin();

// Charger le module Assistance.
require_once __DIR__ . '/../../module_assistance/Controllers/Gateway/bootstrap.php';

// Forcer le Front Office : ne jamais faire confiance à un paramètre GET.
$_GET['area'] = 'front';
unset($_GET['url']);

// Valeurs de routage autorisées.
$entity = (string)($_GET['entity'] ?? 'home');
$action = (string)($_GET['action'] ?? 'index');
$id = (int)($_GET['id'] ?? 0);

$allowedEntities = [
    'home',
    'patient',
    'demande',
    'chat',
    'notification',
];

if (!in_array($entity, $allowedEntities, true)) {
    http_response_code(404);
    exit('Page Assistance introuvable.');
}

if ($entity === 'home') {
    require __DIR__ . '/../../module_assistance/Views/FrontOffice/home.php';
    exit;
}

if ($entity === 'patient') {
    $controller = new FrontPatientController();
} elseif ($entity === 'demande') {
    $controller = new FrontDemandeController();
} elseif ($entity === 'chat') {
    $controller = new FrontChatController();
} else {
    $controller = new FrontNotificationController();
}

if (!method_exists($controller, $action)) {
    http_response_code(404);
    exit('Action Assistance indisponible.');
}

// Vérifier que l'action demandée est publique pour le Front Office.
$allowedActions = [
    'patient' => ['index', 'fiche', 'show', 'create', 'update', 'delete'],
    'demande' => [
        'index', 'show', 'create', 'update', 'delete',
        'sendMessage', 'geocode', 'exportPdf', 'downloadReport', 'fiche'
    ],
    'chat' => ['index', 'ask'],
    'notification' => ['index', 'read', 'readAll', 'poll'],
];

if (!in_array($action, $allowedActions[$entity] ?? [], true)) {
    http_response_code(403);
    exit('Action non autorisée.');
}

$actionsWithId = [
    'fiche',
    'show',
    'update',
    'delete',
    'sendMessage',
    'read',
];

if (in_array($action, $actionsWithId, true)) {
    $controller->$action($id);
} else {
    $controller->$action();
}