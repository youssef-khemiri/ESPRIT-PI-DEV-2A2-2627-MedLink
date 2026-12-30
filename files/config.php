<?php
/**
 * config.php — Configuration et connexion PDO à MySQL
 *
 * - Démarre une session sécurisée (cookie HttpOnly + SameSite, expiration après inactivité).
 * - Calcule BASE_URL (le dossier contient des espaces : "Template Projet Web").
 * - Crée automatiquement la base de données, la table `users` et un compte
 *   administrateur par défaut lors du tout premier chargement (XAMPP : root / sans mot de passe).
 */

// ---- Sécurité des sessions ----
const SESSION_TIMEOUT = 1800;   // déconnexion automatique après 30 minutes d'inactivité

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');   // refuse un identifiant de session inventé par le client
    ini_set('session.use_only_cookies', '1');  // jamais d'identifiant de session dans l'URL
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('MEDLINKSESSID');             // nom propre au projet (évite les conflits avec d'autres projets XAMPP)
    session_set_cookie_params([
        'lifetime' => 0,                       // cookie supprimé à la fermeture du navigateur
        'path'     => '/',
        'secure'   => $https,                  // envoyé uniquement en HTTPS quand le site est en HTTPS
        'httponly' => true,                    // inaccessible au JavaScript (protège du vol par XSS)
        'samesite' => 'Lax',                   // limite l'envoi du cookie depuis d'autres sites (CSRF)
    ]);
    session_start();
}

// Expiration par inactivité
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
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

// ---- Langue partagée (FR / AR / EN) entre tous les modules ----
if (isset($_GET['lang'])) {
    $reqLang = strtolower(trim((string) $_GET['lang']));
    if (in_array($reqLang, ['fr', 'ar', 'en'], true)) {
        $_SESSION['lang'] = $reqLang;
    }
}
if (empty($_SESSION['lang']) || !in_array($_SESSION['lang'], ['fr', 'ar', 'en'], true)) {
    $_SESSION['lang'] = 'fr';
}

// En-têtes de sécurité HTTP
header('X-Frame-Options: SAMEORIGIN');         // empêche l'affichage du site dans une iframe étrangère (clickjacking)
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// ---- BASE_URL : chemin web du projet, ex. /Template%20Projet%20Web ----
$docRoot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$projDir = str_replace('\\', '/', __DIR__);
$relPath = ($docRoot !== '' && stripos($projDir, $docRoot) === 0) ? substr($projDir, strlen($docRoot)) : '';
if (!defined('BASE_URL')) { define('BASE_URL', implode('/', array_map('rawurlencode', explode('/', $relPath)))); }

class Config
{
    private const HOST    = '127.0.0.1';
    private const DB_NAME = 'gestion_utilisateurs';
    private const USER    = 'root';
    private const PASS    = '';

    // Compte administrateur créé automatiquement si la table est vide (à changer ensuite via le Back Office)
    private const DEFAULT_ADMIN_EMAIL    = 'admin@gmail.com';
    private const DEFAULT_ADMIN_PASSWORD = 'admin';

    private static ?PDO $pdo = null;
    private static ?array $gatewayConfig = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            try {
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];

                try {
                    $pdo = new PDO(self::dsn(true), self::USER, self::PASS, $options);
                } catch (PDOException $e) {
                    // 1049 = base inconnue : première exécution, on la crée
                    if ((int) $e->getCode() !== 1049) {
                        throw $e;
                    }
                    $server = new PDO(self::dsn(false), self::USER, self::PASS, $options);
                    $server->exec('CREATE DATABASE IF NOT EXISTS `' . self::DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
                    $pdo = new PDO(self::dsn(true), self::USER, self::PASS, $options);
                }

                self::install($pdo);
                self::$pdo = $pdo;
            } catch (PDOException $e) {
                die('Erreur de connexion à la base de données : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
                    . '<br>Vérifiez que MySQL est démarré dans XAMPP.');
            }
        }
        return self::$pdo;
    }

    private static function dsn(bool $withDb): string
    {
        return 'mysql:host=' . self::HOST . ($withDb ? ';dbname=' . self::DB_NAME : '') . ';charset=utf8mb4';
    }

    /** Crée la table si besoin (colonnes téléphone et photo incluses) et insère l'administrateur par défaut quand elle est vide. */
    private static function install(PDO $pdo): void
    {
        // MODIF feat(database): ajout des colonnes `phone` (téléphone) et `photo` (photo de profil) dans la table users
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

        // MODIF feat(database): migration automatique — ajoute phone/photo si la table existait déjà sans ces colonnes
        // Base créée avant l'ajout du téléphone / de la photo de profil : on ajoute les colonnes manquantes
        $newColumns = [
            'phone' => 'VARCHAR(20) NULL DEFAULT NULL AFTER `age`',
            'photo' => 'VARCHAR(255) NULL DEFAULT NULL AFTER `type`',
        ];
        foreach ($newColumns as $name => $definition) {
            if (!$pdo->query("SHOW COLUMNS FROM `users` LIKE '" . $name . "'")->fetch()) {
                $pdo->exec('ALTER TABLE `users` ADD `' . $name . '` ' . $definition);
            }
        }

        if ((int) $pdo->query('SELECT COUNT(*) FROM `users`')->fetchColumn() === 0) {
            $stmt = $pdo->prepare('INSERT INTO `users` (first_name, last_name, email, age, password, type)
                                   VALUES (:fn, :ln, :em, :age, :pw, :type)');
            $stmt->execute([
                ':fn'   => 'Admin',
                ':ln'   => 'MEDLINK',
                ':em'   => self::DEFAULT_ADMIN_EMAIL,
                ':age'  => 30,
                ':pw'   => self::DEFAULT_ADMIN_PASSWORD,
                ':type' => 'admin',
            ]);
        }
    }

    /**
     * Retourne la configuration centralisée de l'API Gateway MEDLINK.
     */
    public static function getGatewayConfig(): array
    {
        if (self::$gatewayConfig === null) {
            self::$gatewayConfig = self::buildDefaultGatewayConfig();
        }
        return self::$gatewayConfig;
    }

    /**
     * Configuration intégrée de l'API Gateway MEDLINK.
     */
    public static function buildDefaultGatewayConfig(): array
    {
        $env = strtolower((string) (getenv('MEDLINK_ENV') ?: getenv('APP_ENV') ?: 'local'));
        if (!in_array($env, ['local', 'production'], true)) {
            $env = 'local';
        }

        $secretsFile = __DIR__ . '/gateway.secrets.php';
        $fileSecrets = is_file($secretsFile) ? (require $secretsFile) : [];
        if (!is_array($fileSecrets)) {
            $fileSecrets = [];
        }

        $moduleKey = static function (string $moduleId) use ($fileSecrets): string {
            $envName = 'MEDLINK_MODULE_KEY_' . strtoupper(str_replace('-', '_', $moduleId));
            $fromEnv = getenv($envName);
            if (is_string($fromEnv) && $fromEnv !== '') {
                return $fromEnv;
            }
            return (string) ($fileSecrets['module_keys'][$moduleId] ?? '');
        };

        $tokenSecret = getenv('MEDLINK_GATEWAY_TOKEN_SECRET');
        if (!is_string($tokenSecret) || $tokenSecret === '') {
            $tokenSecret = (string) ($fileSecrets['token_secret'] ?? '');
        }

        $envProfiles = [
            'local' => [
                'debug'               => false,
                'strict_https'        => false,
                'require_hmac'        => false,
                'timestamp_ttl'       => 300,
                'token_ttl'           => 3600,
                'forward_timeout_sec' => 8,
                'allowed_origins'     => ['http://localhost', 'http://127.0.0.1'],
            ],
            'production' => [
                'debug'               => false,
                'strict_https'        => true,
                'require_hmac'        => true,
                'timestamp_ttl'       => 180,
                'token_ttl'           => 1800,
                'forward_timeout_sec' => 5,
                'allowed_origins'     => array_values(array_filter(array_map('trim', explode(',', (string) (getenv('MEDLINK_ALLOWED_ORIGINS') ?: ''))))),
            ],
        ];

        return [
            'environment' => $env,
            'gateway'     => array_merge($envProfiles[$env], [
                'version'      => 'v1',
                'module_self'  => 'user',
                'token_secret' => $tokenSecret,
            ]),
            'modules'     => [
                'user' => [
                    'id'              => 'user',
                    'name'            => 'Module User & Authentification',
                    'status'          => 'active',
                    'local'           => true,
                    'base_url'        => (string) (getenv('MEDLINK_MODULE_USER_URL') ?: ''),
                    'auth'            => ['api_key' => $moduleKey('user')],
                    'endpoints'       => ['health', 'registry/modules', 'auth/login', 'auth/verify', 'auth/session', 'auth/permissions', 'profile', 'users', 'users/by-email'],
                    'allowed_targets' => ['nutrition', 'marketplace', 'dons', 'sante_mentale', 'assistance', 'rendez_vous'],
                    'allowed_scopes'  => ['*'],
                ],
                'nutrition' => [
                    'id'              => 'nutrition',
                    'name'            => 'Module Nutrition',
                    'status'          => (string) (getenv('MEDLINK_MODULE_NUTRITION_STATUS') ?: 'active'),
                    'local'           => false,
                    'base_url'        => (string) (getenv('MEDLINK_MODULE_NUTRITION_URL') ?: ''),
                    'auth'            => ['api_key' => $moduleKey('nutrition')],
                    'endpoints'       => ['plans', 'suivi'],
                    'allowed_targets' => ['user'],
                    'allowed_scopes'  => ['auth:verify', 'auth:session', 'auth:permissions', 'users:read'],
                ],
                'marketplace' => [
                    'id'              => 'marketplace',
                    'name'            => 'Module Marketplace',
                    'status'          => (string) (getenv('MEDLINK_MODULE_MARKETPLACE_STATUS') ?: 'active'),
                    'local'           => false,
                    'base_url'        => (string) (getenv('MEDLINK_MODULE_MARKETPLACE_URL') ?: ''),
                    'auth'            => ['api_key' => $moduleKey('marketplace')],
                    'endpoints'       => ['products', 'orders'],
                    'allowed_targets' => ['user'],
                    'allowed_scopes'  => ['auth:verify', 'auth:session', 'auth:permissions', 'users:read'],
                ],
                'dons' => [
                    'id'              => 'dons',
                    'name'            => 'Module Dons',
                    'status'          => (string) (getenv('MEDLINK_MODULE_DONS_STATUS') ?: 'active'),
                    'local'           => false,
                    'base_url'        => (string) (getenv('MEDLINK_MODULE_DONS_URL') ?: ''),
                    'auth'            => ['api_key' => $moduleKey('dons')],
                    'endpoints'       => ['campaigns', 'donations'],
                    'allowed_targets' => ['user'],
                    'allowed_scopes'  => ['auth:verify', 'auth:session', 'auth:permissions', 'users:read'],
                ],
                'sante_mentale' => [
                    'id'              => 'sante_mentale',
                    'name'            => 'Module Santé mentale',
                    'status'          => (string) (getenv('MEDLINK_MODULE_SANTE_MENTALE_STATUS') ?: 'active'),
                    'local'           => false,
                    'base_url'        => (string) (getenv('MEDLINK_MODULE_SANTE_MENTALE_URL') ?: ''),
                    'auth'            => ['api_key' => $moduleKey('sante_mentale')],
                    'endpoints'       => ['resources', 'sessions'],
                    'allowed_targets' => ['user'],
                    'allowed_scopes'  => ['auth:verify', 'auth:session', 'auth:permissions', 'users:read'],
                ],
                'assistance' => [
                    'id'              => 'assistance',
                    'name'            => 'Module Demande d\'assistance',
                    'status'          => (string) (getenv('MEDLINK_MODULE_ASSISTANCE_STATUS') ?: 'active'),
                    'local'           => false,
                    'base_url'        => (string) (getenv('MEDLINK_MODULE_ASSISTANCE_URL') ?: ''),
                    'auth'            => ['api_key' => $moduleKey('assistance')],
                    'endpoints'       => ['requests', 'tickets'],
                    'allowed_targets' => ['user'],
                    'allowed_scopes'  => ['auth:verify', 'auth:session', 'auth:permissions', 'users:read', 'users:read_list'],
                ],
                'rendez_vous' => [
                    'id'              => 'rendez_vous',
                    'name'            => 'Module Rendez-vous',
                    'status'          => (string) (getenv('MEDLINK_MODULE_RENDEZ_VOUS_STATUS') ?: 'active'),
                    'local'           => false,
                    'base_url'        => (string) (getenv('MEDLINK_MODULE_RENDEZ_VOUS_URL') ?: ''),
                    'auth'            => ['api_key' => $moduleKey('rendez_vous')],
                    'endpoints'       => ['appointments', 'slots'],
                    'allowed_targets' => ['user'],
                    'allowed_scopes'  => ['auth:verify', 'auth:session', 'auth:permissions', 'users:read'],
                ],
            ],
            'user_endpoints' => [
                'health'           => ['methods' => ['GET'], 'auth_mode' => 'public', 'scope' => null],
                'registry/modules' => ['methods' => ['GET'], 'auth_mode' => 'module_or_admin', 'scope' => null],
                'auth/login'       => ['methods' => ['POST'], 'auth_mode' => 'public', 'scope' => null],
                'auth/verify'      => ['methods' => ['POST'], 'auth_mode' => 'module_or_user', 'scope' => 'auth:verify'],
                'auth/session'     => ['methods' => ['GET', 'POST'], 'auth_mode' => 'module_or_user', 'scope' => 'auth:session'],
                'auth/permissions' => ['methods' => ['POST'], 'auth_mode' => 'module_or_user', 'scope' => 'auth:permissions'],
                'profile'          => ['methods' => ['GET'], 'auth_mode' => 'user', 'scope' => null],
                'users'            => ['methods' => ['GET'], 'auth_mode' => 'module_or_admin', 'scope' => 'users:read_list'],
                'users/show'       => ['methods' => ['GET'], 'auth_mode' => 'module_or_user', 'scope' => 'users:read'],
                'users/by-email'   => ['methods' => ['GET'], 'auth_mode' => 'module_or_admin', 'scope' => 'users:read'],
            ],
        ];
    }

    /** Retourne une instance configurée de l'API Gateway MEDLINK. */
    public static function gateway(): ApiGatewayController
    {
        return new ApiGatewayController(self::getGatewayConfig());
    }

    /** Point d'entrée HTTP direct pour l'API Gateway. */
    public static function handleGatewayRequest(): void
    {
        self::gateway()->handleRequest();
    }
}

/* ============================================================================
 * API GATEWAY MEDLINK — Registre, Contrôle d'accès & Routeur centralisé
 * ============================================================================ */

/**
 * Registre centralisé des modules MEDLINK.
 */
class ModuleRegistry
{
    /** @var array<string, array<string, mixed>> */
    private array $modules = [];

    /**
     * @param array<string, array<string, mixed>> $modules
     */
    public function __construct(array $modules = [])
    {
        foreach ($modules as $id => $definition) {
            if (is_array($definition)) {
                $this->registerModule((string) ($definition['id'] ?? $id), $definition);
            }
        }
    }

    public function registerModule(string $id, array $definition): void
    {
        $normalizedId = $this->normalizeId($id);
        if ($normalizedId === '') {
            throw new InvalidArgumentException('L\'identifiant du module ne peut pas être vide.');
        }

        $this->modules[$normalizedId] = [
            'id'              => $normalizedId,
            'name'            => (string) ($definition['name'] ?? $normalizedId),
            'status'          => strtolower((string) ($definition['status'] ?? 'inactive')),
            'local'           => (bool) ($definition['local'] ?? false),
            'base_url'        => rtrim((string) ($definition['base_url'] ?? ''), '/'),
            'auth'            => is_array($definition['auth'] ?? null) ? $definition['auth'] : ['api_key' => ''],
            'endpoints'       => array_values(array_map('strval', (array) ($definition['endpoints'] ?? []))),
            'allowed_targets' => array_values(array_map([$this, 'normalizeId'], (array) ($definition['allowed_targets'] ?? []))),
            'allowed_scopes'  => array_values(array_map('strval', (array) ($definition['allowed_scopes'] ?? []))),
        ];
    }

    public function hasModule(string $id): bool
    {
        return isset($this->modules[$this->normalizeId($id)]);
    }

    public function getModule(string $id): ?array
    {
        $normalizedId = $this->normalizeId($id);
        return $this->modules[$normalizedId] ?? null;
    }

    public function isActive(string $id): bool
    {
        $module = $this->getModule($id);
        return $module !== null && $module['status'] === 'active';
    }

    /**
     * Retourne la liste des modules sans aucune donnée secrète (ex. api_key).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPublicModules(): array
    {
        $list = [];
        foreach ($this->modules as $module) {
            $list[] = [
                'id'              => $module['id'],
                'name'            => $module['name'],
                'status'          => $module['status'],
                'local'           => $module['local'],
                'endpoints'       => $module['endpoints'],
                'allowed_targets' => $module['allowed_targets'],
            ];
        }
        return $list;
    }

    public function hasEndpoint(string $moduleId, string $endpoint): bool
    {
        $module = $this->getModule($moduleId);
        if ($module === null) {
            return false;
        }
        $cleanEndpoint = trim($endpoint, '/');
        if (in_array('*', $module['endpoints'], true)) {
            return true;
        }
        if (in_array($cleanEndpoint, $module['endpoints'], true)) {
            return true;
        }
        $prefix = explode('/', $cleanEndpoint)[0] ?? '';
        return $prefix !== '' && in_array($prefix, $module['endpoints'], true);
    }

    public function canCommunicate(string $sourceModule, string $targetModule, ?string $requiredScope = null): bool
    {
        $sourceId = $this->normalizeId($sourceModule);
        $targetId = $this->normalizeId($targetModule);

        $source = $this->getModule($sourceId);
        $target = $this->getModule($targetId);

        if ($source === null || $target === null) {
            return false;
        }
        if ($source['status'] !== 'active' || $target['status'] !== 'active') {
            return false;
        }

        if ($sourceId !== $targetId) {
            $targets = $source['allowed_targets'];
            if (!in_array('*', $targets, true) && !in_array($targetId, $targets, true)) {
                return false;
            }
        }

        if ($requiredScope !== null && $requiredScope !== '') {
            $scopes = $source['allowed_scopes'];
            if (!in_array('*', $scopes, true) && !in_array($requiredScope, $scopes, true)) {
                return false;
            }
        }

        return true;
    }

    public function verifyModuleKey(string $moduleId, string $providedKey): bool
    {
        $module = $this->getModule($moduleId);
        if ($module === null || $module['status'] !== 'active') {
            return false;
        }
        $expectedKey = (string) ($module['auth']['api_key'] ?? '');
        if ($expectedKey === '' || $providedKey === '') {
            return false;
        }
        return hash_equals($expectedKey, $providedKey);
    }

    private function normalizeId(string $id): string
    {
        $clean = strtolower(trim($id));
        return preg_replace('/[^a-z0-9_-]/', '', $clean) ?? '';
    }
}

/**
 * Contrôle d'accès et authentification de l'API Gateway.
 */
class AccessController
{
    private ModuleRegistry $registry;
    private UserController $userController;
    private array $gatewayConfig;

    public function __construct(ModuleRegistry $registry, UserController $userController, array $gatewayConfig)
    {
        $this->registry       = $registry;
        $this->userController = $userController;
        $this->gatewayConfig  = $gatewayConfig;
    }

    public function authorize(
        array $headers,
        string $method,
        string $path,
        string $rawBody,
        array $endpointRule,
        string $targetModule = 'user'
    ): array {
        $authMode = (string) ($endpointRule['auth_mode'] ?? 'module_or_admin');
        $scope    = $endpointRule['scope'] ?? null;

        $moduleAuth = $this->authenticateModule($headers, $method, $path, $rawBody);
        $userAuth   = $this->authenticateUser($headers);

        $actor = [
            'type'   => 'anonymous',
            'module' => $moduleAuth['authenticated'] ? $moduleAuth['module_id'] : null,
            'user'   => $userAuth['authenticated'] ? $userAuth['user'] : null,
        ];

        if ($authMode === 'public') {
            return $this->allow($actor);
        }

        if ($moduleAuth['attempted'] && !$moduleAuth['authenticated']) {
            return $this->deny(401, $moduleAuth['code'], $moduleAuth['message'], $actor);
        }

        if ($userAuth['attempted'] && !$userAuth['authenticated']) {
            return $this->deny(401, $userAuth['code'], $userAuth['message'], $actor);
        }

        if ($authMode === 'module') {
            if (!$moduleAuth['authenticated']) {
                return $this->deny(401, 'MODULE_AUTH_REQUIRED', 'Authentification inter-module requise.', $actor);
            }
            if (!$this->registry->canCommunicate($moduleAuth['module_id'], $targetModule, $scope)) {
                return $this->deny(403, 'MODULE_FORBIDDEN', 'Ce module n\'est pas autorisé à accéder à cette ressource.', $actor);
            }
            $actor['type'] = 'module';
            return $this->allow($actor);
        }

        if ($authMode === 'user') {
            if (!$userAuth['authenticated']) {
                return $this->deny(401, 'USER_AUTH_REQUIRED', 'Authentification utilisateur requise.', $actor);
            }
            $actor['type'] = 'user';
            return $this->allow($actor);
        }

        if ($authMode === 'admin') {
            if (!$userAuth['authenticated']) {
                return $this->deny(401, 'USER_AUTH_REQUIRED', 'Authentification administrateur requise.', $actor);
            }
            if (($userAuth['user']['type'] ?? '') !== User::TYPE_ADMIN) {
                return $this->deny(403, 'ADMIN_REQUIRED', 'Accès réservé aux administrateurs.', $actor);
            }
            $actor['type'] = 'admin';
            return $this->allow($actor);
        }

        if ($authMode === 'module_or_user') {
            if ($moduleAuth['authenticated']) {
                if (!$this->registry->canCommunicate($moduleAuth['module_id'], $targetModule, $scope)) {
                    return $this->deny(403, 'MODULE_FORBIDDEN', 'Ce module n\'est pas autorisé à accéder à cette ressource.', $actor);
                }
                $actor['type'] = 'module';
                return $this->allow($actor);
            }
            if ($userAuth['authenticated']) {
                $actor['type'] = ($userAuth['user']['type'] ?? '') === User::TYPE_ADMIN ? 'admin' : 'user';
                return $this->allow($actor);
            }
            return $this->deny(401, 'AUTH_REQUIRED', 'Authentification requise (module ou utilisateur).', $actor);
        }

        if ($moduleAuth['authenticated']) {
            if (!$this->registry->canCommunicate($moduleAuth['module_id'], $targetModule, $scope)) {
                return $this->deny(403, 'MODULE_FORBIDDEN', 'Ce module n\'est pas autorisé à accéder à cette ressource.', $actor);
            }
            $actor['type'] = 'module';
            return $this->allow($actor);
        }
        if ($userAuth['authenticated']) {
            if (($userAuth['user']['type'] ?? '') !== User::TYPE_ADMIN) {
                return $this->deny(403, 'ADMIN_REQUIRED', 'Accès réservé aux administrateurs ou aux modules autorisés.', $actor);
            }
            $actor['type'] = 'admin';
            return $this->allow($actor);
        }

        return $this->deny(401, 'AUTH_REQUIRED', 'Authentification requise.', $actor);
    }

    public function canAccessUserResource(array $actor, int $targetUserId): bool
    {
        if ($actor['type'] === 'admin' || $actor['type'] === 'module') {
            return true;
        }
        if ($actor['type'] === 'user' && isset($actor['user']['id'])) {
            return (int) $actor['user']['id'] === $targetUserId;
        }
        return false;
    }

    public function hasPermission(array $user, string $permission): bool
    {
        $type = (string) ($user['type'] ?? User::TYPE_NORMAL);
        if ($type === User::TYPE_ADMIN) {
            return true;
        }

        $normalPermissions = [
            'access_frontoffice',
            'profile:read',
            'profile:update',
            'profile:delete',
            'chat:use',
            'role:normal',
        ];

        return in_array($permission, $normalPermissions, true);
    }

    public function issueUserToken(array $user): ?string
    {
        $secret = (string) ($this->gatewayConfig['token_secret'] ?? '');
        if ($secret === '') {
            return null;
        }

        $now = time();
        $ttl = max(60, (int) ($this->gatewayConfig['token_ttl'] ?? 3600));

        $header  = $this->base64UrlEncode((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $this->base64UrlEncode((string) json_encode([
            'sub'  => (int) $user['id'],
            'role' => (string) ($user['type'] ?? User::TYPE_NORMAL),
            'iat'  => $now,
            'exp'  => $now + $ttl,
            'iss'  => 'medlink-user-gateway',
        ]));

        $signature = $this->base64UrlEncode(hash_hmac('sha256', $header . '.' . $payload, $secret, true));
        return $header . '.' . $payload . '.' . $signature;
    }

    public function verifyUserToken(string $token): ?array
    {
        $secret = (string) ($this->gatewayConfig['token_secret'] ?? '');
        if ($secret === '' || $token === '') {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $expectedSig = $this->base64UrlEncode(hash_hmac('sha256', $headerB64 . '.' . $payloadB64, $secret, true));
        if (!hash_equals($expectedSig, $sigB64)) {
            return null;
        }

        $payloadJson = $this->base64UrlDecode($payloadB64);
        $payload     = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            return null;
        }

        if (!isset($payload['sub'], $payload['exp']) || (int) $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    public function authenticateModule(array $headers, string $method, string $path, string $rawBody): array
    {
        $moduleId  = trim($this->header($headers, 'X-Module-Id'));
        $moduleKey = trim($this->header($headers, 'X-Module-Key'));

        if ($moduleId === '' && $moduleKey === '') {
            return ['attempted' => false, 'authenticated' => false, 'module_id' => null, 'code' => '', 'message' => ''];
        }

        if ($moduleId === '' || $moduleKey === '') {
            return ['attempted' => true, 'authenticated' => false, 'module_id' => null, 'code' => 'INVALID_MODULE_HEADERS', 'message' => 'En-têtes X-Module-Id et X-Module-Key requis.'];
        }

        if (!$this->registry->verifyModuleKey($moduleId, $moduleKey)) {
            return ['attempted' => true, 'authenticated' => false, 'module_id' => null, 'code' => 'INVALID_MODULE_CREDENTIALS', 'message' => 'Identifiants de module invalides ou module inactif.'];
        }

        $requireHmac = (bool) ($this->gatewayConfig['require_hmac'] ?? false);
        $signature   = trim($this->header($headers, 'X-Module-Signature'));
        $timestamp   = trim($this->header($headers, 'X-Module-Timestamp'));

        if ($requireHmac || $signature !== '' || $timestamp !== '') {
            if ($signature === '' || !ctype_digit($timestamp)) {
                return ['attempted' => true, 'authenticated' => false, 'module_id' => null, 'code' => 'INVALID_MODULE_SIGNATURE', 'message' => 'Signature HMAC et horodatage valides requis.'];
            }

            $ttl = max(30, (int) ($this->gatewayConfig['timestamp_ttl'] ?? 300));
            if (abs(time() - (int) $timestamp) > $ttl) {
                return ['attempted' => true, 'authenticated' => false, 'module_id' => null, 'code' => 'EXPIRED_MODULE_TIMESTAMP', 'message' => 'Requête inter-module expirée.'];
            }

            $module = $this->registry->getModule($moduleId);
            $secret = (string) ($module['auth']['api_key'] ?? '');
            $canonical = strtoupper($method) . "\n" . $path . "\n" . $timestamp . "\n" . hash('sha256', $rawBody);
            $expected  = hash_hmac('sha256', $canonical, $secret);

            if (!hash_equals($expected, strtolower($signature))) {
                return ['attempted' => true, 'authenticated' => false, 'module_id' => null, 'code' => 'INVALID_MODULE_SIGNATURE', 'message' => 'Signature inter-module invalide.'];
            }
        }

        return ['attempted' => true, 'authenticated' => true, 'module_id' => strtolower($moduleId), 'code' => '', 'message' => ''];
    }

    public function authenticateUser(array $headers): array
    {
        $authHeader = trim($this->header($headers, 'Authorization'));
        if ($authHeader !== '') {
            if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) {
                return ['attempted' => true, 'authenticated' => false, 'user' => null, 'code' => 'INVALID_AUTH_HEADER', 'message' => 'Format Authorization Bearer invalide.'];
            }
            $payload = $this->verifyUserToken(trim($m[1]));
            if ($payload === null) {
                return ['attempted' => true, 'authenticated' => false, 'user' => null, 'code' => 'INVALID_OR_EXPIRED_TOKEN', 'message' => 'Jeton utilisateur invalide ou expiré.'];
            }
            $user = $this->userController->findById((int) $payload['sub']);
            if ($user === null) {
                return ['attempted' => true, 'authenticated' => false, 'user' => null, 'code' => 'USER_NOT_FOUND', 'message' => 'Compte utilisateur introuvable.'];
            }
            return ['attempted' => true, 'authenticated' => true, 'user' => $user, 'code' => '', 'message' => ''];
        }

        $sessionUser = $this->userController->currentUser();
        if ($sessionUser !== null) {
            return ['attempted' => true, 'authenticated' => true, 'user' => $sessionUser, 'code' => '', 'message' => ''];
        }

        return ['attempted' => false, 'authenticated' => false, 'user' => null, 'code' => '', 'message' => ''];
    }

    private function allow(array $actor): array
    {
        return [
            'allowed' => true,
            'status'  => 200,
            'code'    => 'OK',
            'message' => 'Autorisé',
            'actor'   => $actor,
        ];
    }

    private function deny(int $status, string $code, string $message, array $actor): array
    {
        return [
            'allowed' => false,
            'status'  => $status,
            'code'    => $code,
            'message' => $message,
            'actor'   => $actor,
        ];
    }

    private function header(array $headers, string $name): string
    {
        $target = strtolower($name);
        foreach ($headers as $k => $v) {
            if (strtolower((string) $k) === $target) {
                return is_array($v) ? (string) ($v[0] ?? '') : (string) $v;
            }
        }
        return '';
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}

/**
 * Point d'entrée API Gateway centralisé (intégré dans config.php pour préserver une architecture MVC stricte).
 */
class ApiGatewayController
{
    private array $config;
    private UserController $userController;
    private ModuleRegistry $registry;
    private AccessController $access;

    public function __construct(
        ?array $config = null,
        ?UserController $userController = null,
        ?ModuleRegistry $registry = null,
        ?AccessController $access = null
    ) {
        if (!class_exists('User', false)) {
            require_once __DIR__ . '/models/User.php';
        }
        if (!class_exists('UserController', false)) {
            require_once __DIR__ . '/controllers/UserController.php';
        }

        $this->config         = $config ?? Config::getGatewayConfig();
        $this->userController = $userController ?? new UserController();
        $this->registry       = $registry ?? new ModuleRegistry((array) ($this->config['modules'] ?? []));
        $this->access         = $access ?? new AccessController(
            $this->registry,
            $this->userController,
            (array) ($this->config['gateway'] ?? [])
        );
    }

    public function handleRequest(): void
    {
        $rawBody = (string) file_get_contents('php://input');
        $request = [
            'method'    => strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            'path_info' => (string) ($_SERVER['PATH_INFO'] ?? ''),
            'query'     => $_GET,
            'post'      => $_POST,
            'headers'   => $this->collectHeaders(),
            'raw_body'  => $rawBody,
        ];

        $response = $this->processRequest($request);

        http_response_code($response['status']);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        foreach ($response['headers'] as $name => $value) {
            header($name . ': ' . $value);
        }

        echo json_encode($response['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function processRequest(array $request): array
    {
        $requestId = bin2hex(random_bytes(8));
        $method    = strtoupper((string) ($request['method'] ?? 'GET'));
        $headers   = (array) ($request['headers'] ?? []);
        $query     = (array) ($request['query'] ?? []);
        $post      = (array) ($request['post'] ?? []);
        $rawBody   = (string) ($request['raw_body'] ?? '');
        $pathInfo  = (string) ($request['path_info'] ?? '');

        $parsed = $this->parseRoute($pathInfo, $query);
        $module = $parsed['module'];
        $endpoint = $parsed['endpoint'];
        $params = $parsed['params'];

        try {
            if (!empty($this->config['gateway']['strict_https'])) {
                $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
                if (!$isHttps) {
                    return $this->errorResponse(403, 'HTTPS_REQUIRED', 'HTTPS est requis en environnement de production.', $module, $endpoint, $requestId);
                }
            }

            if ($method === 'OPTIONS') {
                return [
                    'status'  => 204,
                    'headers' => ['Allow' => 'GET, POST, OPTIONS'],
                    'body'    => [],
                ];
            }

            $bodyData = $post;
            if ($rawBody !== '') {
                $contentType = strtolower($this->getHeader($headers, 'Content-Type'));
                if ($contentType === '' || str_contains($contentType, 'application/json')) {
                    $decoded = json_decode($rawBody, true);
                    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                        return $this->errorResponse(400, 'INVALID_JSON', 'Le corps de la requête JSON est invalide.', $module, $endpoint, $requestId);
                    }
                    $bodyData = $decoded;
                }
            }

            if (!$this->registry->hasModule($module)) {
                return $this->errorResponse(404, 'MODULE_NOT_FOUND', 'Module inconnu dans le registre MEDLINK.', $module, $endpoint, $requestId);
            }

            if (!$this->registry->isActive($module)) {
                return $this->errorResponse(503, 'MODULE_UNAVAILABLE', 'Le module cible est actuellement indisponible.', $module, $endpoint, $requestId);
            }

            if ($module !== 'user') {
                return $this->handleExternalModule($module, $endpoint, $method, $headers, $rawBody, $query, $requestId);
            }

            $routeKey = $endpoint;
            if (preg_match('#^users/(\d+)$#', $endpoint, $m)) {
                $routeKey = 'users/show';
                $params['id'] = (int) $m[1];
            } elseif ($endpoint === 'users' && isset($query['id'])) {
                $routeKey = 'users/show';
                $params['id'] = (int) $query['id'];
            }

            $userEndpoints = (array) ($this->config['user_endpoints'] ?? []);
            if (!isset($userEndpoints[$routeKey])) {
                return $this->errorResponse(404, 'ENDPOINT_NOT_FOUND', 'Endpoint introuvable sur le module User.', $module, $endpoint, $requestId);
            }

            $rule = $userEndpoints[$routeKey];
            $allowedMethods = (array) ($rule['methods'] ?? ['GET']);
            if (!in_array($method, $allowedMethods, true)) {
                return $this->errorResponse(
                    405,
                    'METHOD_NOT_ALLOWED',
                    'Méthode HTTP non autorisée pour cet endpoint.',
                    $module,
                    $endpoint,
                    $requestId,
                    [],
                    ['Allow' => implode(', ', $allowedMethods)]
                );
            }

            $canonicalPath = '/' . ltrim($module . '/' . $endpoint, '/');
            $authResult = $this->access->authorize($headers, $method, $canonicalPath, $rawBody, $rule, 'user');
            if (!$authResult['allowed']) {
                return $this->errorResponse(
                    $authResult['status'],
                    $authResult['code'],
                    $authResult['message'],
                    $module,
                    $endpoint,
                    $requestId
                );
            }

            $actor = $authResult['actor'];

            return $this->dispatchUserEndpoint($routeKey, $endpoint, $params, $query, $bodyData, $headers, $actor, $requestId);
        } catch (Throwable $e) {
            return $this->errorResponse(
                500,
                'INTERNAL_ERROR',
                'Une erreur interne est survenue lors du traitement de la requête.',
                $module,
                $endpoint,
                $requestId
            );
        }
    }

    private function dispatchUserEndpoint(
        string $routeKey,
        string $endpoint,
        array $params,
        array $query,
        array $body,
        array $headers,
        array $actor,
        string $requestId
    ): array {
        switch ($routeKey) {
            case 'health':
                return $this->successResponse(200, [
                    'status'      => 'ok',
                    'service'     => 'medlink-user-api-gateway',
                    'version'     => $this->config['gateway']['version'] ?? 'v1',
                    'environment' => $this->config['environment'] ?? 'local',
                ], 'user', $endpoint, $requestId);

            case 'registry/modules':
                return $this->successResponse(200, [
                    'modules' => $this->registry->getPublicModules(),
                ], 'user', $endpoint, $requestId);

            case 'auth/login':
                return $this->handleAuthLogin($body, $endpoint, $requestId);

            case 'auth/verify':
                return $this->handleAuthVerify($body, $headers, $actor, $endpoint, $requestId);

            case 'auth/session':
                return $this->handleAuthSession($body, $query, $actor, $endpoint, $requestId);

            case 'auth/permissions':
                return $this->handleAuthPermissions($body, $actor, $endpoint, $requestId);

            case 'profile':
                if (empty($actor['user'])) {
                    return $this->errorResponse(401, 'USER_AUTH_REQUIRED', 'Authentification utilisateur requise.', 'user', $endpoint, $requestId);
                }
                return $this->successResponse(200, [
                    'user' => $this->sanitizeUser($actor['user']),
                ], 'user', $endpoint, $requestId);

            case 'users':
                return $this->handleUsersList($query, $endpoint, $requestId);

            case 'users/show':
                $id = (int) ($params['id'] ?? 0);
                if ($id <= 0) {
                    return $this->errorResponse(400, 'INVALID_USER_ID', 'Identifiant utilisateur invalide.', 'user', $endpoint, $requestId);
                }
                if (!$this->access->canAccessUserResource($actor, $id)) {
                    return $this->errorResponse(403, 'FORBIDDEN_USER_RESOURCE', 'Vous n\'êtes pas autorisé à consulter cet utilisateur.', 'user', $endpoint, $requestId);
                }
                $user = $this->userController->findById($id);
                if ($user === null) {
                    return $this->errorResponse(404, 'USER_NOT_FOUND', 'Utilisateur introuvable.', 'user', $endpoint, $requestId);
                }
                return $this->successResponse(200, [
                    'user' => $this->sanitizeUser($user),
                ], 'user', $endpoint, $requestId);

            case 'users/by-email':
                $email = strtolower(trim((string) ($query['email'] ?? '')));
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return $this->errorResponse(422, 'INVALID_EMAIL', 'Adresse e-mail invalide.', 'user', $endpoint, $requestId);
                }
                $user = $this->userController->findByEmail($email);
                if ($user === null) {
                    return $this->errorResponse(404, 'USER_NOT_FOUND', 'Utilisateur introuvable.', 'user', $endpoint, $requestId);
                }
                return $this->successResponse(200, [
                    'user' => $this->sanitizeUser($user),
                ], 'user', $endpoint, $requestId);

            default:
                return $this->errorResponse(404, 'ENDPOINT_NOT_FOUND', 'Endpoint introuvable.', 'user', $endpoint, $requestId);
        }
    }

    private function handleAuthLogin(array $body, string $endpoint, string $requestId): array
    {
        $attempts = $_SESSION['api_login_attempts'] ?? ['count' => 0, 'until' => 0];
        if (($attempts['until'] ?? 0) > time()) {
            $wait = (int) $attempts['until'] - time();
            return $this->errorResponse(
                429,
                'TOO_MANY_ATTEMPTS',
                'Trop de tentatives échouées. Réessayez dans ' . $wait . ' seconde(s).',
                'user',
                $endpoint,
                $requestId
            );
        }

        $email    = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');

        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if ($password === '') {
            $errors[] = 'Le mot de passe est obligatoire.';
        }
        if ($errors) {
            return $this->errorResponse(422, 'VALIDATION_ERROR', 'Paramètres de connexion invalides.', 'user', $endpoint, $requestId, $errors);
        }

        $row = $this->userController->findByEmail($email);
        if ($row === null || !hash_equals((string) $row['password'], $password)) {
            $attempts['count'] = (int) ($attempts['count'] ?? 0) + 1;
            if ($attempts['count'] >= 5) {
                $attempts = ['count' => 0, 'until' => time() + 60];
            }
            $_SESSION['api_login_attempts'] = $attempts;
            return $this->errorResponse(401, 'INVALID_CREDENTIALS', 'Identifiants de connexion incorrects.', 'user', $endpoint, $requestId);
        }

        unset($_SESSION['api_login_attempts']);

        $token = $this->access->issueUserToken($row);
        $ttl   = (int) ($this->config['gateway']['token_ttl'] ?? 3600);

        return $this->successResponse(200, [
            'authenticated' => true,
            'token'         => $token,
            'token_type'    => $token !== null ? 'Bearer' : null,
            'expires_in'    => $token !== null ? $ttl : null,
            'user'          => $this->sanitizeUser($row),
        ], 'user', $endpoint, $requestId);
    }

    private function handleAuthVerify(array $body, array $headers, array $actor, string $endpoint, string $requestId): array
    {
        $token = trim((string) ($body['token'] ?? ''));
        if ($token !== '') {
            $payload = $this->access->verifyUserToken($token);
            if ($payload === null) {
                return $this->errorResponse(401, 'INVALID_OR_EXPIRED_TOKEN', 'Jeton utilisateur invalide ou expiré.', 'user', $endpoint, $requestId);
            }
            $user = $this->userController->findById((int) $payload['sub']);
            if ($user === null) {
                return $this->errorResponse(401, 'USER_NOT_FOUND', 'Compte utilisateur introuvable.', 'user', $endpoint, $requestId);
            }
            return $this->successResponse(200, [
                'valid' => true,
                'mode'  => 'token',
                'user'  => $this->sanitizeUser($user),
            ], 'user', $endpoint, $requestId);
        }

        if (isset($body['email']) || isset($body['password'])) {
            if ($actor['type'] !== 'module') {
                return $this->errorResponse(403, 'MODULE_REQUIRED', 'La vérification d\'identifiants tiers est réservée aux modules autorisés.', 'user', $endpoint, $requestId);
            }
            $email    = strtolower(trim((string) ($body['email'] ?? '')));
            $password = (string) ($body['password'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
                return $this->errorResponse(422, 'VALIDATION_ERROR', 'E-mail et mot de passe requis.', 'user', $endpoint, $requestId);
            }
            $user = $this->userController->findByEmail($email);
            if ($user === null || !hash_equals((string) $user['password'], $password)) {
                return $this->errorResponse(401, 'INVALID_CREDENTIALS', 'Identifiants incorrects.', 'user', $endpoint, $requestId);
            }
            return $this->successResponse(200, [
                'valid' => true,
                'mode'  => 'credentials',
                'user'  => $this->sanitizeUser($user),
            ], 'user', $endpoint, $requestId);
        }

        if (!empty($actor['user'])) {
            return $this->successResponse(200, [
                'valid' => true,
                'mode'  => 'session_or_header',
                'user'  => $this->sanitizeUser($actor['user']),
            ], 'user', $endpoint, $requestId);
        }

        return $this->errorResponse(401, 'NO_CREDENTIALS_PROVIDED', 'Aucun jeton ni session utilisateur active à vérifier.', 'user', $endpoint, $requestId);
    }

    private function handleAuthSession(array $body, array $query, array $actor, string $endpoint, string $requestId): array
    {
        $sessionTimeout = defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 1800;

        $requestedUserId = (int) ($body['user_id'] ?? $query['user_id'] ?? 0);
        if ($requestedUserId > 0) {
            if ($actor['type'] !== 'module' && $actor['type'] !== 'admin') {
                return $this->errorResponse(403, 'FORBIDDEN', 'Seul un module autorisé ou un administrateur peut vérifier un autre utilisateur.', 'user', $endpoint, $requestId);
            }
            $user = $this->userController->findById($requestedUserId);
            if ($user === null) {
                return $this->errorResponse(404, 'USER_NOT_FOUND', 'Utilisateur introuvable.', 'user', $endpoint, $requestId);
            }
            return $this->successResponse(200, [
                'authenticated'   => true,
                'session_active'  => isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === $requestedUserId,
                'session_timeout' => $sessionTimeout,
                'user'            => $this->sanitizeUser($user),
            ], 'user', $endpoint, $requestId);
        }

        $sessionUser = $actor['user'] ?? $this->userController->currentUser();
        if ($sessionUser === null) {
            return $this->successResponse(200, [
                'authenticated'   => false,
                'session_active'  => false,
                'session_timeout' => $sessionTimeout,
                'user'            => null,
            ], 'user', $endpoint, $requestId);
        }

        return $this->successResponse(200, [
            'authenticated'   => true,
            'session_active'  => isset($_SESSION['user_id']),
            'session_timeout' => $sessionTimeout,
            'user'            => $this->sanitizeUser($sessionUser),
        ], 'user', $endpoint, $requestId);
    }

    private function handleAuthPermissions(array $body, array $actor, string $endpoint, string $requestId): array
    {
        $permission = trim((string) ($body['permission'] ?? ''));
        if ($permission === '') {
            return $this->errorResponse(422, 'VALIDATION_ERROR', 'Le paramètre `permission` est obligatoire.', 'user', $endpoint, $requestId);
        }

        $targetUser = $actor['user'];
        $targetId   = (int) ($body['user_id'] ?? 0);

        if ($targetId > 0) {
            if (!$this->access->canAccessUserResource($actor, $targetId)) {
                return $this->errorResponse(403, 'FORBIDDEN_USER_RESOURCE', 'Accès refusé aux permissions de cet utilisateur.', 'user', $endpoint, $requestId);
            }
            $targetUser = $this->userController->findById($targetId);
            if ($targetUser === null) {
                return $this->errorResponse(404, 'USER_NOT_FOUND', 'Utilisateur introuvable.', 'user', $endpoint, $requestId);
            }
        }

        if ($targetUser === null) {
            return $this->errorResponse(422, 'USER_REQUIRED', 'Un `user_id` ou une session utilisateur active est requis.', 'user', $endpoint, $requestId);
        }

        $granted = $this->access->hasPermission($targetUser, $permission);

        return $this->successResponse(200, [
            'user_id'    => (int) $targetUser['id'],
            'role'       => (string) $targetUser['type'],
            'permission' => $permission,
            'granted'    => $granted,
        ], 'user', $endpoint, $requestId);
    }

    private function handleUsersList(array $query, string $endpoint, string $requestId): array
    {
        $typeFilter = isset($query['type']) ? trim((string) $query['type']) : null;
        if ($typeFilter !== null && $typeFilter !== '' && !in_array($typeFilter, [User::TYPE_NORMAL, User::TYPE_ADMIN], true)) {
            return $this->errorResponse(422, 'INVALID_TYPE_FILTER', 'Filtre `type` invalide (normal ou admin attendu).', 'user', $endpoint, $requestId);
        }

        $limit  = isset($query['limit']) ? (int) $query['limit'] : 50;
        $offset = isset($query['offset']) ? (int) $query['offset'] : 0;
        $limit  = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $all = $this->userController->getAllUsers();
        if ($typeFilter !== null && $typeFilter !== '') {
            $all = array_values(array_filter($all, static fn(array $u): bool => ($u['type'] ?? '') === $typeFilter));
        }

        $total = count($all);
        $slice = array_slice($all, $offset, $limit);
        $items = array_map([$this, 'sanitizeUser'], $slice);

        return $this->successResponse(200, [
            'users'  => $items,
            'total'  => $total,
            'limit'  => $limit,
            'offset' => $offset,
        ], 'user', $endpoint, $requestId);
    }

    private function handleExternalModule(
        string $targetModule,
        string $endpoint,
        string $method,
        array $headers,
        string $rawBody,
        array $query,
        string $requestId
    ): array {
        if (!$this->registry->hasEndpoint($targetModule, $endpoint)) {
            return $this->errorResponse(404, 'ENDPOINT_NOT_FOUND', 'Endpoint non déclaré pour le module cible.', $targetModule, $endpoint, $requestId);
        }

        $rule = ['auth_mode' => 'module', 'scope' => null];
        $canonicalPath = '/' . ltrim($targetModule . '/' . $endpoint, '/');
        $authResult = $this->access->authorize($headers, $method, $canonicalPath, $rawBody, $rule, $targetModule);
        if (!$authResult['allowed']) {
            return $this->errorResponse($authResult['status'], $authResult['code'], $authResult['message'], $targetModule, $endpoint, $requestId);
        }

        $moduleDef = $this->registry->getModule($targetModule);
        $baseUrl   = (string) ($moduleDef['base_url'] ?? '');
        if ($baseUrl === '' || !function_exists('curl_init')) {
            return $this->errorResponse(
                501,
                'MODULE_REMOTE_NOT_CONFIGURED',
                'Le module cible est autorisé mais son URL distante n\'est pas encore configurée dans cet environnement.',
                $targetModule,
                $endpoint,
                $requestId
            );
        }

        $targetUrl = rtrim($baseUrl, '/') . '/' . ltrim($endpoint, '/');
        if (!empty($query)) {
            $filteredQuery = $query;
            unset($filteredQuery['module'], $filteredQuery['resource'], $filteredQuery['endpoint']);
            if (!empty($filteredQuery)) {
                $targetUrl .= (str_contains($targetUrl, '?') ? '&' : '?') . http_build_query($filteredQuery);
            }
        }

        $timeout = max(1, (int) ($this->config['gateway']['forward_timeout_sec'] ?? 5));
        $ch = curl_init($targetUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-Gateway-Source: user',
                'X-Request-Id: ' . $requestId,
            ],
            CURLOPT_POSTFIELDS     => $rawBody,
        ]);
        $res  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($res === false || $code === 0) {
            return $this->errorResponse(502, 'BAD_GATEWAY', 'Impossible de joindre le module cible.', $targetModule, $endpoint, $requestId);
        }

        $decoded = json_decode((string) $res, true);
        return $this->successResponse($code >= 200 && $code < 300 ? $code : 502, [
            'forwarded'       => true,
            'upstream_status' => $code,
            'payload'         => is_array($decoded) ? $decoded : ['raw' => (string) $res],
        ], $targetModule, $endpoint, $requestId);
    }

    private function parseRoute(string $pathInfo, array $query): array
    {
        $cleanPath = trim($pathInfo, '/');
        if ($cleanPath !== '') {
            $segments = array_values(array_filter(explode('/', $cleanPath), static fn($s) => $s !== ''));
            if (isset($segments[0]) && preg_match('/^v\d+$/', $segments[0])) {
                array_shift($segments);
            }
            if (!empty($segments)) {
                $first = strtolower($segments[0]);
                if ($this->registry->hasModule($first)) {
                    $module = $first;
                    array_shift($segments);
                } else {
                    $module = strtolower(trim((string) ($query['module'] ?? 'user')));
                }
                $endpoint = implode('/', $segments);
                return ['module' => $module ?: 'user', 'endpoint' => $endpoint ?: 'health', 'params' => []];
            }
        }

        $module   = strtolower(trim((string) ($query['module'] ?? 'user')));
        $endpoint = trim((string) ($query['endpoint'] ?? $query['resource'] ?? 'health'), '/');

        return [
            'module'   => $module !== '' ? $module : 'user',
            'endpoint' => $endpoint !== '' ? $endpoint : 'health',
            'params'   => [],
        ];
    }

    private function sanitizeUser(array $user): array
    {
        return [
            'id'         => (int) ($user['id'] ?? 0),
            'first_name' => (string) ($user['first_name'] ?? ''),
            'last_name'  => (string) ($user['last_name'] ?? ''),
            'email'      => (string) ($user['email'] ?? ''),
            'age'        => (int) ($user['age'] ?? 0),
            'phone'      => $user['phone'] ?? null,
            'type'       => (string) ($user['type'] ?? User::TYPE_NORMAL),
            'is_admin'   => (($user['type'] ?? '') === User::TYPE_ADMIN),
            'photo_url'  => UserController::photoUrl($user['photo'] ?? null),
            'created_at' => $user['created_at'] ?? null,
        ];
    }

    private function successResponse(
        int $status,
        array $data,
        string $module,
        string $endpoint,
        string $requestId,
        array $extraHeaders = []
    ): array {
        return [
            'status'  => $status,
            'headers' => $extraHeaders,
            'body'    => [
                'success'  => true,
                'status'   => $status,
                'module'   => $module,
                'endpoint' => $endpoint,
                'data'     => $data,
                'error'    => null,
                'meta'     => [
                    'timestamp'  => gmdate('c'),
                    'request_id' => $requestId,
                ],
            ],
        ];
    }

    private function errorResponse(
        int $status,
        string $code,
        string $message,
        string $module,
        string $endpoint,
        string $requestId,
        array $details = [],
        array $extraHeaders = []
    ): array {
        return [
            'status'  => $status,
            'headers' => $extraHeaders,
            'body'    => [
                'success'  => false,
                'status'   => $status,
                'module'   => $module,
                'endpoint' => $endpoint,
                'data'     => null,
                'error'    => [
                    'code'    => $code,
                    'message' => $message,
                    'details' => $details,
                ],
                'meta'     => [
                    'timestamp'  => gmdate('c'),
                    'request_id' => $requestId,
                ],
            ],
        ];
    }

    private function collectHeaders(): array
    {
        if (function_exists('getallheaders')) {
            $all = getallheaders();
            if (is_array($all)) {
                return $all;
            }
        }
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$name] = (string) $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', $key))));
                $headers[$name] = (string) $value;
            }
        }
        return $headers;
    }

    private function getHeader(array $headers, string $name): string
    {
        $target = strtolower($name);
        foreach ($headers as $k => $v) {
            if (strtolower((string) $k) === $target) {
                return is_array($v) ? (string) ($v[0] ?? '') : (string) $v;
            }
        }
        return '';
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    Config::handleGatewayRequest();
}
