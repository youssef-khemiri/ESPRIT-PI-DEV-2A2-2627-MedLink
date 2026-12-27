<?php
/**
 * integration.php — Bridge between the Marketplace module and the team's User Module.
 *
 * Expected final layout:
 *   <root>/config.php
 *   <root>/controllers/UserController.php
 *   <root>/module_marketplace/Controllers/Integration/integration.php
 *
 * If the parent User Module files are absent (e.g. standalone folder), this
 * file returns immediately without modifying anything.
 */

$userModuleRoot       = dirname(__DIR__, 3);
$userModuleConfig     = $userModuleRoot . '/config.php';
$userModuleController = $userModuleRoot . '/controllers/UserController.php';

if (!is_file($userModuleConfig) || !is_file($userModuleController)) {
    return;
}

require_once $userModuleConfig;
require_once $userModuleController;

if (!function_exists('current_auth')) {
    /**
     * Adapt (new UserController())->currentUser() to the Marketplace auth contract.
     *
     * @return array{authenticated: bool, user_id: int, username: string, email: string, role: string}|null
     */
    function current_auth(): ?array
    {
        if (!class_exists('UserController')) {
            return null;
        }

        $user = (new UserController())->currentUser();
        if (!is_array($user) || empty($user['id'])) {
            return null;
        }

        $firstName = isset($user['first_name']) ? trim((string) $user['first_name']) : '';
        $lastName  = isset($user['last_name']) ? trim((string) $user['last_name']) : '';
        $username  = trim($firstName . ' ' . $lastName);
        $email     = isset($user['email']) ? trim((string) $user['email']) : '';
        $type      = isset($user['type']) ? strtolower(trim((string) $user['type'])) : 'normal';
        $role      = $type === 'admin' ? 'admin' : 'user';

        return [
            'authenticated' => true,
            'user_id'       => (int) $user['id'],
            'username'      => $username,
            'email'         => $email,
            'role'          => $role,
        ];
    }
}

if (!defined('MARKETPLACE_DEV_MODE')) {
    define('MARKETPLACE_DEV_MODE', false);
}

if (!defined('MARKETPLACE_LOGIN_URL') && class_exists('UserController')) {
    define('MARKETPLACE_LOGIN_URL', UserController::loginUrl());
}

if (!defined('MARKETPLACE_LOGOUT_URL') && defined('BASE_URL')) {
    define('MARKETPLACE_LOGOUT_URL', rtrim((string) BASE_URL, '/') . '/module_marketplace/index.php?page=logout');
}
