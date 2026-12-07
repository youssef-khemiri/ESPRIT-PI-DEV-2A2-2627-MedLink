<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Presentation helpers shared by every view.
 *
 * These functions only format values for display: no database access, no
 * request handling, no business rule. They are loaded once by the header.
 */

if (!function_exists('e')) {
    /**
     * Escape a value for HTML output.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('formatPrix')) {
    /**
     * Format an amount in Tunisian Dinar (TND) with 3 decimals.
     */
    function formatPrix(mixed $montant): string
    {
        return number_format((float) $montant, 3, ',', ' ') . ' ' . MARKETPLACE_DEVISE;
    }
}

if (!function_exists('date_fr')) {
    /**
     * Format a YYYY-MM-DD date (or a datetime) as DD/MM/YYYY.
     */
    function date_fr(?string $date): string
    {
        if ($date === null || trim($date) === '') {
            return '—';
        }

        $timestamp = strtotime($date);

        return $timestamp === false ? $date : date('d/m/Y', $timestamp);
    }
}

if (!function_exists('date_heure_fr')) {
    /**
     * Format a datetime as DD/MM/YYYY à HH:MM.
     */
    function date_heure_fr(?string $date): string
    {
        if ($date === null || trim($date) === '') {
            return '—';
        }

        $timestamp = strtotime($date);

        return $timestamp === false ? $date : date('d/m/Y à H:i', $timestamp);
    }
}

if (!function_exists('etoiles')) {
    /**
     * Rating as five stars, rounded to the nearest whole star.
     */
    function etoiles(float $note): string
    {
        $full = (int) round(max(0.0, min(5.0, $note)));

        return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
    }
}

if (!function_exists('badge_statut')) {
    /**
     * CSS class of an order status badge.
     */
    function badge_statut(string $statut): string
    {
        return match ($statut) {
            'Confirmée' => 'badge badge-confirmed',
            'Expédiée' => 'badge badge-shipped',
            'Livrée' => 'badge badge-delivered',
            'Annulée' => 'badge badge-cancelled',
            default => 'badge badge-pending',
        };
    }
}

if (!function_exists('badge_stock')) {
    /**
     * Availability badge of a product.
     *
     * @return array{0: string, 1: string} CSS class and label
     */
    function badge_stock(int $stock): array
    {
        if ($stock <= 0) {
            return ['badge badge-cancelled', 'Épuisé'];
        }

        if ($stock <= MARKETPLACE_STOCK_FAIBLE) {
            return ['badge badge-pending', 'Stock faible : ' . $stock];
        }

        return ['badge badge-available', 'En stock'];
    }
}

if (!function_exists('media_url')) {
    /**
     * Public URL of a product media file (uploads/ or Views/assets/img/), or placeholder.
     */
    function media_url(?string $chemin): string
    {
        if ($chemin === null || trim($chemin) === '') {
            return 'Views/assets/img/placeholder-product.svg';
        }

        $clean = ltrim(str_replace('\\', '/', trim($chemin)), '/');

        if (str_starts_with($clean, 'Views/')) {
            return $clean;
        }
        if (str_starts_with($clean, 'uploads/')) {
            return 'Views/assets/' . $clean;
        }

        return 'Views/assets/img/' . $clean;
    }
}

if (!function_exists('marketplace_render_media_thumb')) {
    /**
     * Render an image or muted video thumbnail for a product cover path.
     */
    function marketplace_render_media_thumb(?string $chemin, int $width = 64, int $height = 48, string $alt = '', string $class = ''): string
    {
        $url = media_url($chemin);
        $classAttr = $class !== '' ? ' class="' . e($class) . '"' : '';

        if ($chemin !== null && trim($chemin) !== '' && class_exists('ProduitMedia') && ProduitMedia::isVideoPath($chemin)) {
            return '<video src="' . e($url) . '"' . $classAttr
                . ' width="' . $width . '" height="' . $height . '"'
                . ' muted playsinline preload="metadata"'
                . ($alt !== '' ? ' aria-label="' . e($alt) . '"' : '')
                . '></video>';
        }

        return '<img src="' . e($url) . '"' . $classAttr
            . ' alt="' . e($alt) . '" width="' . $width . '" height="' . $height . '" loading="lazy">';
    }
}

// ---------------------------------------------------------------------------
// INTEGRATION POINT WITH THE USER MODULE: replace the bodies of these functions
// when the user module is merged.
// ---------------------------------------------------------------------------

if (!function_exists('marketplace_current_user_id')) {
    /**
     * Logged-in user id, or null when nobody is logged in.
     */
    function marketplace_current_user_id(): ?int
    {
        $key = defined('MARKETPLACE_SESSION_USER_KEY') ? MARKETPLACE_SESSION_USER_KEY : 'user_id';
        $id = $_SESSION[$key] ?? null;

        if ($id !== null && (int) $id > 0) {
            return (int) $id;
        }

        if (defined('MARKETPLACE_DEV_MODE') && MARKETPLACE_DEV_MODE && defined('MARKETPLACE_DEV_USER')) {
            $devId = (int) (MARKETPLACE_DEV_USER['id'] ?? 0);

            return $devId > 0 ? $devId : null;
        }

        return null;
    }
}

if (!function_exists('marketplace_current_user_name')) {
    /**
     * Display name of the logged-in user, or null when it is unknown.
     */
    function marketplace_current_user_name(): ?string
    {
        $idKey = defined('MARKETPLACE_SESSION_USER_KEY') ? MARKETPLACE_SESSION_USER_KEY : 'user_id';
        $nameKey = defined('MARKETPLACE_SESSION_USER_NAME_KEY') ? MARKETPLACE_SESSION_USER_NAME_KEY : 'user_name';

        if (isset($_SESSION[$idKey]) && (int) $_SESSION[$idKey] > 0) {
            $name = $_SESSION[$nameKey] ?? null;

            return is_string($name) && trim($name) !== '' ? trim($name) : null;
        }

        if (defined('MARKETPLACE_DEV_MODE') && MARKETPLACE_DEV_MODE && defined('MARKETPLACE_DEV_USER')) {
            $name = trim((string) (MARKETPLACE_DEV_USER['nom'] ?? ''));

            return $name !== '' ? $name : null;
        }

        return null;
    }
}

if (!function_exists('marketplace_current_user_email')) {
    /**
     * E-mail of the logged-in user, or null when it is unknown.
     */
    function marketplace_current_user_email(): ?string
    {
        $idKey = defined('MARKETPLACE_SESSION_USER_KEY') ? MARKETPLACE_SESSION_USER_KEY : 'user_id';
        $emailKey = defined('MARKETPLACE_SESSION_USER_EMAIL_KEY') ? MARKETPLACE_SESSION_USER_EMAIL_KEY : 'user_email';

        if (isset($_SESSION[$idKey]) && (int) $_SESSION[$idKey] > 0) {
            $email = $_SESSION[$emailKey] ?? null;

            return is_string($email) && trim($email) !== '' ? trim($email) : null;
        }

        if (defined('MARKETPLACE_DEV_MODE') && MARKETPLACE_DEV_MODE && defined('MARKETPLACE_DEV_USER')) {
            $email = trim((string) (MARKETPLACE_DEV_USER['email'] ?? ''));

            return $email !== '' ? $email : null;
        }

        return null;
    }
}

if (!function_exists('marketplace_require_login')) {
    /**
     * Redirect to the user module login page when no user is logged in.
     */
    function marketplace_require_login(): void
    {
        if (marketplace_current_user_id() !== null) {
            return;
        }

        $url = defined('MARKETPLACE_LOGIN_URL') ? MARKETPLACE_LOGIN_URL : '/login.php';
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('marketplace_current_user_role')) {
    /**
     * Role of the active user ('admin' or 'client'), or '' when unauthenticated.
     */
    function marketplace_current_user_role(): string
    {
        $idKey = defined('MARKETPLACE_SESSION_USER_KEY') ? MARKETPLACE_SESSION_USER_KEY : 'user_id';
        $roleKey = defined('MARKETPLACE_SESSION_ROLE_KEY') ? MARKETPLACE_SESSION_ROLE_KEY : 'user_role';
        $adminRole = defined('MARKETPLACE_ROLE_ADMIN') ? MARKETPLACE_ROLE_ADMIN : 'admin';
        $clientRole = defined('MARKETPLACE_ROLE_CLIENT') ? MARKETPLACE_ROLE_CLIENT : 'client';

        if (isset($_SESSION[$idKey]) && (int) $_SESSION[$idKey] > 0) {
            $sessionRole = is_string($_SESSION[$roleKey] ?? null) ? strtolower(trim($_SESSION[$roleKey])) : '';

            return in_array($sessionRole, [$adminRole, $clientRole], true) ? $sessionRole : $clientRole;
        }

        if (defined('MARKETPLACE_DEV_MODE') && MARKETPLACE_DEV_MODE) {
            $devSessionRole = is_string($_SESSION['marketplace_dev_role'] ?? null)
                ? strtolower(trim($_SESSION['marketplace_dev_role']))
                : '';
            if (in_array($devSessionRole, [$adminRole, $clientRole], true)) {
                return $devSessionRole;
            }

            return defined('MARKETPLACE_DEV_ROLE') ? MARKETPLACE_DEV_ROLE : $clientRole;
        }

        return '';
    }
}

if (!function_exists('marketplace_is_admin')) {
    /**
     * Whether the active user holds the admin role.
     */
    function marketplace_is_admin(): bool
    {
        $adminRole = defined('MARKETPLACE_ROLE_ADMIN') ? MARKETPLACE_ROLE_ADMIN : 'admin';

        return marketplace_current_user_role() === $adminRole;
    }
}

if (!function_exists('marketplace_is_client')) {
    /**
     * Whether the active user holds the client role.
     */
    function marketplace_is_client(): bool
    {
        $clientRole = defined('MARKETPLACE_ROLE_CLIENT') ? MARKETPLACE_ROLE_CLIENT : 'client';

        return marketplace_current_user_role() === $clientRole;
    }
}

if (!function_exists('marketplace_home_url')) {
    /**
     * Landing route for the active role.
     */
    function marketplace_home_url(): string
    {
        return marketplace_is_admin() ? 'index.php?page=dashboard' : 'index.php?page=accueil';
    }
}

// ---------------------------------------------------------------------------
// Shared controller & chatbot helpers (used across single-action controllers)
// ---------------------------------------------------------------------------

if (!function_exists('marketplace_redirect')) {
    /**
     * Redirect and terminate the request.
     */
    function marketplace_redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('marketplace_require_post')) {
    /**
     * Enforce HTTP POST for state-changing / destructive actions.
     */
    function marketplace_require_post(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            echo 'Méthode non autorisée';
            exit;
        }
    }
}

if (!function_exists('marketplace_resolve_id')) {
    /**
     * Resolve an entity identifier from route argument, POST or (optionally) GET.
     */
    function marketplace_resolve_id(int $id, string $key, bool $allowGet = true): int
    {
        if ($id > 0) {
            return $id;
        }

        if (isset($_POST[$key])) {
            return (int) $_POST[$key];
        }

        if ($allowGet && isset($_GET[$key])) {
            return (int) $_GET[$key];
        }

        return 0;
    }
}

if (!function_exists('marketplace_render')) {
    /**
     * Render a view wrapped with the shared header and footer.
     *
     * @param array<string, mixed> $vars
     */
    function marketplace_render(
        string $viewFile,
        string $pageTitle,
        string $currentPage,
        array $vars = [],
        ?string $theme = null
    ): void {
        extract($vars, EXTR_SKIP);
        require __DIR__ . '/header.php';
        require $viewFile;
        require __DIR__ . '/footer.php';
    }
}

if (!function_exists('marketplace_produit_categories')) {
    /**
     * Category choices offered by the product create/edit form.
     *
     * @return array<int, array{value: string, label: string}>
     */
    function marketplace_produit_categories(): array
    {
        return [
            ['value' => 'Wheelchairs', 'label' => 'Fauteuils'],
            ['value' => 'Oxygen machines', 'label' => 'Appareils oxygène'],
            ['value' => 'Medical beds', 'label' => 'Lits médicaux'],
            ['value' => 'Walkers', 'label' => 'Déambulateurs'],
            ['value' => 'Other', 'label' => 'Autre'],
        ];
    }
}

if (!function_exists('marketplace_produit_category_label')) {
    /**
     * French display label for a stored product category value.
     */
    function marketplace_produit_category_label(?string $categorie): string
    {
        $raw = trim((string) $categorie);
        if ($raw === '') {
            return 'Non classé';
        }

        foreach (marketplace_produit_categories() as $item) {
            if ($item['value'] === $raw) {
                return $item['label'];
            }
        }

        return $raw;
    }
}

if (!function_exists('marketplace_render_product_card')) {
    /**
     * Render a storefront product card shared by the catalogue and homepage.
     *
     * @param array<string, mixed> $produit
     */
    function marketplace_render_product_card(array $produit): string
    {
        $idProduit = (int) ($produit['id_prod'] ?? 0);
        $stock = (int) ($produit['stock'] ?? 0);
        [, $stockLabel] = badge_stock($stock);
        $note = (float) ($produit['note_moyenne'] ?? 0);
        $nbAvis = (int) ($produit['nb_avis'] ?? 0);
        $coverChemin = $produit['cover_chemin'] ?? ($produit['image'] ?? null);
        $coverType = (string) ($produit['cover_type'] ?? '');
        $isVideoCover = $coverType === 'video'
            || (class_exists('ProduitMedia') && ProduitMedia::isVideoPath(is_string($coverChemin) ? $coverChemin : null));

        $nom = (string) ($produit['nom_prod'] ?? 'Produit');
        $descriptionPlain = strip_tags((string) ($produit['description'] ?? ''));
        $extrait = mb_substr($descriptionPlain, 0, 90, 'UTF-8');
        if (mb_strlen($descriptionPlain, 'UTF-8') > 90) {
            $extrait .= '…';
        }

        $detailUrl = 'index.php?page=produit&amp;action=show&amp;id=' . $idProduit;

        ob_start();
        ?>
        <article class="med-card">
            <div class="med-card-img">
                <a href="<?php echo $detailUrl; ?>">
                    <?php if ($isVideoCover && $coverChemin): ?>
                        <video src="<?php echo e(media_url($coverChemin)); ?>"
                               muted playsinline preload="metadata"
                               aria-label="<?php echo e($nom); ?>"></video>
                    <?php else: ?>
                        <img src="<?php echo e(media_url(is_string($coverChemin) ? $coverChemin : null)); ?>"
                             alt="<?php echo e($nom); ?>"
                             loading="lazy" width="400" height="300">
                    <?php endif; ?>
                </a>
                <span class="card-badge-top <?php echo $stock <= 0 ? 'is-out' : ''; ?>"><?php echo e($stockLabel); ?></span>
                <?php if ($isVideoCover): ?>
                    <span class="card-badge-video">Vidéo</span>
                <?php endif; ?>
            </div>
            <div class="med-card-body">
                <span class="med-card-meta"><?php echo e(marketplace_produit_category_label($produit['categorie'] ?? null)); ?></span>
                <h3>
                    <a href="<?php echo $detailUrl; ?>">
                        <?php echo e($nom !== '' ? $nom : 'Sans titre'); ?>
                    </a>
                </h3>
                <p class="card-rating" aria-label="Note <?php echo e((string) $note); ?> sur 5">
                    <span class="stars" aria-hidden="true"><?php echo etoiles($note); ?></span>
                    <span class="muted small"><?php echo e(number_format($note, 1, ',', ' ')); ?>/5
                        (<?php echo $nbAvis; ?> avis)</span>
                </p>
                <p><?php echo e($extrait); ?></p>
                <div class="price-tag"><?php echo e(formatPrix($produit['prix'] ?? 0)); ?></div>
                <div class="med-card-actions">
                    <a href="<?php echo $detailUrl; ?>" class="btn btn-outline">Détails</a>
                    <form action="index.php?page=panier&amp;action=add" method="post">
                        <input type="hidden" name="id_prod" value="<?php echo $idProduit; ?>">
                        <input type="hidden" name="quantite" value="1">
                        <button type="submit" class="btn btn-primary"<?php echo $stock <= 0 ? ' disabled' : ''; ?>>
                            <?php echo $stock <= 0 ? 'Épuisé' : 'Ajouter'; ?>
                        </button>
                    </form>
                </div>
            </div>
        </article>
        <?php

        return (string) ob_get_clean();
    }
}

if (!function_exists('marketplace_avis_flash')) {
    /**
     * Store a flash message scoped to product reviews.
     */
    function marketplace_avis_flash(string $type, string $message): void
    {
        $_SESSION['avis_flash'] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('marketplace_avis_pull_flash')) {
    /**
     * Read and clear the product review flash message.
     *
     * @return array{type: string, message: string}|null
     */
    function marketplace_avis_pull_flash(): ?array
    {
        $flash = $_SESSION['avis_flash'] ?? null;
        unset($_SESSION['avis_flash']);

        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists('marketplace_admin_flash')) {
    /**
     * Store a flash message for Back Office actions.
     */
    function marketplace_admin_flash(string $type, string $message): void
    {
        $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('marketplace_admin_pull_flash')) {
    /**
     * Read and clear the Back Office flash message.
     *
     * @return array{type: string, message: string}|null
     */
    function marketplace_admin_pull_flash(): ?array
    {
        $flash = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);

        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists('marketplace_post_too_large')) {
    /**
     * Detect a POST request silently truncated by PHP when Content-Length exceeds post_max_size.
     */
    function marketplace_post_too_large(): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return false;
        }

        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);

        return $contentLength > 0 && $_POST === [] && $_FILES === [];
    }
}

if (!function_exists('marketplace_validate_produit')) {
    /**
     * Validate product fields submitted via Back Office form.
     *
     * @param array<string, mixed> $produit
     * @return array<int, string>
     */
    function marketplace_validate_produit(array $produit, ?string $allowedCurrentCategory = null): array
    {
        $errors = [];

        $nom = (string) ($produit['nom_prod'] ?? '');
        if ($nom === '') {
            $errors[] = 'Le nom du produit est requis.';
        } elseif (mb_strlen($nom, 'UTF-8') > 255) {
            $errors[] = 'Le nom ne doit pas dépasser 255 caractères.';
        }

        $description = (string) ($produit['description'] ?? '');
        if ($description === '') {
            $errors[] = 'La description est requise.';
        } elseif (strlen($description) > 65535) {
            $errors[] = 'La description est trop longue (65 535 octets maximum).';
        }

        $prix = $produit['prix'] ?? '';
        $prixValide = is_numeric($prix);
        $prixFloat = $prixValide ? (float) $prix : 0.0;

        if (!$prixValide || !is_finite($prixFloat) || $prixFloat < 0.001 || $prixFloat > 9999999.999) {
            $errors[] = 'Le prix doit être compris entre 0,001 et 9 999 999,999 TND.';
        }

        if (filter_var($produit['stock'] ?? 0, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 2147483647],
        ]) === false) {
            $errors[] = 'Le stock doit être un entier compris entre 0 et 2 147 483 647.';
        }

        $categorie = (string) ($produit['categorie'] ?? '');
        $allowedCategories = array_column(marketplace_produit_categories(), 'value');
        if ($allowedCurrentCategory !== null && trim($allowedCurrentCategory) !== '') {
            $allowedCategories[] = trim($allowedCurrentCategory);
        }

        if ($categorie === '') {
            $errors[] = 'La catégorie est requise.';
        } elseif (mb_strlen($categorie, 'UTF-8') > 255) {
            $errors[] = 'La catégorie ne doit pas dépasser 255 caractères.';
        } elseif (!in_array($categorie, $allowedCategories, true)) {
            $errors[] = 'Catégorie invalide.';
        }

        return $errors;
    }
}

if (!function_exists('marketplace_validate_avis')) {
    /**
     * Validate a review rating (1..5) and comment (1..1000 chars).
     */
    function marketplace_validate_avis(int $note, string $commentaire): ?string
    {
        if ($note < 1 || $note > 5) {
            return 'La note doit être comprise entre 1 et 5.';
        }

        if ($commentaire === '') {
            return 'Le commentaire est obligatoire.';
        }

        if (mb_strlen($commentaire, 'UTF-8') > 1000) {
            return 'Le commentaire ne doit pas dépasser 1000 caractères.';
        }

        return null;
    }
}

if (!function_exists('marketplace_chatbot_is_configured')) {
    /**
     * Whether the chatbot key, URL, model and API style are usable.
     *
     * @param array<string, mixed> $config
     */
    function marketplace_chatbot_is_configured(array $config): bool
    {
        if (!in_array((string) ($config['api_style'] ?? ''), ['gemini', 'openai'], true)) {
            return false;
        }

        $key = trim((string) ($config['api_key'] ?? ''));
        $url = trim((string) ($config['api_url'] ?? ''));
        $model = trim((string) ($config['model'] ?? ''));

        if ($key === '' || $url === '' || $model === '') {
            return false;
        }

        if (strlen($key) < 10 || preg_match('/^(replace|your[_-]?|change[_-]?me|paste)/i', $key)) {
            return false;
        }

        return true;
    }
}

if (!function_exists('marketplace_chatbot_csrf_token')) {
    /**
     * Session-scoped CSRF token for the chatbot endpoints.
     */
    function marketplace_chatbot_csrf_token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }

        $token = $_SESSION['chatbot_csrf_token'] ?? null;
        if (is_string($token) && strlen($token) >= 32) {
            return $token;
        }

        try {
            $token = bin2hex(random_bytes(32));
        } catch (Throwable $e) {
            error_log('[chatbot] CSRF token generation failed: ' . $e->getMessage());
            return '';
        }

        $_SESSION['chatbot_csrf_token'] = $token;

        return $token;
    }
}

if (!function_exists('marketplace_chatbot_verify_csrf')) {
    /**
     * Constant-time CSRF token check for chatbot endpoints.
     */
    function marketplace_chatbot_verify_csrf(?string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !is_string($token) || $token === '') {
            return false;
        }

        $expected = $_SESSION['chatbot_csrf_token'] ?? null;

        return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }
}

if (!function_exists('marketplace_chatbot_clean_text')) {
    /**
     * Remove control characters and trim text.
     */
    function marketplace_chatbot_clean_text(string $value): string
    {
        $value = trim($value);
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);

        return is_string($clean) ? trim($clean) : $value;
    }
}

if (!function_exists('marketplace_chatbot_json')) {
    /**
     * Send a JSON response and stop.
     *
     * @param array<string, mixed> $payload
     */
    function marketplace_chatbot_json(int $status, array $payload): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, max-age=0');
            header('X-Content-Type-Options: nosniff');
        }

        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;
        $json = json_encode($payload, $flags);
        echo $json !== false ? $json : '{"ok":false,"error":"server_error","message":"Une erreur est survenue."}';
        exit;
    }
}

if (!function_exists('marketplace_chatbot_fail')) {
    /**
     * Send a JSON error response and stop.
     *
     * @param array<string, mixed> $extra
     */
    function marketplace_chatbot_fail(int $status, string $error, string $message, array $extra = []): never
    {
        marketplace_chatbot_json($status, array_merge([
            'ok'      => false,
            'error'   => $error,
            'message' => $message,
        ], $extra));
    }
}

if (!function_exists('marketplace_chatbot_read_json')) {
    /**
     * Parse a POST JSON request body and verify the chatbot CSRF token.
     *
     * @return array<string, mixed>
     */
    function marketplace_chatbot_read_json(int $maxBodyBytes = 65536): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            marketplace_chatbot_fail(405, 'method_not_allowed', 'Méthode non autorisée.');
        }

        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
        if (stripos($contentType, 'application/json') !== 0) {
            marketplace_chatbot_fail(415, 'unsupported_media_type', 'Le contenu doit être envoyé en JSON.');
        }

        $raw = file_get_contents('php://input');
        if (!is_string($raw) || $raw === '') {
            marketplace_chatbot_fail(400, 'invalid_json', 'Requête vide.');
        }
        if (strlen($raw) > $maxBodyBytes) {
            marketplace_chatbot_fail(413, 'payload_too_large', 'Requête trop volumineuse.');
        }

        $data = json_decode($raw, true, 32);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            marketplace_chatbot_fail(400, 'invalid_json', 'Le JSON envoyé est invalide.');
        }

        $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? '');
        if (!is_string($csrf) || !marketplace_chatbot_verify_csrf($csrf)) {
            marketplace_chatbot_fail(403, 'csrf', 'Votre session a expiré. Rechargez la page.');
        }

        return $data;
    }
}
