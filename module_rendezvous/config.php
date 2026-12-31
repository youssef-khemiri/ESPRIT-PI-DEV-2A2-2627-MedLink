<?php
/**
 * Configuration de la base de données (Singleton PDO) & Paramètres globaux
 * Module : Rendez-vous & Praticiens (MEDLINK)
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_utilisateurs');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Clé secrète partagée pour la synchronisation inter-modules (module_assistance <-> rendezvous)
if (!defined('MEDLINK_API_SECRET')) {
    // Installation neuve : un secret aléatoire local est créé au premier lancement (fichier ignoré par Git).
    $medlinkSecretFile = dirname(__DIR__) . '/medlink.secrets.php';
    if (!getenv('MEDLINK_API_SECRET') && !is_file($medlinkSecretFile)) {
        @file_put_contents($medlinkSecretFile, "<?php\nreturn '" . bin2hex(random_bytes(32)) . "';\n", LOCK_EX);
    }
    define('MEDLINK_API_SECRET', (string)(getenv('MEDLINK_API_SECRET') ?: (is_file($medlinkSecretFile) ? require $medlinkSecretFile : '')));
}
define('DEFAULT_ASSISTANCE_CALLBACK_URL', 'http://127.0.0.1' . str_replace(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '', str_replace('\\', '/', dirname(__DIR__))) . '/module_assistance/index.php?entity=rdv_sync&action=callback');

// Clé API Gemini optionnelle par défaut (peut aussi être définie depuis le Back Office)
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');

// Dossier de stockage local (configurations Clara & réclamations IA sans tables supplémentaires)
define('STORAGE_DIR', __DIR__ . '/storage');

// URL de base automatique du module (fonctionne dans htdocs/rendezvous ou sous-dossier)
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
define('BASE_URL', $scriptDir === '' ? '' : $scriptDir);

class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_NAME,
                DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                die(
                    '<div style="font-family:sans-serif;max-width:650px;margin:40px auto;padding:24px;border-left:4px solid #3f6660;background:#f2f5ee;color:#0f110d;border-radius:10px;">'
                    . '<h2 style="margin-top:0;color:#3f6660;">Erreur de connexion à la base de données</h2>'
                    . '<p>Vérifiez que MySQL est démarré et que vous avez importé <code>rendezvous.sql</code> dans phpMyAdmin (base <strong>' . htmlspecialchars(DB_NAME) . '</strong>).</p>'
                    . '<p><small>Détail technique : ' . htmlspecialchars($e->getMessage()) . '</small></p>'
                    . '</div>'
                );
            }
        }

        return self::$instance;
    }
}
