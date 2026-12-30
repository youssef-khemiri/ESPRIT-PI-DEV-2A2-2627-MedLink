<?php

define('MARKETPLACE_ENTRY', true);

/**
 * Front controller for the Marketplace module.
 *
 * Every request goes through this file. The route is built from three query
 * parameters:
 *
 *   ?page=<page>&action=<action>&id=<id>
 *
 * Each page + action maps to one single-action controller class inside
 * Controllers/Front Office/ or Controllers/Back Office/. Only the requested
 * controller file is loaded.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Views/Shared/functions.php';

$page = 'accueil';
if (isset($_GET['page']) && is_string($_GET['page'])) {
    $page = strtolower(trim($_GET['page'], '/'));
    if ($page === '') {
        $page = 'accueil';
    }
}

$action = 'index';
if (isset($_GET['action']) && is_string($_GET['action'])) {
    $action = strtolower(trim($_GET['action'], '/'));
    if ($action === '') {
        $action = 'index';
    }
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

/**
 * Route table.
 *
 *   page => [
 *       'office'     => 'front'|'back',
 *       'actions'    => [action_slug => ActionClassName],
 *       'id_actions' => [action_slug, ...],
 *   ]
 *
 * @var array<string, array{office: string, actions: array<string, string>, id_actions: array<int, string>}> $routes
 */
$routes = [
    // --- Front Office -----------------------------------------------------
    'accueil' => [
        'office' => 'front',
        'actions' => [
            'index' => 'ReadAccueil',
        ],
        'id_actions' => [],
    ],
    'produit' => [
        'office' => 'front',
        'actions' => [
            'index' => 'ReadProduit',
            'show'  => 'DetailsProduit',
        ],
        'id_actions' => ['show'],
    ],
    'vendre' => [
        'office' => 'front',
        'actions' => [
            'index' => 'ReadVendre',
        ],
        'id_actions' => [],
    ],
    'panier' => [
        'office' => 'front',
        'actions' => [
            'index'    => 'ReadPanier',
            'add'      => 'AddPanier',
            'update'   => 'UpdatePanier',
            'remove'   => 'RemovePanier',
            'clear'    => 'ClearPanier',
            'promo'    => 'PromoPanier',
            'checkout' => 'CheckoutPanier',
        ],
        'id_actions' => [],
    ],
    'commande' => [
        'office' => 'front',
        'actions' => [
            'index' => 'ReadCommande',
            'show'  => 'DetailsCommande',
        ],
        'id_actions' => ['show'],
    ],
    'avis' => [
        'office' => 'front',
        'actions' => [
            'create' => 'CreateAvis',
            'update' => 'UpdateAvis',
            'delete' => 'DeleteAvis',
        ],
        'id_actions' => ['update', 'delete'],
    ],
    'facture' => [
        'office' => 'front',
        'actions' => [
            'index' => 'ReadFacture',
            'show'  => 'DetailsFacture',
        ],
        'id_actions' => ['show'],
    ],
    'chatbot' => [
        'office' => 'front',
        'actions' => [
            'message' => 'SendMessage',
            'history' => 'HistoryMessage',
        ],
        'id_actions' => [],
    ],
    'update-message' => [
        'office' => 'front',
        'actions' => [
            'index' => 'UpdateMessage',
        ],
        'id_actions' => [],
    ],
    'delete-message' => [
        'office' => 'front',
        'actions' => [
            'index' => 'DeleteMessage',
        ],
        'id_actions' => [],
    ],
    'logout' => [
        'office' => 'front',
        'actions' => [
            'index' => 'Logout',
        ],
        'id_actions' => [],
    ],

    // --- Back Office (réservé au rôle admin) ------------------------------
    'dashboard' => [
        'office' => 'back',
        'actions' => [
            'index' => 'DashboardMarketplace',
        ],
        'id_actions' => [],
    ],
    'admin-produit' => [
        'office' => 'back',
        'actions' => [
            'index'  => 'ReadProduit',
            'create' => 'CreateProduit',
            'update' => 'UpdateProduit',
            'delete' => 'DeleteProduit',
        ],
        'id_actions' => ['update', 'delete'],
    ],
    'admin-publication' => [
        'office' => 'back',
        'actions' => [
            'index'   => 'ReadPublication',
            'publish' => 'PublishPublication',
            'refuse'  => 'RefusePublication',
            'delete'  => 'DeletePublication',
        ],
        'id_actions' => ['publish', 'refuse', 'delete'],
    ],
    'admin-commande' => [
        'office' => 'back',
        'actions' => [
            'index'  => 'ReadCommande',
            'show'   => 'DetailsCommande',
            'update' => 'UpdateCommande',
            'delete' => 'DeleteCommande',
        ],
        'id_actions' => ['show', 'update', 'delete'],
    ],
    'admin-avis' => [
        'office' => 'back',
        'actions' => [
            'index'  => 'ReadAvis',
            'delete' => 'DeleteAvis',
        ],
        'id_actions' => ['delete'],
    ],
    'admin-facture' => [
        'office' => 'back',
        'actions' => [
            'index'      => 'ReadFacture',
            'show'       => 'DetailsFacture',
            'regenerate' => 'RegenerateFacture',
        ],
        'id_actions' => ['show', 'regenerate'],
    ],
];

if (!isset($routes[$page]) || !isset($routes[$page]['actions'][$action])) {
    http_response_code(404);
    echo 'Page introuvable';
    exit;
}

$office = $routes[$page]['office'];
if (!defined('MARKETPLACE_OFFICE')) {
    define('MARKETPLACE_OFFICE', $office);
}

$isPublicCatalogue = $office === 'front'
    && defined('MARKETPLACE_FRONT_REQUIRES_LOGIN')
    && !MARKETPLACE_FRONT_REQUIRES_LOGIN
    && (
        ($page === 'accueil' && $action === 'index')
        || ($page === 'produit' && in_array($action, ['index', 'show'], true))
    );

if (!$isPublicCatalogue) {
    if (marketplace_current_user_id() === null) {
        if (in_array($page, ['chatbot', 'update-message', 'delete-message'], true)) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo '{"error":"Connexion requise."}';
            exit;
        }

        $loginUrl = defined('MARKETPLACE_LOGIN_URL') ? MARKETPLACE_LOGIN_URL : '/login.php';
        header('Location: ' . $loginUrl);
        exit;
    }

    if ($office === 'back' && !marketplace_is_admin()) {
        http_response_code(403);
        echo 'Accès refusé';
        exit;
    }
}

$controllerName = $routes[$page]['actions'][$action];
$officeDir = $office === 'back' ? 'Back Office' : 'Front Office';
$controllerFile = __DIR__ . '/Controllers/' . $officeDir . '/' . $controllerName . '.php';

if (!is_file($controllerFile)) {
    http_response_code(404);
    echo 'Page introuvable';
    exit;
}

require_once $controllerFile;

$controller = new $controllerName();

if (in_array($action, $routes[$page]['id_actions'], true)) {
    $controller->run($id);
} else {
    $controller->run();
}
