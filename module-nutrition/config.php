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
}

// Projet Utilisateurs (connexion, profil) : détecté automatiquement quand ses dossiers views/ et controllers/ sont
// dans le dossier parent du module. Sans lui, le module fonctionne seul avec des visiteurs anonymes.
define('USERS_APP_URL', (is_file(dirname(__DIR__) . '/views/FrontOffice/login.php') && is_file(dirname(__DIR__) . '/controllers/UserController.php'))
    ? rtrim(str_replace('\\', '/', dirname(BASE_URL)), '/') : '');

// Gabarits COMMUNS au projet Utilisateurs et au module (barre latérale du Front Office et du Back Office).
// Projet assemblé : dossier views/ à côté du module ; dépôt GitHub : dossier Etudiant_* qui contient le fichier.
function shared_ui(string $rel): array {
    $root = dirname(__DIR__);
    if (USERS_APP_URL !== '' && is_file($root . '/views/' . $rel)) return [$root . '/views/' . $rel, USERS_APP_URL . '/views/assets'];
    foreach (glob($root . '/Etudiant_*/views/' . $rel) ?: [] as $f) {
        $f = str_replace('\\', '/', $f);
        $folder = basename(substr($f, 0, strlen($f) - strlen('/views/' . $rel)));
        return [$f, rtrim(str_replace('\\', '/', dirname(BASE_URL)), '/') . '/' . rawurlencode($folder) . '/views/assets'];
    }
    return ['', ''];
}
[$sbFile, $sbAssets] = shared_ui('FrontOffice/_sidebar.php');
define('SIDEBAR_FILE', $sbFile);
define('SIDEBAR_ASSETS', $sbAssets);
[$boFile, $boAssets] = shared_ui('BackOffice/_sidebar.php');
define('BO_SIDEBAR_FILE', $boFile);
define('BO_SIDEBAR_ASSETS', $boAssets);

// Réglages privés (clé Gemini) : copiez config.local.example.php en config.local.php.
// À défaut, les variables d'environnement GEMINI_API_KEY / GEMINI_MODEL sont utilisées.
if (is_file(__DIR__ . '/config.local.php')) require_once __DIR__ . '/config.local.php';
if (!defined('GEMINI_API_KEY')) define('GEMINI_API_KEY', (string)(getenv('GEMINI_API_KEY') ?: ''));
if (!defined('GEMINI_MODEL')) define('GEMINI_MODEL', (string)(getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite'));

// Intégration avec le projet Utilisateurs : renvoie le compte connecté, ou null si personne n'est connecté.
// La connexion met l'identifiant dans $_SESSION['user_id'] (session partagée) ; les coordonnées sont lues dans la table
// `users` de la même base gestion_utilisateurs (lecture seule). Tant qu'elle renvoie null, la personne reste un visiteur anonyme.
function current_user(): ?array {
    static $cache = [];
    $id = (int)($_SESSION['user_id'] ?? 0);
    if ($id < 1) return null;
    if (array_key_exists($id, $cache)) return $cache[$id];
    $cache[$id] = null;
    try {
        $pdo = (new Database())->connect();   // même base que le reste du module
        $s = $pdo->prepare('SELECT id, first_name, last_name, email, age, phone, type, photo FROM users WHERE id = ?');
        $s->execute([$id]);
        if ($r = $s->fetch()) {
            $cache[$id] = [
                'id' => (int)$r['id'],
                'nom' => $r['last_name'],
                'prenom' => $r['first_name'],
                'email' => $r['email'],
                'telephone' => $r['phone'],
                'age' => (int)$r['age'],
                'type' => $r['type'],   // normal | admin
                'photo' => $r['photo'] ?? null,
            ];
        }
    } catch (Throwable $e) {
        error_log('[nutrition] compte utilisateur indisponible : ' . $e->getMessage());
    }
    return $cache[$id];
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
