<?php
declare(strict_types=1);

// Configuration autonome du module Santé Mentale (APPLE)
if (!defined('BASE_URL')) {
    define('BASE_URL', '.');
}
if (!class_exists('Config', false)) {
    final class Config
    {
        private static ?PDO $pdo = null;

        public static function getConnexion(): PDO
        {
            if (self::$pdo instanceof PDO) {
                return self::$pdo;
            }
            $host = getenv('APPLE_DB_HOST') ?: '127.0.0.1';
            $db   = getenv('APPLE_DB_NAME') ?: 'gestion_utilisateurs';
            $user = getenv('APPLE_DB_USER') ?: 'root';
            $pass = getenv('APPLE_DB_PASS') ?: '';
            $dsn  = "mysql:host={$host};dbname={$db};charset=utf8mb4";
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            return self::$pdo;
        }
    }
}

/**
 * Chargement du fichier .env d'ApplePsy.
 */
(static function (): void {
    $envFile = __DIR__ . DIRECTORY_SEPARATOR . '.env';

    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if (!is_array($lines)) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }

        [$key, $val] = explode('=', $trimmed, 2);

        $key = trim($key);
        $val = trim($val);

        if ($key === '') {
            continue;
        }

        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }

        if ((getenv($key) === false || getenv($key) === '') && empty($_ENV[$key])) {
            $_ENV[$key] = $val;
            $_SERVER[$key] = $val;
        }
    }
})();

/**
 * Lecture des variables d'environnement ApplePsy.
 */
function apple_env(string $key, string $default = ''): string
{
    $val = getenv($key);

    if ($val !== false && $val !== '') {
        return (string) $val;
    }

    if (!empty($_ENV[$key])) {
        return (string) $_ENV[$key];
    }

    if (!empty($_SERVER[$key])) {
        return (string) $_SERVER[$key];
    }

    return $default;
}

// Configuration IA
if (!defined('APPLE_AI_API_URL')) {
    define('APPLE_AI_API_URL', apple_env(
        'APPLE_AI_API_URL',
        'https://api.openai.com/v1/chat/completions'
    ));
}

if (!defined('APPLE_AI_API_KEY')) {
    define('APPLE_AI_API_KEY', apple_env('APPLE_AI_API_KEY', ''));
}

if (!defined('APPLE_AI_MODEL')) {
    define('APPLE_AI_MODEL', apple_env('APPLE_AI_MODEL', 'gpt-4o-mini'));
}

// À conserver provisoirement : nous adapterons ensuite
// l'authentification administrateur à celle de MEDLINK.
if (!defined('APPLE_ADMIN_USER')) {
    define('APPLE_ADMIN_USER', apple_env('APPLE_ADMIN_USER', 'admin'));
}

if (!defined('APPLE_ADMIN_PASSWORD_HASH')) {
    define(
        'APPLE_ADMIN_PASSWORD_HASH',
        apple_env(
            'APPLE_ADMIN_PASSWORD_HASH',
            '$2y$10$JHVMqL2shPc9wt7q.DU3se8X5khcIs8T/PhNBz.xUkKv5laUFNaqm'
        )
    );
}

// Stockage des bilans PDF
if (!defined('APPLE_PDF_STORAGE_DIR')) {
    define(
        'APPLE_PDF_STORAGE_DIR',
        __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'bilans'
    );
}

// Prénom et nom d'un patient, à partir de son compte.
if (!function_exists('patient_name')) {
    function patient_name($id): string
    {
        static $names = [];
        $id = (int) $id;
        if (!isset($names[$id])) {
            $query = Config::getConnexion()->prepare('SELECT first_name, last_name FROM users WHERE id = ?');
            $query->execute([$id]);
            $user = $query->fetch();
            $name = $user ? trim($user['first_name'] . ' ' . $user['last_name']) : '';
            // Compte supprimé : on garde le numéro pour pouvoir retrouver le dossier.
            $names[$id] = $name !== '' ? $name : 'Patient #' . $id;
        }
        return $names[$id];
    }
}

// Initiales du patient (« MM ») pour les pastilles des listes.
if (!function_exists('patient_initials')) {
    function patient_initials($id): string
    {
        $words = preg_split('/\s+/u', patient_name($id));
        $initials = mb_substr($words[0], 0, 1) . mb_substr(count($words) > 1 ? end($words) : '', 0, 1);
        return mb_strtoupper($initials);
    }
}
