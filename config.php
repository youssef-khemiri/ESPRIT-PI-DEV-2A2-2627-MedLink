<?php
declare(strict_types=1);

/**
 * Charge un fichier .env côté serveur (sans exposer les secrets au navigateur).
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
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        if ((getenv($key) === false || getenv($key) === '') && empty($_ENV[$key])) {
            $_ENV[$key] = $val;
            $_SERVER[$key] = $val;
        }
    }
})();

/**
 * Lit une variable d'environnement serveur (getenv, $_ENV, $_SERVER).
 */
function apple_env(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return (string)$val;
    }
    if (!empty($_ENV[$key])) {
        return (string)$_ENV[$key];
    }
    if (!empty($_SERVER[$key])) {
        return (string)$_SERVER[$key];
    }
    return $default;
}

final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $host = apple_env('APPLE_DB_HOST', 'localhost');
            $db   = apple_env('APPLE_DB_NAME', 'sante_mentale');
            $user = apple_env('APPLE_DB_USER', 'root');
            $pass = apple_env('APPLE_DB_PASS', ''); // XAMPP par défaut.
            $dsn  = "mysql:host={$host};dbname={$db};charset=utf8mb4";

            self::$connection = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$connection;
    }
}

// Configuration IA : renseigner ces variables dans l'environnement du serveur ou dans .env.
// Ne jamais placer une clé API dans le JavaScript ou dans un dépôt public.
if (!defined('APPLE_AI_API_URL')) {
    define('APPLE_AI_API_URL', apple_env('APPLE_AI_API_URL', 'https://api.openai.com/v1/chat/completions'));
}
if (!defined('APPLE_AI_API_KEY')) {
    define('APPLE_AI_API_KEY', apple_env('APPLE_AI_API_KEY', ''));
}
if (!defined('APPLE_AI_MODEL')) {
    define('APPLE_AI_MODEL', apple_env('APPLE_AI_MODEL', 'gpt-4o-mini'));
}

// Authentification Back Office (à surcharger via variables d'environnement ou .env).
if (!defined('APPLE_ADMIN_USER')) {
    define('APPLE_ADMIN_USER', apple_env('APPLE_ADMIN_USER', 'admin'));
}
if (!defined('APPLE_ADMIN_PASSWORD_HASH')) {
    define(
        'APPLE_ADMIN_PASSWORD_HASH',
        apple_env('APPLE_ADMIN_PASSWORD_HASH', '$2y$10$JHVMqL2shPc9wt7q.DU3se8X5khcIs8T/PhNBz.xUkKv5laUFNaqm')
    );
}

// Répertoire protégé de stockage des PDF générés.
if (!defined('APPLE_PDF_STORAGE_DIR')) {
    define('APPLE_PDF_STORAGE_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'bilans');
}
