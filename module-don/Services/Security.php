<?php
/**
 * Services de sécurité transversaux : CSRF, validation uploads, hachage et contrôle d'accès POST.
 */
class Security
{
    public const MAX_UPLOAD_BYTES = 2097152; // 2 Mo
    public const ALLOWED_EXT      = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    public const ALLOWED_MIME     = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(bool $json = false): void
    {
        $sent = (string)($_POST['_csrf'] ?? $_POST['csrf_token'] ?? $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $valid = $sent !== '' && hash_equals(self::csrfToken(), $sent);
        if ($valid) {
            return;
        }

        if ($json) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Jeton CSRF invalide ou expiré.']);
            exit;
        }

        flash('Action refusée : jeton de sécurité invalide ou expiré. Veuillez réessayer.', 'error');
        $fallback = (defined('ZONE') && ZONE === 'back') ? url('back', 'don') : url('front', 'don');
        redirect($fallback);
    }

    /**
     * Valide un fichier image uploadé (extension, MIME réel finfo, dimensions, taille <= 2 Mo).
     */
    public static function validateUploadedImage(array $file, array &$errors): ?array
    {
        $name = (string)($file['name'] ?? '');
        if ($name === '' || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[] = "Erreur lors de l'envoi de l'image « {$name} ».";
            return null;
        }

        $tmp  = (string)($file['tmp_name'] ?? '');
        $size = (int)($file['size'] ?? 0);
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if (!in_array($ext, self::ALLOWED_EXT, true)) {
            $errors[] = "Format non autorisé pour « {$name} » (jpg, png, gif, webp uniquement).";
            return null;
        }

        if ($size <= 0 || $size > self::MAX_UPLOAD_BYTES) {
            $errors[] = "L'image « {$name} » dépasse la limite autorisée de 2 Mo.";
            return null;
        }

        if ($tmp === '' || !is_uploaded_file($tmp)) {
            // Permet les tests CLI/unitaires uniquement si le fichier existe localement? Non, en web c'est strict.
            $errors[] = "Fichier uploadé invalide pour « {$name} ».";
            return null;
        }

        if (@getimagesize($tmp) === false) {
            $errors[] = "Le fichier « {$name} » n'est pas une image valide.";
            return null;
        }

        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            $mime  = $finfo ? @finfo_file($finfo, $tmp) : null;
            if ($finfo) {
                @finfo_close($finfo);
            }
            if ($mime && !in_array($mime, self::ALLOWED_MIME, true)) {
                $errors[] = "Type MIME non autorisé pour « {$name} ».";
                return null;
            }
        }

        $file['ext']  = $ext;
        $file['hash'] = @hash_file('sha256', $tmp) ?: null;
        return $file;
    }

    public static function storeUploadedImages(array $validFiles, array &$errors): array
    {
        if (!is_dir(UPLOAD_DIR)) {
            @mkdir(UPLOAD_DIR, 0775, true);
        }

        $saved = [];
        foreach ($validFiles as $f) {
            $name = bin2hex(random_bytes(12)) . '.' . $f['ext'];
            if (@move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) {
                $saved[] = ['fichier' => $name, 'hash' => $f['hash'] ?? null];
            } else {
                $errors[] = "Impossible d'enregistrer la photo « " . ($f['name'] ?? '') . " ».";
                break;
            }
        }
        return $saved;
    }

    public static function removeUploadedFile(?string $file): void
    {
        if ($file && !str_contains($file, '..') && !str_contains($file, '/') && !str_contains($file, '\\')) {
            $full = UPLOAD_DIR . $file;
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }
}
