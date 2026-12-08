<?php
/**
 * Configuration du module Gestion des dons (Medlink).
 *
 * Contient la connexion PDO (définie une seule fois) et les helpers partagés
 * par les contrôleurs et les vues. Aucun accès aux données n'est fait ici.
 *
 * Intégration avec le projet Utilisateurs (gestions-utilisateur) :
 * - même session que le projet (cookie MEDLINKSESSID sur « / ») : une connexion faite
 *   sur la page de connexion MEDLINK est reconnue ici ($_SESSION['user_id']) ;
 * - même base de données (medlink_dons, base commune Utilisateurs + Dons) : la table `dons` est reliée à `users`
 *   par une vraie clé étrangère (dons.id_user -> users.id) ;
 * - même jeton CSRF ($_SESSION['csrf']) que les formulaires du projet Utilisateurs.
 */

// ===== Session partagée avec le projet Utilisateurs (mêmes réglages que son config.php) =====
const DON_SESSION_TIMEOUT = 1800;   // 30 minutes d'inactivité, comme SESSION_TIMEOUT du projet Utilisateurs

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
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

// Expiration par inactivité (même règle et même message que le projet Utilisateurs)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > DON_SESSION_TIMEOUT) {
    $wasLoggedIn = isset($_SESSION['user_id']);
    session_unset();
    session_destroy();
    session_start();
    session_regenerate_id(true);
    if ($wasLoggedIn) {
        $_SESSION['flash'] = ['type' => 'error', 'tab' => 'login', 'messages' => ['Votre session a expiré par inactivité. Veuillez vous reconnecter.']];
    }
}
$_SESSION['last_activity'] = time();

// ===== Base de données : medlink_dons, commune au projet Utilisateurs (table users) et au module Dons =====
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'medlink_dons');
define('DB_USER', 'root');
define('DB_PASS', '');

// ===== Configuration Email / SMTP (pour notifications automatiques au changement de statut) =====
// Renseignez vos identifiants SMTP (ex: smtp.gmail.com, port 587, tls + mot de passe d'application)
// ou Mailpit/MailHog en local (localhost:1025, encryption ''). Laissez MAIL_HOST vide pour utiliser
// PHP mail() si configuré dans php.ini, ou le suivi par notifications internes seules.
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_ENCRYPTION', 'tls'); // 'tls', 'ssl' ou ''
define('MAIL_USER', 'medlink2026.contact@gmail.com');
define('MAIL_PASS', '');
define('MAIL_FROM', 'medlink2026.contact@gmail.com');
define('MAIL_FROM_NAME', 'MEDLink - Module Dons');

define('ROOT_PATH', __DIR__);

/** Encode chaque segment d'un chemin web (le dossier du projet peut contenir des espaces). */
function encode_path(string $path): string
{
    return implode('/', array_map('rawurlencode', explode('/', $path)));
}

// URL de base du module (dossier qui contient index.php) : chemin brut + version encodée pour les liens
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
define('BASE_PATH', $basePath);
define('BASE_URL', encode_path($basePath));

// Racine du site Medlink = dossier parent du module (projet Utilisateurs + autres modules)
define('SITE_URL', BASE_URL === '' ? '' : rtrim(str_replace('\\', '/', dirname(BASE_URL)), '/'));

// Assets statiques et photos envoyées par les utilisateurs
define('ASSET_URL', BASE_URL . '/Views/assets/');
define('UPLOAD_URL', ASSET_URL . 'img/uploads/');
define('UPLOAD_DIR', ROOT_PATH . '/Views/assets/img/uploads/');

// Zone déterminée par l'URL : /admin -> back office, sinon (/public ou racine) -> front office.
// REQUEST_URI est encodé (%20...) : on le décode avant de le comparer au chemin du module.
$uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$rel = (BASE_PATH === '' || stripos($uriPath, BASE_PATH) === 0) ? substr($uriPath, strlen(BASE_PATH)) : $uriPath;
$firstSegment = strtolower(explode('/', ltrim($rel, '/'))[0] ?? '');
define('ZONE', $firstSegment === 'admin' ? 'back' : 'front');

// Projet Utilisateurs assemblé à la racine du site (à côté du dossier module-don) ?
$usersRoot = dirname(ROOT_PATH);
define('USERS_APP', is_file($usersRoot . '/controllers/UserController.php') && is_file($usersRoot . '/views/FrontOffice/login.php'));

/**
 * Connexion MySQL du module.
 *
 * Point d'entrée unique vers la base : la connexion est créée à la première
 * utilisation puis réutilisée (singleton). Le fichier n'étant chargé qu'une
 * fois (require_once), la classe ne peut pas être redéclarée.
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

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        try {
            $pdo = new PDO(self::dsn(true), DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // 1049 = base inconnue : le module est ouvert avant le projet Utilisateurs, on la crée
            if ((int)$e->getCode() !== 1049) {
                throw $e;
            }
            $server = new PDO(self::dsn(false), DB_USER, DB_PASS, $options);
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            $pdo = new PDO(self::dsn(true), DB_USER, DB_PASS, $options);
        }

        self::$pdo = $pdo;
        self::ensureSchema(self::$pdo);

        return self::$pdo;
    }

    private static function dsn(bool $withDb): string
    {
        return 'mysql:host=' . DB_HOST . ($withDb ? ';dbname=' . DB_NAME : '') . ';charset=utf8mb4';
    }

    /** Colonnes d'une table (nom => type complet), tableau vide si la table n'existe pas. */
    private static function columns(PDO $pdo, string $table): array
    {
        $st = $pdo->prepare(
            'SELECT COLUMN_NAME, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?'
        );
        $st->execute([DB_NAME, $table]);
        return $st->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    private static function hasConstraint(PDO $pdo, string $table, string $name): bool
    {
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?'
        );
        $st->execute([DB_NAME, $table, $name]);
        return (int)$st->fetchColumn() > 0;
    }

    /**
     * Crée les tables manquantes et met à niveau les bases existantes sans perdre de données.
     * L'installation fonctionne donc dans n'importe quel ordre (module Dons ou projet Utilisateurs en premier).
     */
    private static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        // Table du projet Utilisateurs (même structure que son config.php ; sans effet si elle existe déjà)
        $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
            `id`         INT(11) NOT NULL AUTO_INCREMENT,
            `first_name` VARCHAR(100) NOT NULL,
            `last_name`  VARCHAR(100) NOT NULL,
            `email`      VARCHAR(150) NOT NULL,
            `age`        INT(11) NOT NULL,
            `phone`      VARCHAR(20) NULL DEFAULT NULL,
            `password`   VARCHAR(255) NOT NULL,
            `type`       ENUM('normal','admin') NOT NULL DEFAULT 'normal',
            `photo`      VARCHAR(255) NULL DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_users_email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS categories (
                id_cat      INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nom_cat     VARCHAR(100) NOT NULL,
                description TEXT NULL,
                PRIMARY KEY (id_cat),
                UNIQUE KEY uq_categories_nom_cat (nom_cat)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS dons (
                id_dons          INT UNSIGNED NOT NULL AUTO_INCREMENT,
                titre            VARCHAR(150) NOT NULL,
                description      TEXT NOT NULL,
                quantite         INT UNSIGNED NOT NULL DEFAULT 1,
                etat_produit     ENUM('neuf','bon_etat','usage') NOT NULL DEFAULT 'bon_etat',
                urgent           TINYINT(1) NOT NULL DEFAULT 0,
                photo            VARCHAR(255) NULL,
                localisation     VARCHAR(255) NOT NULL,
                email_donateur   VARCHAR(150) NULL DEFAULT NULL,
                date_publication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                date_validation  DATETIME NULL DEFAULT NULL,
                statut           ENUM('en_attente','accepte','refuse','distribue') NOT NULL DEFAULT 'en_attente',
                id_cat           INT UNSIGNED NOT NULL,
                id_user          INT(11) NULL DEFAULT NULL,
                PRIMARY KEY (id_dons),
                KEY idx_dons_id_cat (id_cat),
                KEY idx_dons_id_user (id_user),
                KEY idx_dons_urgent_date (urgent, date_publication),
                CONSTRAINT fk_dons_categories FOREIGN KEY (id_cat)
                    REFERENCES categories (id_cat) ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_dons_users FOREIGN KEY (id_user)
                    REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // --- Mise à niveau d'une ancienne table dons ---
        $cols = self::columns($pdo, 'dons');

        $alterations = [
            'etat_produit'    => "ADD COLUMN etat_produit ENUM('neuf','bon_etat','usage') NOT NULL DEFAULT 'bon_etat' AFTER quantite",
            'urgent'          => "ADD COLUMN urgent TINYINT(1) NOT NULL DEFAULT 0 AFTER etat_produit",
            'email_donateur'  => "ADD COLUMN email_donateur VARCHAR(150) NULL DEFAULT NULL AFTER localisation",
            'date_validation' => "ADD COLUMN date_validation DATETIME NULL DEFAULT NULL AFTER date_publication",
            'id_user'         => "ADD COLUMN id_user INT(11) NULL DEFAULT NULL, ADD KEY idx_dons_id_user (id_user)",
        ];

        $toAlter = [];
        foreach ($alterations as $col => $sql) {
            if (!isset($cols[$col])) {
                $toAlter[] = $sql;
            }
        }
        // L'ancien script créait id_user en INT UNSIGNED : incompatible avec users.id (INT signé) pour la clé étrangère
        if (isset($cols['id_user']) && stripos($cols['id_user'], 'unsigned') !== false) {
            $toAlter[] = 'MODIFY COLUMN id_user INT(11) NULL DEFAULT NULL';
        }
        $idxStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $idxStmt->execute([DB_NAME, 'dons', 'idx_dons_coords']);
        if ((int)$idxStmt->fetchColumn() > 0) {
            $toAlter[] = 'DROP INDEX idx_dons_coords';
        }
        if (isset($cols['latitude'])) {
            $toAlter[] = 'DROP COLUMN latitude';
        }
        if (isset($cols['longitude'])) {
            $toAlter[] = 'DROP COLUMN longitude';
        }
        if ($toAlter) {
            $pdo->exec('ALTER TABLE dons ' . implode(', ', $toAlter));
        }

        // Clé étrangère dons.id_user -> users.id (les anciens id sans compte correspondant passent à NULL)
        if (!self::hasConstraint($pdo, 'dons', 'fk_dons_users')) {
            $pdo->exec('UPDATE dons SET id_user = NULL WHERE id_user IS NOT NULL AND id_user NOT IN (SELECT id FROM users)');
            $pdo->exec('ALTER TABLE dons ADD CONSTRAINT fk_dons_users FOREIGN KEY (id_user)
                        REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL');
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS don_photos (
                id_photo INT UNSIGNED NOT NULL AUTO_INCREMENT,
                id_dons  INT UNSIGNED NOT NULL,
                fichier  VARCHAR(255) NOT NULL,
                ordre    INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (id_photo),
                KEY idx_don_photos_id_dons (id_dons),
                CONSTRAINT fk_don_photos_dons FOREIGN KEY (id_dons)
                    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS notifications (
                id_notif       INT UNSIGNED NOT NULL AUTO_INCREMENT,
                id_dons        INT UNSIGNED NULL DEFAULT NULL,
                id_user        INT(11) NULL DEFAULT NULL,
                titre_don      VARCHAR(150) NOT NULL,
                ancien_statut  VARCHAR(30) NULL DEFAULT NULL,
                nouveau_statut VARCHAR(30) NOT NULL,
                message        TEXT NOT NULL,
                email_dest     VARCHAR(150) NULL DEFAULT NULL,
                email_statut   ENUM('envoye','non_configure','erreur','aucun_email') NOT NULL DEFAULT 'aucun_email',
                email_detail   VARCHAR(255) NULL DEFAULT NULL,
                lu             TINYINT(1) NOT NULL DEFAULT 0,
                date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id_notif),
                KEY idx_notif_lu_date (lu, date_creation),
                KEY idx_notif_id_user (id_user),
                CONSTRAINT fk_notif_dons FOREIGN KEY (id_dons)
                    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_notif_users FOREIGN KEY (id_user)
                    REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // Ancienne table notifications : ajout du destinataire (id_user) pour des notifications personnelles
        $notifCols = self::columns($pdo, 'notifications');
        if (!isset($notifCols['id_user'])) {
            $pdo->exec('ALTER TABLE notifications ADD COLUMN id_user INT(11) NULL DEFAULT NULL AFTER id_dons,
                        ADD KEY idx_notif_id_user (id_user)');
            $pdo->exec('UPDATE notifications n INNER JOIN dons d ON d.id_dons = n.id_dons SET n.id_user = d.id_user');
        }
        if (!self::hasConstraint($pdo, 'notifications', 'fk_notif_users')) {
            $pdo->exec('UPDATE notifications SET id_user = NULL WHERE id_user IS NOT NULL AND id_user NOT IN (SELECT id FROM users)');
            $pdo->exec('ALTER TABLE notifications ADD CONSTRAINT fk_notif_users FOREIGN KEY (id_user)
                        REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE');
        }
    }
}

// ===== Liens vers le reste du site Medlink (seul endroit à adapter lors de l'intégration finale) =====
function siteLinks(): array
{
    return [
        'home'          => USERS_APP ? users_url('front') : SITE_URL . '/index.html',
        'don'           => BASE_URL . '/public/',
        'marketplace'   => SITE_URL . '/module-marketplace/marketplace.html',
        'sante_mentale' => SITE_URL . '/module-sante-mentale/sante-mentale.html',
        'rendez_vous'   => SITE_URL . '/module-rendez-vous/rendez-vous.html',
        'assistance'    => SITE_URL . '/module-assistance/assistance.html',
        'nutrition'     => SITE_URL . '/module-nutrition/',
    ];
}

// ===== Utilisateur connecté (projet Utilisateurs) =====

/** Pages du projet Utilisateurs : login, front, profile, back, logout (action POST). */
function users_url(string $page): string
{
    $paths = [
        'login'   => '/views/FrontOffice/login.php',
        'front'   => '/views/FrontOffice/index.php',
        'profile' => '/views/FrontOffice/profile.php',
        'back'    => '/views/BackOffice/index.php',
        'logout'  => '/controllers/UserController.php?action=logout',
    ];
    return SITE_URL . ($paths[$page] ?? $paths['front']);
}

/**
 * Utilisateur connecté, relu dans la table users à chaque requête (type toujours à jour), ou null.
 * Clés : id, first_name, last_name, email, phone, type, photo.
 */
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if (!$loaded) {
        $loaded = true;
        $id = (int)($_SESSION['user_id'] ?? 0);
        if ($id > 0) {
            $st = Database::pdo()->prepare(
                'SELECT id, first_name, last_name, email, phone, type, photo FROM users WHERE id = ?'
            );
            $st->execute([$id]);
            $user = $st->fetch() ?: null;
            if ($user === null) {
                unset($_SESSION['user_id']);   // compte supprimé pendant que la session était ouverte
            } else {
                $user['id'] = (int)$user['id'];
            }
        }
    }
    return $user;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['type'] === 'admin';
}

/** Le don appartient-il à l'utilisateur connecté (ou l'utilisateur est-il administrateur) ? */
function can_manage_don(array $don): bool
{
    $u = current_user();
    if ($u === null) {
        return false;
    }
    return $u['type'] === 'admin' || ((int)($don['id_user'] ?? 0) === $u['id']);
}

/** Envoie vers la page de connexion MEDLINK avec un message (format flash du projet Utilisateurs). */
function redirect_to_login(string $message): void
{
    if (USERS_APP) {
        $_SESSION['flash'] = ['type' => 'error', 'tab' => 'login', 'messages' => [$message]];
        redirect(users_url('login'));
    }
    http_response_code(401);
    echo '<h1>Connexion requise</h1><p>' . e($message) . '</p>'
        . '<p>Le projet Utilisateurs (page de connexion MEDLINK) doit être installé à côté du dossier du module.</p>';
    exit;
}

/** Réservé aux utilisateurs connectés. */
function require_login(string $message): array
{
    $u = current_user();
    if ($u === null) {
        redirect_to_login($message);
    }
    return $u;
}

/** Réservé aux administrateurs (users.type = 'admin') : back office du module. */
function require_admin(): array
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $u = require_login("Connectez-vous avec un compte administrateur pour accéder à l'administration des dons.");
    if ($u['type'] !== 'admin') {
        flash(t('flash_admin_only'), 'error');
        redirect(url('front', 'accueil'));
    }
    return $u;
}

// ===== Jeton CSRF (le même que celui du projet Utilisateurs) =====
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = (string)($_POST['csrf'] ?? '');
    return $sent !== '' && hash_equals($_SESSION['csrf'] ?? '', $sent);
}

require_once __DIR__ . '/Services/I18n.php';
I18n::init();

// ===== Helpers =====
function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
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

/**
 * Message flash du module. Clé de session propre au module (don_flash) : le projet Utilisateurs
 * utilise $_SESSION['flash'] avec un autre format, les deux ne doivent pas se mélanger.
 */
function flash(?string $msg = null, string $type = 'success')
{
    if ($msg !== null) {
        $_SESSION['don_flash'] = ['m' => $msg, 't' => $type];
        return null;
    }
    if (isset($_SESSION['don_flash'])) {
        $f = $_SESSION['don_flash'];
        unset($_SESSION['don_flash']);
        return $f;
    }
    return null;
}

/**
 * Affiche une vue dans le layout (header + vue + footer).
 * La vue est évaluée en premier : elle peut définir $hero (titres de la bannière) lu par le header.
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
