<?php
declare(strict_types=1);

/**
 * Centralise la sécurité des sessions, CSRF, droits Back Office et isolation patient.
 */
final class Security
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['apple_csrf_token']) || !is_string($_SESSION['apple_csrf_token'])) {
            $_SESSION['apple_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['apple_csrf_token'];
    }

    public static function csrfField(): string
    {
        $token = htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    public static function verifyCsrf(?string $provided = null): void
    {
        self::startSession();
        $token = $provided
            ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

        $expected = $_SESSION['apple_csrf_token'] ?? '';
        if (!is_string($token) || !is_string($expected) || $expected === '' || !hash_equals($expected, $token)) {
            http_response_code(403);
            exit('Jeton de sécurité CSRF invalide ou expiré. Veuillez actualiser la page.');
        }
    }

    public static function isAdmin(): bool
    {
        self::startSession();
        return !empty($_SESSION['apple_admin_authenticated'])
            && ($_SESSION['apple_admin_role'] ?? '') === 'ADMIN';
    }

    public static function requireAdmin(): void
    {
        if (self::isAdmin()) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            http_response_code(403);
            exit('Authentification administrateur requise.');
        }
        header('Location: index.php?space=back&page=admin.login');
        exit;
    }

    public static function loginAdmin(string $username, string $password): bool
    {
        self::startSession();
        $userOk = hash_equals(APPLE_ADMIN_USER, trim($username));
        $passOk = password_verify($password, APPLE_ADMIN_PASSWORD_HASH);
        if (!$userOk || !$passOk) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['apple_admin_authenticated'] = true;
        $_SESSION['apple_admin_role'] = 'ADMIN';
        $_SESSION['apple_admin_user'] = APPLE_ADMIN_USER;
        return true;
    }

    public static function logoutAdmin(): void
    {
        self::startSession();
        unset(
            $_SESSION['apple_admin_authenticated'],
            $_SESSION['apple_admin_role'],
            $_SESSION['apple_admin_user']
        );
        session_regenerate_id(true);
    }

    /**
     * Retourne l'iduser fourni par l'authentification MEDLINK si présente, sinon null.
     */
    public static function currentPatientId(): ?int
    {
        self::startSession();
        if (isset($_SESSION['iduser']) && is_numeric($_SESSION['iduser']) && (int)$_SESSION['iduser'] > 0) {
            return (int)$_SESSION['iduser'];
        }
        if (isset($_SESSION['user']['iduser']) && is_numeric($_SESSION['user']['iduser']) && (int)$_SESSION['user']['iduser'] > 0) {
            return (int)$_SESSION['user']['iduser'];
        }
        return null;
    }

    /**
     * Enregistre un test créé dans la session courante (isolation sans table UTILISATEUR).
     */
    public static function registerOwnedTest(int $testId): void
    {
        self::startSession();
        if ($testId <= 0) {
            return;
        }
        $list = $_SESSION['apple_owned_tests'] ?? [];
        if (!is_array($list)) {
            $list = [];
        }
        if (!in_array($testId, $list, true)) {
            $list[] = $testId;
        }
        $_SESSION['apple_owned_tests'] = array_values(array_map('intval', $list));
    }

    /**
     * Liste des IDs de tests accessibles pour la session courante (mode autonome).
     *
     * @return int[]
     */
    public static function ownedTestIds(): array
    {
        self::startSession();
        $list = $_SESSION['apple_owned_tests'] ?? [];
        if (!is_array($list)) {
            return [];
        }
        return array_values(array_filter(array_map('intval', $list), static fn(int $id): bool => $id > 0));
    }

    public static function ownsTest(array $test): bool
    {
        $patientId = self::currentPatientId();
        if ($patientId !== null) {
            return (int)($test['iduser'] ?? 0) === $patientId;
        }
        return in_array((int)($test['idtest'] ?? 0), self::ownedTestIds(), true);
    }
}
