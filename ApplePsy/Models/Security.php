<?php
declare(strict_types=1);

/**
 * Sécurité du module Santé Mentale intégrée à MEDLINK.
 */
final class Security
{
    /**
     * MEDLINK démarre déjà la session depuis le config.php principal.
     */
    public static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    /**
     * Génération du token CSRF.
     */
    public static function csrfToken(): string
    {
        self::startSession();

        if (
            empty($_SESSION['apple_csrf_token'])
            || !is_string($_SESSION['apple_csrf_token'])
        ) {
            $_SESSION['apple_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['apple_csrf_token'];
    }

    public static function csrfField(): string
    {
        $token = htmlspecialchars(
            self::csrfToken(),
            ENT_QUOTES,
            'UTF-8'
        );

        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    /**
     * Vérification CSRF.
     */
    public static function verifyCsrf(?string $provided = null): void
    {
        self::startSession();

        $token = $provided
            ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

        $expected = $_SESSION['apple_csrf_token'] ?? '';

        if (
            !is_string($token)
            || !is_string($expected)
            || $expected === ''
            || !hash_equals($expected, $token)
        ) {
            http_response_code(403);
            exit('Jeton de sécurité CSRF invalide ou expiré. Veuillez actualiser la page.');
        }
    }

    /**
     * Récupère l'identifiant de l'utilisateur connecté à MEDLINK.
     */
    public static function currentPatientId(): ?int
    {
        self::startSession();

        $userId = $_SESSION['user_id'] ?? null;

        if (
            is_numeric($userId)
            && (int) $userId > 0
        ) {
            return (int) $userId;
        }

        return null;
    }

    /**
     * Vérifie si l'utilisateur connecté est administrateur MEDLINK.
     */
    public static function isAdmin(): bool
    {
        $userId = self::currentPatientId();

        if ($userId === null) {
            return false;
        }

        try {
            $db = Config::getConnexion();

            $sql = "SELECT type FROM users WHERE id = :id LIMIT 1";

            $stmt = $db->prepare($sql);
            $stmt->execute(['id' => $userId]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            return $user !== false
                && ($user['type'] ?? '') === 'admin';

        } catch (Throwable $e) {
            error_log('Erreur vérification administrateur Santé Mentale : ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Protège les pages Back Office.
     */
    public static function requireAdmin(): void
    {
        if (self::isAdmin()) {
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            http_response_code(403);
            exit('Accès réservé aux administrateurs MEDLINK.');
        }

        if (self::currentPatientId() === null) {
            header('Location: ' . BASE_URL . '/views/FrontOffice/login.php');
        } else {
            header('Location: ' . BASE_URL . '/views/FrontOffice/index.php');
        }

        exit;
    }

    /**
     * L'authentification administrateur est désormais gérée par MEDLINK.
     * Cette méthode est conservée temporairement pour compatibilité.
     */
    public static function loginAdmin(string $username, string $password): bool
    {
        return false;
    }

    /**
     * Ne détruit pas la session MEDLINK.
     */
    public static function logoutAdmin(): void
    {
        self::startSession();

        unset(
            $_SESSION['apple_admin_authenticated'],
            $_SESSION['apple_admin_role'],
            $_SESSION['apple_admin_user']
        );
    }

    /**
     * Enregistre un test créé dans la session courante.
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

        $_SESSION['apple_owned_tests'] = array_values(
            array_map('intval', $list)
        );
    }

    /**
     * Retourne les IDs des tests enregistrés dans la session.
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

        return array_values(
            array_filter(
                array_map('intval', $list),
                static fn(int $id): bool => $id > 0
            )
        );
    }

    /**
     * Vérifie que le test appartient à l'utilisateur connecté.
     */
    public static function ownsTest(array $test): bool
    {
        $patientId = self::currentPatientId();

        if ($patientId === null) {
            return false;
        }

        return (int) ($test['iduser'] ?? 0) === $patientId;
    }
}