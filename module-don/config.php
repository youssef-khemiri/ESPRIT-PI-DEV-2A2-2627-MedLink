<?php
/**
 * Configuration du module Gestion des dons (Medlink).
 *
 * Contient la connexion PDO (définie une seule fois) et les helpers partagés
 * par les contrôleurs et les vues. Aucun accès aux données n'est fait ici.
 */

session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_dons');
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

// URL de base du module (dossier qui contient index.php)
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
define('BASE_URL', $base);

// Racine du site Medlink = dossier parent du module (index.html + autres modules)
define('SITE_URL', BASE_URL === '' ? '' : rtrim(str_replace('\\', '/', dirname(BASE_URL)), '/'));

// Assets statiques et photos envoyées par les utilisateurs
define('ASSET_URL', BASE_URL . '/Views/assets/');
define('UPLOAD_URL', ASSET_URL . 'img/uploads/');
define('UPLOAD_DIR', ROOT_PATH . '/Views/assets/img/uploads/');

// Zone déterminée par l'URL : /admin -> back office, sinon (/public ou racine) -> front office
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$rel = (BASE_URL === '' || strpos($uriPath, BASE_URL) === 0) ? substr($uriPath, strlen(BASE_URL)) : $uriPath;
$firstSegment = strtolower(explode('/', ltrim($rel, '/'))[0] ?? '');
define('ZONE', $firstSegment === 'admin' ? 'back' : 'front');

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
     * Met à niveau les bases existantes sans perdre les données déjà enregistrées.
     */
    private static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        $colsStmt = $pdo->prepare(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?'
        );
        $colsStmt->execute([DB_NAME, 'dons']);
        $cols = array_flip($colsStmt->fetchAll(PDO::FETCH_COLUMN));

        $alterations = [
            'etat_produit'    => "ADD COLUMN etat_produit ENUM('neuf','bon_etat','usage') NOT NULL DEFAULT 'bon_etat' AFTER quantite",
            'urgent'          => "ADD COLUMN urgent TINYINT(1) NOT NULL DEFAULT 0 AFTER etat_produit",
            'email_donateur'  => "ADD COLUMN email_donateur VARCHAR(150) NULL DEFAULT NULL AFTER localisation",
            'date_validation' => "ADD COLUMN date_validation DATETIME NULL DEFAULT NULL AFTER date_publication",
        ];

        $toAlter = [];
        foreach ($alterations as $col => $sql) {
            if (!isset($cols[$col])) {
                $toAlter[] = $sql;
            }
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
                CONSTRAINT fk_notif_dons FOREIGN KEY (id_dons)
                    REFERENCES dons (id_dons) ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
}

// ===== Liens vers le reste du site Medlink (seul endroit à adapter lors de l'intégration finale) =====
function siteLinks(): array
{
    return [
        'home'          => SITE_URL . '/index.html',
        'don'           => BASE_URL . '/public/',
        'marketplace'   => SITE_URL . '/module-marketplace/marketplace.html',
        'sante_mentale' => SITE_URL . '/module-sante-mentale/sante-mentale.html',
        'rendez_vous'   => SITE_URL . '/module-rendez-vous/rendez-vous.html',
        'assistance'    => SITE_URL . '/module-assistance/assistance.html',
        'nutrition'     => SITE_URL . '/module-nutrition/nutrition.html',
    ];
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
