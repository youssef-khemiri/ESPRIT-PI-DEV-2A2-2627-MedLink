<?php
/**
 * Configuration du module Gestion des dons (Medlink).
 *
 * Contient la connexion PDO (définie une seule fois) et les helpers partagés
 * par les contrôleurs et les vues.
 */

if (session_status() === PHP_SESSION_NONE) {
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

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'gestion_utilisateurs');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

// ===== Configuration Email / SMTP (notifications automatiques) =====
if (!defined('MAIL_HOST'))       define('MAIL_HOST', 'smtp.gmail.com');
if (!defined('MAIL_PORT'))       define('MAIL_PORT', 587);
if (!defined('MAIL_ENCRYPTION')) define('MAIL_ENCRYPTION', 'tls');
if (!defined('MAIL_USER'))       define('MAIL_USER', 'medlink2026.contact@gmail.com');
if (!defined('MAIL_PASS'))       define('MAIL_PASS', '');
if (!defined('MAIL_FROM'))       define('MAIL_FROM', 'medlink2026.contact@gmail.com');
if (!defined('MAIL_FROM_NAME'))  define('MAIL_FROM_NAME', 'MEDLink - Module Dons');

if (!defined('ROOT_PATH')) define('ROOT_PATH', __DIR__);

// URL de base du module (détection fiable via DOCUMENT_ROOT + __DIR__ pour exécution autonome ou intégrée)
if (!defined('BASE_URL')) {
    $docRoot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $modDir  = str_replace('\\', '/', __DIR__);
    if ($docRoot !== '' && stripos($modDir, $docRoot) === 0) {
        $base = substr($modDir, strlen($docRoot));
    } else {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    }
    define('BASE_URL', rtrim($base, '/'));
}

// Racine du site Medlink = dossier parent du module
if (!defined('SITE_URL')) define('SITE_URL', BASE_URL === '' ? '' : rtrim(str_replace('\\', '/', dirname(BASE_URL)), '/'));

// Assets statiques et photos envoyées par les utilisateurs
if (!defined('ASSET_URL'))  define('ASSET_URL', BASE_URL . '/Views/assets/');
if (!defined('UPLOAD_URL')) define('UPLOAD_URL', ASSET_URL . 'img/uploads/');
if (!defined('UPLOAD_DIR')) define('UPLOAD_DIR', ROOT_PATH . '/Views/assets/img/uploads/');

// Zone déterminée par l'URL : /admin -> back office, sinon (/public ou racine) -> front office
if (!defined('ZONE')) {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $rel = (BASE_URL === '' || strpos($uriPath, BASE_URL) === 0) ? substr($uriPath, strlen(BASE_URL)) : $uriPath;
    $firstSegment = strtolower(explode('/', ltrim($rel, '/'))[0] ?? '');
    define('ZONE', $firstSegment === 'admin' ? 'back' : 'front');
}

/**
 * Connexion MySQL du module (singleton PDO).
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static bool $schemaChecked = false;

    private function __construct()
    {
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        self::$pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        self::ensureSchema(self::$pdo);

        return self::$pdo;
    }

    /**
     * Vérifie et met à niveau les bases existantes sans perdre aucune donnée.
     */
    private static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        // Vérification rapide : si toutes les tables clés existent déjà, on s'assure juste de "Autre"
        $tblStmt = $pdo->prepare('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?');
        $tblStmt->execute([DB_NAME]);
        $tables = array_flip($tblStmt->fetchAll(PDO::FETCH_COLUMN));

        if (!isset($tables['categories']) || !isset($tables['dons'])) {
            return;
        }

        // Assurer l'existence de la colonne est_systeme et de la catégorie "Autre"
        $catColsStmt = $pdo->prepare('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
        $catColsStmt->execute([DB_NAME, 'categories']);
        $catCols = array_flip($catColsStmt->fetchAll(PDO::FETCH_COLUMN));
        if (!isset($catCols['est_systeme'])) {
            $pdo->exec('ALTER TABLE categories ADD COLUMN est_systeme TINYINT(1) NOT NULL DEFAULT 0');
        }
        $pdo->exec(
            "INSERT INTO categories (nom_cat, description, est_systeme)
             SELECT 'Autre', 'Catégorie personnalisée précisée par le publiant', 1
             WHERE NOT EXISTS (SELECT 1 FROM categories WHERE LOWER(nom_cat) = 'autre')"
        );
        $pdo->exec("UPDATE categories SET est_systeme = 1 WHERE LOWER(nom_cat) = 'autre'");

        // Si le schéma v2 complet est déjà migré, inutile de relancer les DDL
        $requiredTables = [
            'demandes_dons', 'demande_propositions', 'reservations', 'distributions',
            'don_historique', 'don_analyses', 'signalements', 'disponibilites_don',
            'rendez_vous', 'conversations', 'messages',
        ];
        $allReady = true;
        foreach ($requiredTables as $t) {
            if (!isset($tables[$t])) {
                $allReady = false;
                break;
            }
        }
        if ($allReady) {
            return;
        }

        // Les mises à niveau structurelles sont centralisées dans l'unique fichier gestion_dons.sql
        return;
    }
}

// ===== Liens vers le reste du site Medlink =====
function siteLinks(): array
{
    return [
        'home'          => SITE_URL . '/views/FrontOffice/index.php',
        'don'           => BASE_URL . '/public/',
        'marketplace'   => SITE_URL . '/module-marketplace/marketplace.html',
        'sante_mentale' => SITE_URL . '/module-sante-mentale/sante-mentale.html',
        'rendez_vous'   => SITE_URL . '/module-rendez-vous/rendez-vous.html',
        'assistance'    => SITE_URL . '/module-assistance/assistance.html',
        'nutrition'     => SITE_URL . '/module-nutrition/nutrition.html',
    ];
}

require_once __DIR__ . '/Services/I18n.php';
require_once __DIR__ . '/Services/Security.php';
require_once __DIR__ . '/Services/AuthContext.php';
require_once __DIR__ . '/Services/ModerationAnalyzer.php';
I18n::init();

// ===== Helpers (protégés par function_exists pour éviter tout conflit lors de l'intégration via Gateway) =====
if (!function_exists('e')) {
    function e($s): string
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}

function csrf_token(): string
{
    return Security::csrfToken();
}

function csrf_field(): string
{
    return Security::csrfField();
}

function t(string $key, array $vars = [], ?string $lang = null): string
{
    return I18n::get($key, $vars, $lang);
}

function tStatut(string $statut, ?string $lang = null): string
{
    return I18n::get('statut_' . $statut, [], $lang);
}

function tEtat(string $etat, ?string $lang = null): string
{
    return I18n::get('etat_' . $etat, [], $lang);
}

function tDemandeStatut(string $statut, ?string $lang = null): string
{
    return I18n::get('demande_statut_' . $statut, [], $lang);
}

function tPriorite(string $priorite, ?string $lang = null): string
{
    return I18n::get('priorite_' . $priorite, [], $lang);
}

function tRdvStatut(string $statut, ?string $lang = null): string
{
    return I18n::get('rdv_statut_' . $statut, [], $lang);
}

/**
 * Construit une URL du module.
 * Format des routes : ?page=<page>&action=<action>&id=<id>
 */
function url(string $zone, string $page, string $action = 'index', array $params = []): string
{
    $base = BASE_URL . ($zone === 'back' ? '/admin/' : '/public/');
    if ($zone === 'front' && $page === 'accueil' && $action === 'index' && !$params) {
        return $base;
    }
    if ($zone === 'back' && $page === 'don' && $action === 'index' && !$params) {
        return $base;
    }
    return $base . '?' . http_build_query(array_merge(['page' => $page, 'action' => $action], $params));
}

function redirect(string $u): void
{
    header('Location: ' . $u);
    exit;
}

function flash(?string $msg = null, string $type = 'success')
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['m' => $msg, 't' => $type];
        return null;
    }
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/**
 * Affiche une vue dans le layout (header + vue + footer).
 */
function render(string $view, array $data = [], string $zone = 'front'): void
{
    extract($data);
    ob_start();
    require __DIR__ . '/Views/' . $view . '.php';
    $content = ob_get_clean();

    require __DIR__ . '/Views/Shared/header.php';
    echo $content;
    require __DIR__ . '/Views/Shared/footer.php';
}
