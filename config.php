<?php
// Module URL when placed in htdocs/clinique-medicale-modules/module-nutrition
define('BASE_URL', '/clinique-medicale-modules/module-nutrition');

// Réglages privés (clé Gemini) : copiez config.local.example.php en config.local.php.
// À défaut, les variables d'environnement GEMINI_API_KEY / GEMINI_MODEL sont utilisées.
if (is_file(__DIR__ . '/config.local.php')) require_once __DIR__ . '/config.local.php';
if (!defined('GEMINI_API_KEY')) define('GEMINI_API_KEY', (string)(getenv('GEMINI_API_KEY') ?: ''));
if (!defined('GEMINI_MODEL')) define('GEMINI_MODEL', (string)(getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite'));

// Intégration avec le module Utilisateurs : renvoie le compte connecté du projet principal, ou null s'il n'y en a pas.
// À ADAPTER : lisez ici la session de votre projet (clés ci-dessous = hypothèses courantes). Tant que cette fonction
// renvoie null, la personne est reconnue par un cookie et peut saisir elle-même ses coordonnées.
function current_user(): ?array {
    $u = $_SESSION['utilisateur'] ?? $_SESSION['user'] ?? null;
    if (!is_array($u)) return null;
    $id = (int)($u['id_utilisateur'] ?? $u['id'] ?? 0);
    if ($id < 1) return null;
    return [
        'id' => $id,
        'nom' => $u['nom'] ?? null,
        'prenom' => $u['prenom'] ?? null,
        'email' => $u['email'] ?? null,
        'telephone' => $u['telephone'] ?? $u['tel'] ?? null,
    ];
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
    private string $db_name = 'nutrition_guide';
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
