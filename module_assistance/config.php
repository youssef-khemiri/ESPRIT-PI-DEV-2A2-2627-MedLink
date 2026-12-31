
<?php
if (!defined('ASSISTANCE_DB_HOST')) define('ASSISTANCE_DB_HOST', getenv('MEDLINK_DB_HOST') ?: '127.0.0.1');
if (!defined('ASSISTANCE_DB_NAME')) define('ASSISTANCE_DB_NAME', getenv('MEDLINK_ASSISTANCE_DB_NAME') ?: 'gestion_utilisateurs');
if (!defined('ASSISTANCE_DB_USER')) define('ASSISTANCE_DB_USER', getenv('MEDLINK_DB_USER') ?: 'root');
if (!defined('ASSISTANCE_DB_PASS')) define('ASSISTANCE_DB_PASS', getenv('MEDLINK_DB_PASS') !== false ? getenv('MEDLINK_DB_PASS') : '');

if (!defined('BASE_URL')) {
    $scriptDir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
    define('BASE_URL', $scriptDir !== '' ? $scriptDir : '/module_assistance');
}

if (!defined('AI_PROVIDER')) define('AI_PROVIDER', 'gemini');
if (!defined('AI_API_KEY')) define('AI_API_KEY', getenv('MEDLINK_AI_API_KEY') ?: '');
if (!defined('AI_MODEL')) define('AI_MODEL', 'gemini-3.5-flash-lite');

// Intégration sécurisée avec le module Rendez-vous
if (!defined('RDV_BASE_URL')) define('RDV_BASE_URL', 'http://127.0.0.1' . str_replace(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '', str_replace('\\', '/', dirname(__DIR__))) . '/module_rendezvous');
if (!defined('RDV_API_SEARCH_URL')) define('RDV_API_SEARCH_URL', RDV_BASE_URL . '/api/search-professionals.php');
if (!defined('RDV_BOOKING_URL')) define('RDV_BOOKING_URL', (string)parse_url(RDV_BASE_URL, PHP_URL_PATH) . '/index.php');
if (!defined('RDV_API_TIMEOUT')) define('RDV_API_TIMEOUT', 8);

// Secret API : aucune valeur secrète codée en dur.
if (!defined('MEDLINK_API_SECRET')) {
    // Installation neuve : un secret aléatoire local est créé au premier lancement (fichier ignoré par Git).
    $medlinkSecretFile = dirname(__DIR__) . '/medlink.secrets.php';
    if (!getenv('MEDLINK_API_SECRET') && !is_file($medlinkSecretFile)) {
        @file_put_contents($medlinkSecretFile, "<?php\nreturn '" . bin2hex(random_bytes(32)) . "';\n", LOCK_EX);
    }
    define('MEDLINK_API_SECRET', (string)(getenv('MEDLINK_API_SECRET') ?: (is_file($medlinkSecretFile) ? require $medlinkSecretFile : '')));
}
