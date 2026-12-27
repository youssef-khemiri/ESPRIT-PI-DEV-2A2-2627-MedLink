<?php
// Chemin web du module, calculé d'après son emplacement dans htdocs (ex. /clinique-medicale-modules/module-nutrition
// ou /MedLink/module-nutrition) : le module fonctionne donc dans n'importe quel dossier.
$nutDocRoot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$nutDir = str_replace('\\', '/', __DIR__);
$nutRel = ($nutDocRoot !== '' && stripos($nutDir, $nutDocRoot) === 0) ? substr($nutDir, strlen($nutDocRoot)) : '/clinique-medicale-modules/module-nutrition';
define('BASE_URL', implode('/', array_map('rawurlencode', explode('/', $nutRel))));
unset($nutDocRoot, $nutDir, $nutRel);

// Session partagée avec le projet Utilisateurs (même nom de cookie et même chemin) : une seule connexion pour tous les modules.
function nutrition_start_session(): void {
    if (session_status() !== PHP_SESSION_NONE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('MEDLINKSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    // Même règle que le projet Utilisateurs : déconnexion après 30 minutes d'inactivité.
    if (isset($_SESSION['user_id'], $_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = time();
}

// Projet Utilisateurs : détecté quand il est présent dans le dossier parent. Sans lui, le module reste autonome.
define('USERS_APP_URL', is_file(dirname(__DIR__) . '/controllers/UserController.php')
    ? rtrim(str_replace('\\', '/', dirname(BASE_URL)), '/') : null);

// Réglages privés (clé Gemini) : copiez config.local.example.php en config.local.php.
// À défaut, les variables d'environnement GEMINI_API_KEY / GEMINI_MODEL sont utilisées.
if (is_file(__DIR__ . '/config.local.php')) require_once __DIR__ . '/config.local.php';
if (!defined('GEMINI_API_KEY')) define('GEMINI_API_KEY', (string)(getenv('GEMINI_API_KEY') ?: ''));
if (!defined('GEMINI_MODEL')) define('GEMINI_MODEL', (string)(getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite'));
// Modèles de secours (séparés par des virgules), essayés quand le principal est saturé ou retiré.
if (!defined('GEMINI_FALLBACK_MODELS')) define('GEMINI_FALLBACK_MODELS', (string)(getenv('GEMINI_FALLBACK_MODELS') ?: 'gemini-3.6-flash,gemini-3.5-flash,gemini-3.8-flash,gemini-3.7-flash,gemini-flash-latest,gemini-3.1-flash-lite,gemini-flash-lite-latest'));

// Compte connecté via le projet Utilisateurs, ou null : la personne est alors un visiteur reconnu par son cookie.
function current_user(): ?array {
    static $user = false;
    if ($user !== false) return $user;
    $id = (int)($_SESSION['user_id'] ?? 0);
    if (USERS_APP_URL === null || $id <= 0) return $user = null;
    $st = (new Database())->connect()->prepare('SELECT id, last_name AS nom, first_name AS prenom, email, phone AS telephone, age, type, photo FROM users WHERE id = ?');
    $st->execute([$id]);
    return $user = ($st->fetch() ?: null);
}

// Échappement HTML court, utilisé dans les vues (appel : e($valeur))
function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Version d'un fichier de Views/assets (date de modification) : force le navigateur
// à recharger un CSS/JS modifié au lieu d'utiliser une ancienne copie en cache.
function asset_version(string $file): int {
    return (int)@filemtime(__DIR__ . '/Views/assets/' . $file);
}

// Connexion à la base de données (définie une seule fois pour tout le module)
class Database {
    private string $host = 'localhost';
    private string $db_name = 'gestion_utilisateurs';   // base unique : tables Nutrition + table users du projet Utilisateurs
    private string $username = 'root';
    private string $password = '';
    public function connect(): PDO {
        $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
        return new PDO($dsn, $this->username, $this->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}
