<?php
/**
 * Point d'entrée unique du module Gestion des dons.
 *
 * Routes : ?page=<page>&action=<action>&id=<id>
 * Zone   : /public/ -> FrontOffice, /admin/ -> BackOffice (voir .htaccess)
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Models/Categorie.php';
require_once __DIR__ . '/Models/DonPhoto.php';
require_once __DIR__ . '/Models/Notification.php';
require_once __DIR__ . '/Models/Don.php';
require_once __DIR__ . '/Services/Mailer.php';

$zone   = ZONE;
$page   = $_GET['page'] ?? ($zone === 'front' ? 'accueil' : 'don');
$action = $_GET['action'] ?? 'index';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Pages et actions autorisées pour chaque zone
$routes = [
    'front' => [
        'accueil'      => ['index'],
        'don'          => ['index', 'create', 'update', 'delete'],
        'categorie'    => ['index', 'show'],
        'notification' => ['markRead'],
        'chatbot'      => ['ask'],
    ],
    'back' => [
        'don'       => ['index', 'edit', 'update', 'delete'],
        'categorie' => ['index', 'create', 'update', 'delete'],
        'chatbot'   => ['ask'],
    ],
];

// Fichier et classe de contrôleur associés à chaque page
$controllers = [
    'front' => [
        'accueil'      => ['Controllers/FrontOffice/AccueilController.php', 'FrontAccueilController'],
        'don'          => ['Controllers/FrontOffice/DonController.php', 'FrontDonController'],
        'categorie'    => ['Controllers/FrontOffice/CategorieController.php', 'FrontCategorieController'],
        'notification' => ['Controllers/FrontOffice/NotificationController.php', 'FrontNotificationController'],
        'chatbot'      => ['Controllers/ChatbotController.php', 'ChatbotController'],
    ],
    'back' => [
        'don'       => ['Controllers/BackOffice/DonController.php', 'BackDonController'],
        'categorie' => ['Controllers/BackOffice/CategorieController.php', 'BackCategorieController'],
        'chatbot'   => ['Controllers/ChatbotController.php', 'ChatbotController'],
    ],
];

// Actions qui reçoivent l'identifiant de l'enregistrement
$actionsWithId = ['show', 'edit', 'update', 'delete'];

if (!isset($routes[$zone][$page]) || !in_array($action, $routes[$zone][$page], true)) {
    http_response_code(404);
    echo '<h1>404 - Page introuvable</h1><a href="' . e(BASE_URL . '/index.php') . '">Accueil</a>';
    exit;
}

[$controllerFile, $controllerClass] = $controllers[$zone][$page];

try {
    require_once __DIR__ . '/' . $controllerFile;

    $controller = new $controllerClass();

    if (in_array($action, $actionsWithId, true)) {
        $controller->$action($id ?? 0);
    } else {
        $controller->$action();
    }
} catch (PDOException $ex) {
    http_response_code(500);
    echo '<h1>Erreur base de données</h1><pre>' . e($ex->getMessage()) . '</pre>';
}
