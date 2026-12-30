<?php
/**
 * Contexte utilisateur unifié compatible avec le système d'authentification central de MEDLink.
 *
 * IMPORTANT : Ce module ne crée PAS de second système de comptes.
 * Lors de l'intégration globale MEDLink, ce helper lit automatiquement la session
 * utilisateur existante ($_SESSION['user'], $_SESSION['user_id'], $_SESSION['id_user'], etc.).
 * En mode autonome (sans session MEDLink connectée), il utilise un jeton cryptographique
 * de session serveur (owner_token) afin d'isoler strictement « Mes dons », réservations,
 * rendez-vous et conversations de chaque utilisateur sans jamais exposer les données d'autrui.
 */
class AuthContext
{
    /**
     * Identifiant numérique de l'utilisateur connecté dans MEDLink (null si non connecté).
     */
    public static function userId(): ?int
    {
        $candidates = [
            $_SESSION['user']['id_utilisateur'] ?? null, // gestion_utilisateurs_mvc/app/core/Auth.php
            $_SESSION['user_id'] ?? null,                // ESPRIT-PI-DEV-2A2-2627-MedLink
            $_SESSION['id_user'] ?? null,
            $_SESSION['user']['id_user'] ?? null,
            $_SESSION['user']['id'] ?? null,
            $_SESSION['auth']['id_user'] ?? null,
            $_SESSION['auth']['id'] ?? null,
        ];
        foreach ($candidates as $val) {
            if (is_numeric($val) && (int)$val > 0) {
                return (int)$val;
            }
        }
        return null;
    }

    /**
     * Indique si un compte MEDLink externe est authentifié dans la session courante.
     */
    public static function isAuthenticated(): bool
    {
        return self::userId() !== null;
    }

    /**
     * Jeton stable côté serveur pour identifier l'acteur courant (compte MEDLink ou session).
     */
    public static function actorToken(): string
    {
        $uid = self::userId();
        if ($uid !== null) {
            return 'medlink_user_' . $uid;
        }
        if (empty($_SESSION['medlink_actor_token']) || !is_string($_SESSION['medlink_actor_token'])) {
            $_SESSION['medlink_actor_token'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['medlink_actor_token'];
    }

    /**
     * Retourne le rôle / profil MEDLink si fourni par la session centrale
     * ou relu en direct depuis gestion_utilisateurs.users quand seul user_id est en session.
     */
    public static function userRole(): string
    {
        $role = $_SESSION['user']['role']
            ?? $_SESSION['user']['type']
            ?? $_SESSION['user']['type_utilisateur']
            ?? $_SESSION['role']
            ?? $_SESSION['user_type']
            ?? '';
        $role = strtolower(trim((string)$role));
        if ($role !== '') {
            return $role;
        }

        // ESPRIT-PI-DEV-2A2-2627-MedLink stocke uniquement $_SESSION['user_id']
        static $dbRoleCache = [];
        $uid = self::userId();
        if ($uid !== null && $uid > 0) {
            if (array_key_exists($uid, $dbRoleCache)) {
                return $dbRoleCache[$uid];
            }
            $dbRoleCache[$uid] = '';
            $parentRoot = defined('ROOT_PATH') ? dirname(ROOT_PATH) : dirname(__DIR__, 2);
            if (is_file($parentRoot . '/controllers/UserController.php')) {
                try {
                    $uPdo = new PDO(
                        'mysql:host=127.0.0.1;dbname=gestion_utilisateurs;charset=utf8mb4',
                        defined('DB_USER') ? DB_USER : 'root',
                        defined('DB_PASS') ? DB_PASS : '',
                        [
                            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                            PDO::ATTR_EMULATE_PREPARES   => false,
                        ]
                    );
                    $stmt = $uPdo->prepare('SELECT `type` FROM `users` WHERE `id` = ? LIMIT 1');
                    $stmt->execute([$uid]);
                    $dbType = strtolower(trim((string)($stmt->fetchColumn() ?: '')));
                    $dbRoleCache[$uid] = $dbType;
                    return $dbType;
                } catch (Throwable $e) {
                    return '';
                }
            }
        }

        return '';
    }

    /**
     * Vérifie si l'acteur courant est administrateur MEDLink.
     * En mode autonome (sans système d'auth MEDLink actif dans la session), la zone /admin/
     * reste accessible avec avertissement documenté pour branchement du middleware central.
     */
    public static function isAdmin(): bool
    {
        if (!empty($_SESSION['is_admin'])) {
            return true;
        }
        $role = self::userRole();
        if ($role !== '') {
            return in_array($role, ['admin', 'administrateur', 'superadmin', 'moderator'], true);
        }
        // Aucune session auth MEDLink chargée : mode autonome sur la zone BackOffice uniquement
        return defined('ZONE') && ZONE === 'back' && !self::isAuthenticated();
    }

    /**
     * Retourne le nom complet affiché de l'utilisateur courant.
     */
    public static function displayName(): string
    {
        if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
            $prenom = (string)($_SESSION['user']['prenom'] ?? $_SESSION['user']['first_name'] ?? '');
            $nom    = (string)($_SESSION['user']['nom'] ?? $_SESSION['user']['last_name'] ?? '');
            $full   = trim($prenom . ' ' . $nom);
            if ($full !== '') {
                return $full;
            }
            if (!empty($_SESSION['user']['name'])) {
                return (string)$_SESSION['user']['name'];
            }
        }
        $p = self::profile();
        $full = trim(($p['prenom'] ?? '') . ' ' . ($p['nom'] ?? ''));
        if ($full !== '') {
            return $full;
        }
        return self::isAdmin() ? 'Administrateur MEDLink' : 'Utilisateur MEDLink';
    }

    /**
     * Profil par défaut issu de la session MEDLink ou des dernières coordonnées saisies en session.
     */
    public static function profile(): array
    {
        $u = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : [];
        $s = (isset($_SESSION['medlink_actor_profile']) && is_array($_SESSION['medlink_actor_profile']))
            ? $_SESSION['medlink_actor_profile']
            : [];

        return [
            'nom'              => (string)($u['nom'] ?? $u['last_name'] ?? $s['nom'] ?? ''),
            'prenom'           => (string)($u['prenom'] ?? $u['first_name'] ?? $s['prenom'] ?? ''),
            'email'            => (string)($u['email'] ?? $s['email'] ?? ''),
            'telephone'        => (string)($u['telephone'] ?? $u['phone'] ?? $u['tel'] ?? $s['telephone'] ?? ''),
            'type_utilisateur' => (string)($u['type_utilisateur'] ?? $s['type_utilisateur'] ?? 'particulier'),
            'ville'            => (string)($u['ville'] ?? $s['ville'] ?? ''),
            'adresse'          => (string)($u['adresse'] ?? $s['adresse'] ?? ''),
        ];
    }

    public static function rememberProfile(array $data): void
    {
        $current = self::profile();
        foreach (['nom', 'prenom', 'email', 'telephone', 'type_utilisateur', 'ville', 'adresse'] as $k) {
            if (!empty($data[$k])) {
                $current[$k] = trim((string)$data[$k]);
            }
        }
        $_SESSION['medlink_actor_profile'] = $current;
    }

    /**
     * Vérifie si l'utilisateur courant possède un enregistrement (don, demande, réservation, etc.).
     */
    public static function owns(?int $recordUserId, ?string $recordToken): bool
    {
        $uid = self::userId();
        if ($uid !== null && $recordUserId !== null && $recordUserId > 0) {
            return $uid === (int)$recordUserId;
        }
        $tok = self::actorToken();
        return $recordToken !== null && $recordToken !== '' && hash_equals((string)$recordToken, $tok);
    }

    public static function actorSnapshot(): array
    {
        return [
            'id_user' => self::userId(),
            'token'   => self::actorToken(),
            'name'    => self::displayName(),
            'role'    => self::isAdmin() ? 'admin' : 'user',
        ];
    }
}
