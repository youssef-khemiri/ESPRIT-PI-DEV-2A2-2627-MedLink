<?php
/**
 * Point d'entrée unique du module Gestion des dons (MEDLink).
 *
 * Routes : ?page=<page>&action=<action>&id=<id>
 * Zone   : /public/ -> FrontOffice, /admin/ -> BackOffice (voir .htaccess)
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../views/shared/require_login.php';
medlink_require_login();
require_once __DIR__ . '/Models/Categorie.php';
require_once __DIR__ . '/Models/DonPhoto.php';
require_once __DIR__ . '/Models/DonHistorique.php';
require_once __DIR__ . '/Models/Notification.php';
require_once __DIR__ . '/Models/Don.php';
require_once __DIR__ . '/Models/DemandeDon.php';
require_once __DIR__ . '/Models/Reservation.php';
require_once __DIR__ . '/Models/Distribution.php';
require_once __DIR__ . '/Models/RendezVous.php';
require_once __DIR__ . '/Models/Messagerie.php';
require_once __DIR__ . '/Services/Mailer.php';

$zone   = ZONE;
$page   = $_GET['page'] ?? ($zone === 'front' ? 'accueil' : 'don');
$action = $_GET['action'] ?? 'index';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Protection Back Office si l'authentification centrale MEDLink est active avec un utilisateur non admin
if ($zone === 'back' && !AuthContext::isAuthenticated()) {
    header('Location: ' . SITE_URL . '/views/FrontOffice/login.php');
    exit;
}
if ($zone === 'back' && !AuthContext::isAdmin()) {
    http_response_code(403);
    echo '<h1>403 - Accès refusé</h1><p>Droits administrateur MEDLink requis.</p><a href="' . e(url('front', 'accueil')) . '">Retour au Front Office</a>';
    exit;
}

// Exécution automatique côté serveur des expirations 24h et rappels de rendez-vous
try {
    Reservation::ensureValidationColumn();
    Reservation::processLifecycle();
    RendezVous::processReminders();
} catch (Throwable $e) {
    // Tolérant si la BDD n'est pas encore initialisée
}

// Pages et actions autorisées pour chaque zone
$routes = [
    'front' => [
        'accueil'      => ['index'],
        'don'          => ['index', 'mesDons', 'show', 'create', 'update', 'delete', 'report'],
        'categorie'    => ['index', 'show'],
        'demande'      => ['index', 'mesDemandes', 'show', 'create', 'update', 'delete', 'propose', 'updateProposition', 'updateStatut', 'report'],
        'reservation'  => ['index', 'create', 'confirm', 'cancel'],
        'distribution' => ['create'],
        'rdv'          => ['index', 'book', 'addSlot', 'deleteSlot', 'updateStatut'],
        'messagerie'   => ['index', 'show', 'contactUser', 'contactAdmin', 'reply', 'updateStatut'],
        'notification' => ['index', 'markRead'],
        'chatbot'      => ['ask'],
    ],
    'back' => [
        'validation' => ['index', 'decide'],
        'don'        => ['index', 'show', 'edit', 'update', 'delete', 'distribute'],
        'categorie'  => ['index', 'create', 'update', 'delete'],
        'moderation' => ['index', 'decide'],
        'demande'    => ['index', 'updateStatut', 'delete'],
        'rdv'        => ['index', 'updateStatut'],
        'messagerie' => ['index', 'show', 'reply', 'updateStatut'],
        'chatbot'    => ['ask'],
    ],
];

// Fichier et classe de contrôleur associés à chaque page
$controllers = [
    'front' => [
        'accueil'      => ['Controllers/FrontOffice/AccueilController.php', 'FrontAccueilController'],
        'don'          => ['Controllers/FrontOffice/DonController.php', 'FrontDonController'],
        'categorie'    => ['Controllers/FrontOffice/CategorieController.php', 'FrontCategorieController'],
        'demande'      => ['Controllers/FrontOffice/DemandeController.php', 'FrontDemandeController'],
        'reservation'  => ['Controllers/FrontOffice/ReservationController.php', 'FrontReservationController'],
        'distribution' => ['Controllers/FrontOffice/DistributionController.php', 'FrontDistributionController'],
        'rdv'          => ['Controllers/FrontOffice/RendezVousController.php', 'FrontRendezVousController'],
        'messagerie'   => ['Controllers/FrontOffice/MessagerieController.php', 'FrontMessagerieController'],
        'notification' => ['Controllers/FrontOffice/NotificationController.php', 'FrontNotificationController'],
        'chatbot'      => ['Controllers/ChatbotController.php', 'ChatbotController'],
    ],
    'back' => [
        'validation' => ['Controllers/BackOffice/ValidationController.php', 'BackValidationController'],
        'don'        => ['Controllers/BackOffice/DonController.php', 'BackDonController'],
        'categorie'  => ['Controllers/BackOffice/CategorieController.php', 'BackCategorieController'],
        'moderation' => ['Controllers/BackOffice/ModerationController.php', 'BackModerationController'],
        'demande'    => ['Controllers/BackOffice/DemandeController.php', 'BackDemandeController'],
        'rdv'        => ['Controllers/BackOffice/RendezVousController.php', 'BackRendezVousController'],
        'messagerie' => ['Controllers/BackOffice/MessagerieController.php', 'BackMessagerieController'],
        'chatbot'    => ['Controllers/ChatbotController.php', 'ChatbotController'],
    ],
];

// Actions qui reçoivent l'identifiant de l'enregistrement
$actionsWithId = ['show', 'edit', 'update', 'delete', 'report', 'confirm', 'cancel', 'propose', 'updateStatut', 'decide', 'distribute'];

if (!isset($routes[$zone][$page]) || !in_array($action, $routes[$zone][$page], true)) {
    http_response_code(404);
    echo '<h1>404 - Page introuvable</h1><a href="' . e(url($zone, $zone === 'back' ? 'don' : 'accueil')) . '">Accueil</a>';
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
