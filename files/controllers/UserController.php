<?php
/**
 * controllers/UserController.php — Logique métier des utilisateurs
 *
 * Page de connexion/inscription (views/FrontOffice/login.php) : login, register (le type est TOUJOURS 'normal'), logout
 * Profil (views/FrontOffice/profile.php) : tout utilisateur connecté modifie ses données (e-mail, mot de passe, photo)
 *                           ou supprime son propre compte
 * Back Office (admin seul): liste, ajout, modification, suppression des utilisateurs
 *                           (c'est ici qu'un admin peut créer un admin ou changer le type d'un utilisateur)
 *
 * Les formulaires envoient leurs données à ce fichier : controllers/UserController.php?action=...
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/User.php';

class UserController
{
    // MODIF feat(profile): limites et types acceptés pour la photo de profil
    private const PHOTO_MAX_BYTES = 2097152;   // 2 Mo
    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    private PDO $db;
    private ?array $current = null;
    private bool $currentLoaded = false;

    public function __construct()
    {
        $this->db = Config::getConnexion();
    }

    /* ======================= URLs ======================= */

    public static function frontUrl(): string { return BASE_URL . '/views/FrontOffice/index.php'; }
    public static function loginUrl(): string { return BASE_URL . '/views/FrontOffice/login.php'; }
    public static function backUrl(): string { return BASE_URL . '/views/BackOffice/index.php'; }
    public static function backFormUrl(?int $id = null): string
    {
        return BASE_URL . '/views/BackOffice/user-form.php' . ($id ? '?id=' . $id : '');
    }
    // MODIF feat(profile): URL de la page profil et URL de la photo
    public static function profileUrl(): string { return BASE_URL . '/views/FrontOffice/profile.php'; }
    public static function backProfileUrl(): string { return BASE_URL . '/views/BackOffice/profile.php'; }
    /** Page profil d'où vient le formulaire (Front Office ou Back Office). */
    private static function profileReturnUrl(): string
    {
        return ($_GET['from'] ?? '') === 'back' ? self::backProfileUrl() : self::profileUrl();
    }
    /** URL de la photo de profil, ou null si l'utilisateur n'en a pas. */
    public static function photoUrl(?string $file): ?string
    {
        return ($file !== null && $file !== '') ? BASE_URL . '/views/assets/uploads/' . rawurlencode($file) : null;
    }
    public static function actionUrl(string $action): string
    {
        return BASE_URL . '/controllers/UserController.php?action=' . $action;
    }

    /* =================== Session / flash / CSRF =================== */

    public function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    private function checkCsrf(string $fallbackUrl): void
    {
        $sent = (string) ($_POST['csrf'] ?? '');
        if ($sent === '' || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
            $this->flash(['type' => 'error', 'tab' => 'login', 'messages' => ['Session expirée, veuillez réessayer.']]);
            $this->redirect($fallbackUrl);
        }
    }

    public function flash(array $data): void { $_SESSION['flash'] = $data; }

    public function pullFlash(): ?array
    {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    // MODIF feat(errors): gestion d'erreurs centralisée (fail / succeed)
    /** Gestion d'erreurs centralisée : message(s) d'erreur en flash, puis redirection. */
    private function fail($messages, string $url, array $extra = []): void
    {
        $this->flash(['type' => 'error', 'messages' => (array) $messages] + $extra);
        $this->redirect($url);
    }

    /** Message de succès en flash, puis redirection. */
    private function succeed(string $message, string $url, array $extra = []): void
    {
        $this->flash(['type' => 'success', 'messages' => [$message]] + $extra);
        $this->redirect($url);
    }

    public function noCache(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }

    /* ===================== Accès / rôles ===================== */

    /** Utilisateur connecté (relu en base à chaque requête, donc le type est toujours à jour). */
    public function currentUser(): ?array
    {
        if (!$this->currentLoaded) {
            $this->currentLoaded = true;
            $id = (int) ($_SESSION['user_id'] ?? 0);
            if ($id > 0) {
                $this->current = $this->findById($id);
                if ($this->current === null) {
                    // MODIF feat(errors): message « Utilisateur introuvable » quand le compte n'existe plus
                    // Compte supprimé (par un admin ou depuis un autre onglet) alors que la session était encore ouverte
                    unset($_SESSION['user_id']);
                    $this->flash(['type' => 'error', 'tab' => 'login', 'messages' => ['Utilisateur introuvable : ce compte n\'existe plus. Veuillez vous reconnecter ou créer un nouveau compte.']]);
                }
            }
        }
        return $this->current;
    }

    /** Réservé aux admins : sinon retour au Front Office. */
    public function requireAdmin(): array
    {
        $this->noCache();
        $user = $this->currentUser();
        if ($user === null) {
            $this->redirect(self::loginUrl());                 // pas connecté -> page de connexion
        }
        if ($user['type'] !== User::TYPE_ADMIN) {
            $this->redirect(self::frontUrl());                 // utilisateur normal -> Front Office
        }
        return $user;
    }

    /** Réservé aux utilisateurs connectés : sinon page de connexion. */
    public function requireLogin(): array
    {
        $this->noCache();
        $user = $this->currentUser();
        if ($user === null) {
            $this->redirect(self::loginUrl());
        }
        return $user;
    }

    /* ======================= Validation ======================= */

    private function collect(array $src): array
    {
        return [
            'first_name' => trim((string) ($src['first_name'] ?? '')),
            'last_name'  => trim((string) ($src['last_name'] ?? '')),
            'email'      => strtolower(trim((string) ($src['email'] ?? ''))),
            'age'        => trim((string) ($src['age'] ?? '')),
            'password'   => (string) ($src['password'] ?? ''),
        ];
    }

    private function validate(array $d, bool $passwordRequired): array
    {
        $errors = [];
        if ($d['first_name'] === '' || mb_strlen($d['first_name']) > 100) {
            $errors[] = 'Le prénom est obligatoire (100 caractères maximum).';
        }
        if ($d['last_name'] === '' || mb_strlen($d['last_name']) > 100) {
            $errors[] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 150) {
            $errors[] = 'Veuillez saisir une adresse e-mail valide.';
        }
        if (filter_var($d['age'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 120]]) === false) {
            $errors[] = 'L\'âge doit être un nombre entier entre 1 et 120.';
        }
        if ($passwordRequired && $d['password'] === '') {
            $errors[] = 'Le mot de passe est obligatoire.';
        }
        if (mb_strlen($d['password']) > 255) {
            $errors[] = 'Le mot de passe est trop long (255 caractères maximum).';
        }
        return $errors;
    }

    private function oldInput(array $d): array
    {
        unset($d['password']);
        return $d;
    }

    /* ============== Accès base de données (PDO) ============== */

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `users` WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `users` WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `users` WHERE email = :email AND id <> :id');
        $stmt->execute([':email' => $email, ':id' => $exceptId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function getAllUsers(): array
    {
        return $this->db->query('SELECT * FROM `users` ORDER BY id ASC')->fetchAll();
    }

    private function insertUser(User $u): void
    {
        $stmt = $this->db->prepare('INSERT INTO `users` (first_name, last_name, email, age, password, type)
                                    VALUES (:fn, :ln, :em, :age, :pw, :type)');
        $stmt->execute([
            ':fn'   => $u->getFirstName(),
            ':ln'   => $u->getLastName(),
            ':em'   => $u->getEmail(),
            ':age'  => $u->getAge(),
            ':pw'   => $u->getPassword(),
            ':type' => $u->getType(),
        ]);
    }

    private function updateUser(User $u, bool $changePassword): void
    {
        $sql = 'UPDATE `users` SET first_name = :fn, last_name = :ln, email = :em, age = :age, type = :type'
             . ($changePassword ? ', password = :pw' : '') . ' WHERE id = :id';
        $params = [
            ':fn'   => $u->getFirstName(),
            ':ln'   => $u->getLastName(),
            ':em'   => $u->getEmail(),
            ':age'  => $u->getAge(),
            ':type' => $u->getType(),
            ':id'   => $u->getId(),
        ];
        if ($changePassword) {
            $params[':pw'] = $u->getPassword();
        }
        $this->db->prepare($sql)->execute($params);
    }

    private function deleteUser(int $id): void
    {
        $this->db->prepare('DELETE FROM `users` WHERE id = :id')->execute([':id' => $id]);
    }

    // MODIF feat(profile): enregistrement du téléphone et de la photo en base
    private function setPhone(int $id, ?string $phone): void
    {
        $this->db->prepare('UPDATE `users` SET phone = :phone WHERE id = :id')->execute([':phone' => $phone, ':id' => $id]);
    }

    private function setPhoto(int $id, ?string $file): void
    {
        $this->db->prepare('UPDATE `users` SET photo = :photo WHERE id = :id')->execute([':photo' => $file, ':id' => $id]);
    }

    /* ================== Photo de profil (fichiers) ================== */
    // MODIF feat(profile): contrôle de l'image (getimagesize, 2 Mo), enregistrement et suppression du fichier

    private static function uploadDir(): string
    {
        return __DIR__ . '/../views/assets/uploads';
    }

    /** Contrôle l'image envoyée. Retourne [liste d'erreurs, extension|null]. Aucun fichier envoyé = aucune erreur. */
    private function checkPhoto(array $f): array
    {
        $code = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($code === UPLOAD_ERR_NO_FILE) {
            return [[], null];
        }
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            return [['La photo est trop volumineuse (2 Mo maximum).'], null];
        }
        if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'] ?? '')) {
            return [['Le téléchargement de la photo a échoué, veuillez réessayer.'], null];
        }
        if ($f['size'] > self::PHOTO_MAX_BYTES) {
            return [['La photo est trop volumineuse (2 Mo maximum).'], null];
        }
        $info = @getimagesize($f['tmp_name']);
        $mime = $info['mime'] ?? '';
        if ($info === false || !isset(self::PHOTO_TYPES[$mime])) {
            return [['La photo doit être une image JPG, PNG, WEBP ou GIF.'], null];
        }
        return [[], self::PHOTO_TYPES[$mime]];
    }

    /** Enregistre l'image sous un nom aléatoire. Retourne le nom du fichier, ou null en cas d'échec. */
    private function storePhoto(int $userId, string $ext, string $tmpName): ?string
    {
        $dir = self::uploadDir();
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            return null;
        }
        $name = 'u' . $userId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        return move_uploaded_file($tmpName, $dir . '/' . $name) ? $name : null;
    }

    private function deletePhotoFile(?string $name): void
    {
        if ($name !== null && preg_match('/^u\d+_[a-f0-9]{12}\.(jpg|png|webp|gif)$/', $name)) {
            @unlink(self::uploadDir() . '/' . $name);
        }
    }

    /* =================== Actions Front Office =================== */

    // MODIF fix(session): une seule session par navigateur (redirectIfLoggedIn sur login et register)
    /**
     * Une seule session par navigateur (le cookie est partagé par tous les onglets).
     * Si quelqu'un est déjà connecté dans un autre onglet, on le renvoie vers son espace
     * au lieu de laisser une ancienne page de connexion ouvrir une autre session.
     */
    private function redirectIfLoggedIn(): void
    {
        $user = $this->currentUser();
        if ($user !== null) {
            $this->redirect(self::frontUrl());   // admin compris : l'accueil d'abord, le Back Office par le menu
        }
    }

    public function login(): void
    {
        $this->redirectIfLoggedIn();   // MODIF fix(session)
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $errors   = [];

        // Anti force brute : après 5 échecs, connexion bloquée 60 secondes
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'until' => 0];
        if ($attempts['until'] > time()) {
            $wait = $attempts['until'] - time();
            $this->flash(['type' => 'error', 'tab' => 'login', 'messages' => ['Trop de tentatives échouées. Réessayez dans ' . $wait . ' seconde(s).'], 'old' => ['email' => $email]]);
            $this->redirect(self::loginUrl());
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Veuillez saisir une adresse e-mail valide.';
        }
        if ($password === '') {
            $errors[] = 'Le mot de passe est obligatoire.';
        }

        // MODIF feat(auth): messages de connexion précis (utilisateur introuvable / mot de passe incorrect)
        $row = null;
        $badCredentials = false;
        if (!$errors) {
            $row = $this->findByEmail($email);
            if ($row === null) {
                $errors[] = 'Utilisateur introuvable : aucun compte ne correspond à cette adresse e-mail.';
                $badCredentials = true;
            } elseif (!hash_equals((string) $row['password'], $password)) {
                $errors[] = 'Mot de passe incorrect.';
                $badCredentials = true;
            }
        }

        if ($errors) {
            if ($badCredentials) {   // seuls les vrais échecs d'identifiants comptent pour l'anti force brute
                $attempts['count']++;
                if ($attempts['count'] >= 5) {
                    $attempts = ['count' => 0, 'until' => time() + 60];
                }
                $_SESSION['login_attempts'] = $attempts;
            }
            $this->flash(['type' => 'error', 'tab' => 'login', 'messages' => $errors, 'old' => ['email' => $email]]);
            $this->redirect(self::loginUrl());
        }

        unset($_SESSION['login_attempts']);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['id'];

        // Page demandée avant la connexion (fiche ouverte par QR code), uniquement sur ce site.
        $next = (string) ($_SESSION['apres_connexion'] ?? '');
        unset($_SESSION['apres_connexion']);
        if (str_starts_with($next, BASE_URL . '/views/FrontOffice/assistance.php')) {
            $this->redirect($next);
        }

        // Admin -> Back Office ; utilisateur normal -> Front Office
        $this->redirect(self::frontUrl());
    }

    public function register(): void
    {
        $this->redirectIfLoggedIn();   // MODIF fix(session)
        $d = $this->collect($_POST);
        $errors = $this->validate($d, true);
        if (!$errors && $this->emailTaken($d['email'])) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($errors) {
            $this->flash(['type' => 'error', 'tab' => 'register', 'messages' => $errors, 'old' => $this->oldInput($d)]);
            $this->redirect(self::loginUrl());
        }

        // Inscription publique : le type est forcé à 'normal' (le champ "type" du formulaire est ignoré).
        $user = new User($d['first_name'], $d['last_name'], $d['email'], (int) $d['age'], $d['password'], User::TYPE_NORMAL);
        $this->insertUser($user);

        $this->flash(['type' => 'success', 'tab' => 'login', 'messages' => ['Compte créé avec succès. Vous pouvez maintenant vous connecter.'], 'old' => ['email' => $d['email']]]);
        $this->redirect(self::loginUrl());
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        $this->redirect(self::frontUrl());   // après déconnexion : retour à l'accueil public
    }

    /* =================== Profil (utilisateur connecté) =================== */

    // MODIF feat(profile): modification du profil (e-mail, mot de passe, téléphone) et suppression du compte
    public function profileUpdate(): void
    {
        $user = $this->requireLogin();
        $id   = (int) $user['id'];
        $back = self::profileReturnUrl();

        $d       = $this->collect($_POST);                       // 'password' = NOUVEAU mot de passe (facultatif)
        $current = (string) ($_POST['current_password'] ?? '');
        $errors  = $this->validate($d, false);
        if (!$errors && $this->emailTaken($d['email'], $id)) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        }

        // Changer l'e-mail ou le mot de passe exige le mot de passe actuel
        $emailChanged = $d['email'] !== strtolower((string) $user['email']);
        if (!$errors && ($emailChanged || $d['password'] !== '') && !hash_equals((string) $user['password'], $current)) {
            $errors[] = 'Le mot de passe actuel est incorrect (il est obligatoire pour modifier l\'e-mail ou le mot de passe).';
        }

        // Téléphone (facultatif) : 8 à 15 chiffres, « + » et espaces autorisés
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if ($phone !== '' && !preg_match('/^\+?\d{8,15}$/', preg_replace('/\s+/', '', $phone))) {
            $errors[] = 'Le numéro de téléphone est invalide (8 à 15 chiffres, par exemple 22 123 456).';
        }

        if ($errors) {
            $this->fail($errors, $back, ['old' => $this->oldInput($d) + ['phone' => $phone]]);
        }

        $u = new User($d['first_name'], $d['last_name'], $d['email'], (int) $d['age'], $d['password'], $user['type']);
        $u->setId($id);
        $this->updateUser($u, $d['password'] !== '');
        $this->setPhone($id, $phone !== '' ? $phone : null);

        $this->succeed('Votre profil a été mis à jour.', $back);
    }

    // MODIF feat(profile): changement et suppression de la photo avec contrôle de l'image (2 Mo)
    /** Bouton « Changer la photo » (envoi d'une image) ou « Supprimer la photo ». */
    public function profilePhoto(): void
    {
        $user     = $this->requireLogin();
        $id       = (int) $user['id'];
        $back     = self::profileReturnUrl();
        $oldPhoto = $user['photo'] ?? null;

        if (!empty($_POST['remove_photo'])) {
            $this->setPhoto($id, null);
            $this->deletePhotoFile($oldPhoto);
            $this->succeed('Votre photo de profil a été supprimée.', $back);
        }

        [$errors, $ext] = $this->checkPhoto($_FILES['photo'] ?? []);
        if ($errors) {
            $this->fail($errors, $back);
        }
        if ($ext === null) {
            $this->fail('Veuillez choisir une image (JPG, PNG, WEBP ou GIF).', $back);
        }

        $file = $this->storePhoto($id, $ext, $_FILES['photo']['tmp_name']);
        if ($file === null) {
            $this->fail('La photo n\'a pas pu être sauvegardée sur le serveur.', $back);
        }
        $this->setPhoto($id, $file);
        $this->deletePhotoFile($oldPhoto);
        $this->succeed('Votre photo de profil a été mise à jour.', $back);
    }

    public function profileDelete(): void
    {
        $user = $this->requireLogin();
        $back = self::profileReturnUrl();

        if ($user['type'] === User::TYPE_ADMIN) {
            $this->fail('Un administrateur ne peut pas supprimer son propre compte (il doit rester au moins un admin).', $back);
        }
        if (!hash_equals((string) $user['password'], (string) ($_POST['current_password'] ?? ''))) {
            $this->fail('Mot de passe incorrect : votre compte n\'a pas été supprimé.', $back);
        }

        $this->deleteUser((int) $user['id']);
        $this->deletePhotoFile($user['photo'] ?? null);

        // Fin de session, puis retour à la page de connexion avec un message de confirmation
        $_SESSION = [];
        session_regenerate_id(true);
        $this->succeed('Votre compte a été supprimé définitivement.', self::loginUrl(), ['tab' => 'login']);
    }

    /* =================== Actions Back Office (admin) =================== */

    private function postedType(): string
    {
        $type = (string) ($_POST['type'] ?? User::TYPE_NORMAL);
        return in_array($type, [User::TYPE_NORMAL, User::TYPE_ADMIN], true) ? $type : User::TYPE_NORMAL;
    }

    public function adminCreate(): void
    {
        $this->requireAdmin();
        $d = $this->collect($_POST);
        $type = $this->postedType();
        $errors = $this->validate($d, true);
        if (!$errors && $this->emailTaken($d['email'])) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($errors) {
            $this->flash(['type' => 'error', 'messages' => $errors, 'old' => $this->oldInput($d) + ['type' => $type]]);
            $this->redirect(self::backFormUrl());
        }

        $this->insertUser(new User($d['first_name'], $d['last_name'], $d['email'], (int) $d['age'], $d['password'], $type));
        $this->flash(['type' => 'success', 'messages' => ['Utilisateur ajouté avec succès.']]);
        $this->redirect(self::backUrl());
    }

    public function adminUpdate(): void
    {
        $admin  = $this->requireAdmin();
        $id     = (int) ($_POST['id'] ?? 0);
        $target = $this->findById($id);
        if ($target === null) {
            $this->flash(['type' => 'error', 'messages' => ['Utilisateur introuvable.']]);
            $this->redirect(self::backUrl());
        }

        $d = $this->collect($_POST);
        $type = $this->postedType();
        $errors = $this->validate($d, false);
        if (!$errors && $this->emailTaken($d['email'], $id)) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        }
        // Un admin ne peut pas se retirer lui-même le rôle admin (il reste ainsi toujours au moins un admin)
        if ($id === (int) $admin['id'] && $type !== User::TYPE_ADMIN) {
            $errors[] = 'Vous ne pouvez pas retirer votre propre rôle d\'administrateur.';
        }

        if ($errors) {
            $this->flash(['type' => 'error', 'messages' => $errors, 'old' => $this->oldInput($d) + ['type' => $type]]);
            $this->redirect(self::backFormUrl($id));
        }

        $user = new User($d['first_name'], $d['last_name'], $d['email'], (int) $d['age'], $d['password'], $type);
        $user->setId($id);
        $this->updateUser($user, $d['password'] !== '');
        $this->flash(['type' => 'success', 'messages' => ['Utilisateur modifié avec succès.']]);
        $this->redirect(self::backUrl());
    }

    public function adminDelete(): void
    {
        $admin = $this->requireAdmin();
        $id    = (int) ($_POST['id'] ?? 0);

        if ($id === (int) $admin['id']) {
            $this->flash(['type' => 'error', 'messages' => ['Vous ne pouvez pas supprimer votre propre compte.']]);
        } elseif (($target = $this->findById($id)) === null) {
            $this->flash(['type' => 'error', 'messages' => ['Utilisateur introuvable : il a peut-être déjà été supprimé.']]);
        } else {
            $this->deleteUser($id);
            $this->deletePhotoFile($target['photo'] ?? null);   // MODIF fix(admin): suppression de la photo avec l'utilisateur
            $this->flash(['type' => 'success', 'messages' => ['Utilisateur supprimé.']]);
        }
        $this->redirect(self::backUrl());
    }

    /* ======================= Routage ======================= */

    public function handleRequest(): void
    {
        $action = (string) ($_GET['action'] ?? '');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(self::loginUrl());
        }

        // MODIF feat(profile): routes du profil et message si le fichier envoyé est trop gros
        $isAdminAction   = str_starts_with($action, 'admin-');
        $isProfileAction = str_starts_with($action, 'profile-');
        $fallback = $isAdminAction ? self::backUrl() : ($isProfileAction ? self::profileReturnUrl() : self::loginUrl());

        // Fichier plus gros que post_max_size : PHP vide $_POST et $_FILES (sinon on afficherait « session expirée »)
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->fail('Le fichier envoyé est trop volumineux (2 Mo maximum).', $fallback);
        }
        $this->checkCsrf($fallback);

        switch ($action) {
            case 'login':        $this->login(); break;
            case 'logout':       $this->logout(); break;
            case 'register':     $this->register(); break;
            case 'profile-update': $this->profileUpdate(); break;
            case 'profile-photo':  $this->profilePhoto(); break;
            case 'profile-delete': $this->profileDelete(); break;
            case 'admin-create': $this->adminCreate(); break;
            case 'admin-update': $this->adminUpdate(); break;
            case 'admin-delete': $this->adminDelete(); break;
            default:             $this->redirect(self::loginUrl());
        }
    }
}

// Quand ce fichier est appelé directement par un formulaire (et non inclus par une vue), on traite la requête.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    (new UserController())->handleRequest();
}
