<?php
// Routeur du module Nutrition
require_once __DIR__ . '/config.php';

// Chargement automatique : Controllers\BackOffice\AdviceController => Controllers/BackOffice/AdviceController.php
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) require_once $file;
});

use Controllers\BackOffice\AdviceController;
use Controllers\BackOffice\BilanController;
use Controllers\BackOffice\DashboardController;
use Controllers\BackOffice\HealthConditionController as AdminHealthConditionController;
use Controllers\BackOffice\RecipeController as AdminRecipeController;
use Controllers\FrontOffice\ChatController;
use Controllers\FrontOffice\GoalController;
use Controllers\FrontOffice\HealthConditionController;
use Controllers\FrontOffice\JournalController;
use Models\ChatBot;
use Models\GeminiClient;
use Models\GoalAdvisor;
use Models\Advice;
use Models\HealthCondition;
use Models\Journal;
use Models\Bilan;
use Models\Recipe;
use Models\Stats;

nutrition_start_session();
require_once __DIR__ . '/../views/shared/require_login.php';
medlink_require_login();

$db = (new Database())->connect();
$advice = new Advice($db);
$conditions = new HealthCondition($db);

$recipes = new Recipe($db);
$journal = new Journal($db);
$bilans = new Bilan($db, $journal);

// Données du module propres à chaque personne. Le cookie « visiteur » est commun à tous les comptes d'un navigateur :
// quand un AUTRE compte se connecte, on oublie ce que le précédent avait en session (états choisis, questionnaire, assistant).
$owner = $journal->userId() ?? 0;
$prevOwner = (int)($_SESSION['nutrition_owner'] ?? 0);
if ($prevOwner !== 0 && $prevOwner !== $owner) {
    foreach (['front_selected_health_ids', 'goal_blank', 'goal_form', 'goal_errors', 'chat_history', 'chat_last_state_id', 'nutrition_states_restored', 'nutrition_anon_writer'] as $k) unset($_SESSION[$k]);
}
$_SESSION['nutrition_owner'] = $owner;
if ($owner) {
    $bilans->claim();   // ce qu'il a enregistré sans être connecté, juste avant de se connecter
    // À la connexion, la personne retrouve les états de santé de son dernier bilan (une fois par session).
    if (empty($_SESSION['nutrition_states_restored'])) {
        $_SESSION['nutrition_states_restored'] = true;
        if (empty($_SESSION['front_selected_health_ids'])) $_SESSION['front_selected_health_ids'] = $bilans->lastStateIds();
    }
}
$front = new HealthConditionController($advice, $conditions, $recipes, $journal);
$journalCtl = new JournalController($journal, $recipes);
$gemini = new GeminiClient(GEMINI_API_KEY, GEMINI_MODEL, 15, explode(',', GEMINI_FALLBACK_MODELS));
$chat = new ChatController(new ChatBot($advice, $conditions, $gemini));
$goal = new GoalController($conditions, $recipes, $journal, $bilans, new GoalAdvisor($gemini));
$adminHealth = new AdminHealthConditionController($conditions, $advice);
$adminAdvice = new AdviceController($advice, $conditions);
$adminRecipes = new AdminRecipeController($recipes, $conditions);
$stats = new Stats($db);
$dashboard = new DashboardController($advice, $conditions, $stats);
$adminBilans = new BilanController($stats);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = rtrim(BASE_URL, '/');
$path = '/' . ltrim(substr($path, strlen($base)), '/');
$method = $_SERVER['REQUEST_METHOD'];
// Back Office réservé aux administrateurs quand le projet Utilisateurs est présent.
if (USERS_APP_URL !== null && ($path === '/admin' || str_starts_with($path, '/admin/'))) {
    $me = current_user();
    if (($me['type'] ?? '') !== 'admin') {
        header('Location: ' . USERS_APP_URL . '/views/FrontOffice/' . ($me ? 'index.php' : 'login.php'));
        exit;
    }
}
// Compteurs et notifications du Back Office (cloche = nouveaux bilans « objectif poids » depuis la dernière consultation).
if (str_starts_with($path, '/admin')) {
    $seenCookie = 'nutrition_admin_bilans_vu';
    $newBilans = ['count' => 0, 'items' => []];
    if ($path === '/admin/bilans' && $method === 'GET') {
        // La page des bilans est ouverte : tout est marqué comme lu.
        setcookie($seenCookie, (string)$stats->lastBilanId(), ['expires' => time() + 31536000, 'path' => $base !== '' ? $base : '/', 'samesite' => 'Lax']);
    } else {
        $newBilans = $stats->bilansSince((int)($_COOKIE[$seenCookie] ?? 0));
    }
    $GLOBALS['adminCounts'] = ['health' => count($conditions->all()), 'advice' => count($advice->all()), 'recipes' => $recipes->count(), 'bilans' => $stats->bilans(), 'new' => $newBilans];
}

// Front Office
if ($path === '/' && $method === 'GET') $front->index();
elseif ($path === '/health/store' && $method === 'POST') $front->create();
elseif ($path === '/health/edit' && $method === 'GET') $front->edit();
elseif ($path === '/health/update' && $method === 'POST') $front->update();
elseif ($path === '/health/delete' && $method === 'POST') $front->delete();
// Front Office : journal alimentaire
elseif ($path === "/journal/add" && $method === "POST") $journalCtl->add();
elseif ($path === "/journal/delete" && $method === "POST") $journalCtl->remove();
// Front Office : objectif de poids (questionnaire, besoins, analyse IA)
elseif ($path === '/objectif' && $method === 'GET') $goal->show();
elseif ($path === '/demandes' && $method === 'GET') $goal->requests();
elseif ($path === '/objectif/sauvegarder' && $method === 'POST') $goal->save();
elseif ($path === '/objectif/analyser' && $method === 'POST') $goal->analyse();
elseif ($path === '/objectif/refaire' && $method === 'POST') $goal->redo();
elseif ($path === '/objectif/effacer' && $method === 'POST') $goal->reset();
// Front Office : assistant (JSON)
elseif ($path === '/chat' && $method === 'POST') $chat->message();
// Back Office : tableau de bord
elseif (($path === '/admin' || $path === '/admin/dashboard') && $method === 'GET') $dashboard->index();
// Back Office : états de santé
elseif ($path === '/admin/health' && $method === 'GET') $adminHealth->index();
elseif ($path === '/admin/health/create' && $method === 'GET') $adminHealth->create();
elseif ($path === '/admin/health/store' && $method === 'POST') $adminHealth->store();
elseif ($path === '/admin/health/edit' && $method === 'GET') $adminHealth->edit();
elseif ($path === '/admin/health/update' && $method === 'POST') $adminHealth->update();
elseif ($path === '/admin/health/delete' && $method === 'POST') $adminHealth->delete();
// Back Office : bilans « objectif poids »
elseif ($path === '/admin/bilans' && $method === 'GET') $adminBilans->index();
elseif ($path === '/admin/bilans/delete' && $method === 'POST') $adminBilans->delete();
// Back Office : conseils
elseif ($path === '/admin/advice' && $method === 'GET') $adminAdvice->index();
elseif ($path === '/admin/advice/create' && $method === 'GET') $adminAdvice->create();
elseif ($path === '/admin/advice/store' && $method === 'POST') $adminAdvice->store();
elseif ($path === '/admin/advice/edit' && $method === 'GET') $adminAdvice->edit();
elseif ($path === '/admin/advice/update' && $method === 'POST') $adminAdvice->update();
elseif ($path === '/admin/advice/delete' && $method === 'POST') $adminAdvice->delete();
// Back Office : recettes (repas, ingrédients et étapes)
elseif ($path === '/admin/recipes' && $method === 'GET') $adminRecipes->index();
elseif ($path === '/admin/recipes/create' && $method === 'GET') $adminRecipes->create();
elseif ($path === '/admin/recipes/store' && $method === 'POST') $adminRecipes->store();
elseif ($path === '/admin/recipes/edit' && $method === 'GET') $adminRecipes->edit();
elseif ($path === '/admin/recipes/update' && $method === 'POST') $adminRecipes->update();
elseif ($path === '/admin/recipes/delete' && $method === 'POST') $adminRecipes->delete();
else { http_response_code(404); echo 'Page introuvable'; }
