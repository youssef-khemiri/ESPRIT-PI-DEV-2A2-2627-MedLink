<?php
/**
 * Configuration du module Rendez-vous (MEDLINK)
 *
 * Intégration avec le projet Utilisateurs (branche gestions-utilisateur) :
 * - même session que le projet (cookie MEDLINKSESSID sur « / », HttpOnly, SameSite=Lax,
 *   expiration après 30 min d'inactivité) : une connexion faite sur views/FrontOffice/login.php
 *   est reconnue dans le module ;
 * - une seule base, medlink_rendezvous : table `users` du projet Utilisateurs + tables du module
 *   (medecins, roles_medicaux, consultations), créées automatiquement au premier chargement ;
 * - même jeton CSRF ($_SESSION['csrf']) que le projet Utilisateurs.
 *
 * Le projet Utilisateurs est détecté automatiquement (USERS_APP) quand il est assemblé dans le
 * dossier parent de rendezvous/ (controllers/UserController.php + views/FrontOffice/login.php).
 * Sans lui, le module fonctionne seul, sans connexion (mode démonstration).
 */

// ---- Session commune avec le projet Utilisateurs ----
const SESSION_TIMEOUT = 1800;   // 30 minutes d'inactivité, comme le projet Utilisateurs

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

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
    $wasLoggedIn = isset($_SESSION['user_id']);
    session_unset();
    session_destroy();
    session_start();
    session_regenerate_id(true);
    if ($wasLoggedIn) {
        // Message affiché par la page de connexion du projet Utilisateurs
        $_SESSION['flash'] = ['type' => 'error', 'tab' => 'login', 'messages' => ['Votre session a expiré par inactivité. Veuillez vous reconnecter.']];
    }
}
$_SESSION['last_activity'] = time();

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// ---- Base de données (commune avec le projet Utilisateurs) ----
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'medlink_rendezvous');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Clé API Gemini optionnelle (variable d'environnement ou Back Office) : jamais dans le code
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');

// Dossier de stockage local (configuration Clara, réclamations IA, journal des envois)
define('STORAGE_DIR', __DIR__ . '/storage');

// URL de base du module (ex. /medlink/rendezvous)
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
define('BASE_URL', $scriptDir === '' ? '' : $scriptDir);

// ---- Projet Utilisateurs (dossier parent) ----
$usersRoot = dirname(__DIR__);
define('USERS_APP', is_file($usersRoot . '/controllers/UserController.php') && is_file($usersRoot . '/views/FrontOffice/login.php'));
define('USERS_URL', rtrim(str_replace('\\', '/', dirname(BASE_URL)), '/'));

class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                try {
                    $pdo = new PDO(self::dsn(true), DB_USER, DB_PASS, $options);
                } catch (PDOException $e) {
                    // 1049 = base inconnue : premier lancement, on la crée
                    if ((int) $e->getCode() !== 1049) {
                        throw $e;
                    }
                    $server = new PDO(self::dsn(false), DB_USER, DB_PASS, $options);
                    $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                    $pdo = new PDO(self::dsn(true), DB_USER, DB_PASS, $options);
                }
                self::ensureSchema($pdo);
                self::$instance = $pdo;
            } catch (PDOException $e) {
                die(
                    '<div style="font-family:sans-serif;max-width:650px;margin:40px auto;padding:24px;border-left:4px solid #FF5A4E;background:#FFF5F4;color:#141B2D;border-radius:10px;">'
                    . '<h2 style="margin-top:0;color:#FF5A4E;">Erreur de connexion à la base de données</h2>'
                    . '<p>Vérifiez que MySQL est démarré dans XAMPP (base <strong>' . htmlspecialchars(DB_NAME) . '</strong>).</p>'
                    . '<p><small>Détail technique : ' . htmlspecialchars($e->getMessage()) . '</small></p>'
                    . '</div>'
                );
            }
        }

        return self::$instance;
    }

    private static function dsn(bool $withDb): string
    {
        return 'mysql:host=' . DB_HOST . ($withDb ? ';dbname=' . DB_NAME : '') . ';charset=' . DB_CHARSET;
    }

    /**
     * Crée les tables manquantes (même structure que rendezvous.sql) et relie
     * consultations.user_id à users.id.
     */
    private static function ensureSchema(PDO $pdo): void
    {
        // Table du projet Utilisateurs (identique à son config.php : si elle existe déjà, rien ne change)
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

        $pdo->exec("CREATE TABLE IF NOT EXISTS `medecins` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `nom` VARCHAR(100) NOT NULL,
            `prenom` VARCHAR(100) NOT NULL,
            `specialite` VARCHAR(120) NOT NULL,
            `localisation` VARCHAR(120) NOT NULL,
            `adresse_cabinet` VARCHAR(255) NOT NULL,
            `latitude` DECIMAL(10,7) NULL DEFAULT NULL,
            `longitude` DECIMAL(10,7) NULL DEFAULT NULL,
            `telephone` VARCHAR(20) NOT NULL,
            `email` VARCHAR(150) NOT NULL,
            `photo` VARCHAR(255) DEFAULT NULL,
            `disponible` TINYINT(1) NOT NULL DEFAULT 1,
            `jours_dispo` VARCHAR(100) NOT NULL DEFAULT 'Lun,Mar,Mer,Jeu,Ven',
            `heure_debut` TIME NOT NULL DEFAULT '08:30:00',
            `heure_fin` TIME NOT NULL DEFAULT '17:30:00',
            `horaires` VARCHAR(150) NOT NULL DEFAULT 'Lun - Ven : 08:30 - 17:30',
            `tarif` DECIMAL(8,2) NOT NULL DEFAULT 60.00,
            `instructions_secretaire` TEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `roles_medicaux` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `nom` VARCHAR(100) NOT NULL,
            `prenom` VARCHAR(100) NOT NULL,
            `role_type` ENUM('Infirmier', 'Aide-soignant', 'Sage-femme', 'Psychologue', 'Nutritionniste') NOT NULL,
            `service` VARCHAR(120) NOT NULL,
            `localisation` VARCHAR(120) NOT NULL,
            `adresse` VARCHAR(255) NOT NULL,
            `latitude` DECIMAL(10,7) NULL DEFAULT NULL,
            `longitude` DECIMAL(10,7) NULL DEFAULT NULL,
            `telephone` VARCHAR(20) NOT NULL,
            `email` VARCHAR(150) NOT NULL,
            `photo` VARCHAR(255) DEFAULT NULL,
            `disponible` TINYINT(1) NOT NULL DEFAULT 1,
            `jours_dispo` VARCHAR(100) NOT NULL DEFAULT 'Lun,Mar,Mer,Jeu,Ven,Sam',
            `heure_debut` TIME NOT NULL DEFAULT '08:00:00',
            `heure_fin` TIME NOT NULL DEFAULT '19:00:00',
            `horaires` VARCHAR(150) NOT NULL DEFAULT 'Lun - Sam : 08:00 - 19:00',
            `tarif` DECIMAL(8,2) NOT NULL DEFAULT 35.00,
            `instructions_secretaire` TEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `consultations` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT(11) NULL DEFAULT NULL,
            `medecin_id` INT UNSIGNED NULL DEFAULT NULL,
            `role_medical_id` INT UNSIGNED NULL DEFAULT NULL,
            `patient_nom` VARCHAR(120) NOT NULL,
            `patient_telephone` VARCHAR(20) NOT NULL,
            `patient_email` VARCHAR(150) NOT NULL,
            `patient_localisation` VARCHAR(120) NOT NULL,
            `date_rdv` DATE NOT NULL,
            `heure_rdv` TIME NOT NULL,
            `type_consultation` ENUM('presentiel', 'whatsapp') NOT NULL DEFAULT 'presentiel',
            `motif` TEXT NOT NULL,
            `statut` ENUM('en_attente', 'confirmee', 'annulee', 'terminee') NOT NULL DEFAULT 'en_attente',
            `whatsapp_message` TEXT NULL,
            `whatsapp_envoye` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY `idx_consultation_user` (`user_id`),
            CONSTRAINT `fk_consultation_medecin`
                FOREIGN KEY (`medecin_id`) REFERENCES `medecins`(`id`)
                ON DELETE SET NULL ON UPDATE CASCADE,
            CONSTRAINT `fk_consultation_role_medical`
                FOREIGN KEY (`role_medical_id`) REFERENCES `roles_medicaux`(`id`)
                ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Ancienne table (user_id INT UNSIGNED, sans lien) : même type que users.id, puis clé étrangère
        $col = $pdo->query("SHOW COLUMNS FROM `consultations` LIKE 'user_id'")->fetch();
        if ($col && stripos((string) $col['Type'], 'unsigned') !== false) {
            $pdo->exec('ALTER TABLE `consultations` MODIFY `user_id` INT(11) NULL DEFAULT NULL');
        }
        $hasFk = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
                              WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'consultations'
                                AND CONSTRAINT_NAME = 'fk_consultation_user'")->fetchColumn();
        if (!(int) $hasFk) {
            // Rendez-vous rattachés à un compte qui n'existe plus : détachés avant d'ajouter le lien
            $pdo->exec('UPDATE `consultations` c LEFT JOIN `users` u ON u.id = c.user_id
                        SET c.user_id = NULL WHERE c.user_id IS NOT NULL AND u.id IS NULL');
            // Compte supprimé : ses rendez-vous restent dans l'historique, sans compte
            $pdo->exec('ALTER TABLE `consultations` ADD CONSTRAINT `fk_consultation_user`
                        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE');
        }

        // Base neuve : compte administrateur par défaut, comme le projet Utilisateurs
        if ((int) $pdo->query('SELECT COUNT(*) FROM `users`')->fetchColumn() === 0) {
            $pdo->exec("INSERT INTO `users` (first_name, last_name, email, age, password, type)
                        VALUES ('Admin', 'MEDLINK', 'admin@gmail.com', 30, 'admin', 'admin')");
        }
    }
}

/* =================== Utilisateur connecté =================== */

/** Compte connecté (relu dans `users` à chaque requête : le type est toujours à jour), ou null. */
function current_user(): ?array
{
    static $loaded = false;
    static $user   = null;

    if (!$loaded) {
        $loaded = true;
        $id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id > 0) {
            $stmt = Database::getConnection()->prepare(
                'SELECT id, first_name, last_name, email, age, phone, type, photo FROM `users` WHERE id = :id'
            );
            $stmt->execute([':id' => $id]);
            $user = $stmt->fetch() ?: null;
            if ($user === null) {
                unset($_SESSION['user_id']);   // compte supprimé pendant la session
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

/** Id du compte propriétaire des rendez-vous créés (null en mode démonstration sans projet Utilisateurs). */
function current_user_id(): ?int
{
    $u = current_user();
    return $u ? (int) $u['id'] : null;
}

/* =================== Liens vers le projet Utilisateurs =================== */

function users_url(string $path): string
{
    return USERS_URL . '/' . ltrim($path, '/');
}

function login_url(): string        { return users_url('views/FrontOffice/login.php'); }
function users_home_url(): string   { return users_url('views/FrontOffice/index.php'); }
function users_profile_url(): string { return users_url('views/FrontOffice/profile.php'); }
function users_back_url(): string   { return users_url('views/BackOffice/index.php'); }
function logout_url(): string       { return users_url('controllers/UserController.php?action=logout'); }

function user_photo_url(?array $u): ?string
{
    return ($u && !empty($u['photo'])) ? users_url('views/assets/uploads/' . rawurlencode($u['photo'])) : null;
}

/* =================== Contrôle d'accès =================== */

function no_cache(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

/** Front Office : il faut être connecté (sinon page de connexion du projet Utilisateurs). */
function require_login(): void
{
    if (!USERS_APP) {
        return;                         // module seul : pas de comptes
    }
    no_cache();
    if (current_user() === null) {
        header('Location: ' . login_url());
        exit;
    }
}

/** Back Office : réservé aux comptes type = admin (utilisateur normal -> Front Office du module). */
function require_admin(): void
{
    if (!USERS_APP) {
        return;
    }
    require_login();
    if (!is_admin()) {
        $_SESSION['flash_error'] = "Le Back Office Rendez-vous est réservé aux administrateurs.";
        header('Location: index.php?space=front&controller=consultation&action=index');
        exit;
    }
}

/**
 * Le rendez-vous appartient-il au compte connecté ? Un administrateur gère tous les rendez-vous.
 * En mode démonstration (sans projet Utilisateurs), tout est accessible.
 */
function can_manage_consultation(array $c): bool
{
    if (!USERS_APP || is_admin()) {
        return true;
    }
    $uid = current_user_id();
    return $uid !== null && (int) ($c['user_id'] ?? 0) === $uid;
}

/* =================== Jeton CSRF (partagé avec le projet Utilisateurs) =================== */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/** Jeton envoyé par un formulaire (champ csrf) ou par fetch() (en-tête X-CSRF-Token). */
function csrf_valid(): bool
{
    $sent = (string) ($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return $sent !== '' && hash_equals($_SESSION['csrf'] ?? '', $sent);
}

/** Redirection interne uniquement (refuse les adresses vers un autre site). */
function safe_redirect_target(?string $target, string $fallback): string
{
    $target = (string) $target;
    return preg_match('#^index\.php\?[A-Za-z0-9_=&\-\#%.]*$#', $target) ? $target : $fallback;
}
