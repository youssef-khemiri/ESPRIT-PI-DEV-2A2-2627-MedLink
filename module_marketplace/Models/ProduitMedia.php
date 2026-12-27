<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * ProduitMedia model.
 *
 * Manages product gallery media (images and videos) in `produit_media`
 * and file storage under `Views/assets/uploads/produits/`.
 */

require_once __DIR__ . '/../config.php';

final class ProduitMedia
{
    public const UPLOAD_DIR_RELATIVE = 'Views/assets/uploads/produits';
    public const MIN_FILES = 1;
    public const MAX_FILES = 5;
    public const IMAGE_MAX_BYTES = 5242880;  // 5 MB
    public const VIDEO_MAX_BYTES = 20971520; // 20 MB

    /** @var array<string, string> */
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    /** @var array<string, string> */
    private const VIDEO_MIMES = [
        'video/mp4'  => 'mp4',
        'video/webm' => 'webm',
    ];

    /**
     * List all media for a product, ordered by `ordre ASC, id_media ASC`.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forProduit(int $idProduit): array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_media, id_produit, chemin, type, ordre, created_at
             FROM produit_media
             WHERE id_produit = :id_produit
             ORDER BY ordre ASC, id_media ASC'
        );
        $stmt->execute([':id_produit' => $idProduit]);

        return $stmt->fetchAll();
    }

    /**
     * Fetch a single media row by id.
     *
     * @return array<string, mixed>|null
     */
    public static function find(int $idMedia): ?array
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_media, id_produit, chemin, type, ordre, created_at
             FROM produit_media
             WHERE id_media = :id_media'
        );
        $stmt->execute([':id_media' => $idMedia]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Insert a media record for a product and return the new id.
     */
    public static function insert(int $idProduit, string $chemin, string $type, int $ordre = 1): int
    {
        $type = $type === 'video' ? 'video' : 'image';
        $pdo = MarketplaceConfig::getConnexion();
        $stmt = $pdo->prepare(
            'INSERT INTO produit_media (id_produit, chemin, type, ordre)
             VALUES (:id_produit, :chemin, :type, :ordre)'
        );
        $stmt->execute([
            ':id_produit' => $idProduit,
            ':chemin'     => $chemin,
            ':type'       => $type,
            ':ordre'      => max(1, $ordre),
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Delete a media row from the database only (returns stored path for post-commit file cleanup).
     */
    public static function deleteRowById(int $idMedia): ?string
    {
        $row = self::find($idMedia);
        if ($row === null) {
            return null;
        }

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'DELETE FROM produit_media WHERE id_media = :id_media'
        );
        $stmt->execute([':id_media' => $idMedia]);

        return (string) ($row['chemin'] ?? '');
    }

    /**
     * Delete a media row and its file on disk.
     */
    public static function deleteById(int $idMedia): bool
    {
        $row = self::find($idMedia);
        if ($row === null) {
            return false;
        }

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'DELETE FROM produit_media WHERE id_media = :id_media'
        );
        $deleted = $stmt->execute([':id_media' => $idMedia]);

        if ($deleted) {
            self::deleteFile((string) ($row['chemin'] ?? ''));
        }

        return $deleted;
    }

    /**
     * Delete every media file on disk and every row for a product.
     */
    public static function deleteForProduit(int $idProduit): void
    {
        $items = self::forProduit($idProduit);

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'DELETE FROM produit_media WHERE id_produit = :id_produit'
        );
        $stmt->execute([':id_produit' => $idProduit]);

        foreach ($items as $item) {
            self::deleteFile((string) ($item['chemin'] ?? ''));
        }
    }

    /**
     * Keep `produit.image` synchronized with the first media (cover).
     */
    public static function syncCover(int $idProduit): ?string
    {
        $pdo = MarketplaceConfig::getConnexion();
        $stmt = $pdo->prepare(
            'SELECT chemin
             FROM produit_media
             WHERE id_produit = :id_produit
             ORDER BY ordre ASC, id_media ASC
             LIMIT 1'
        );
        $stmt->execute([':id_produit' => $idProduit]);
        $cover = $stmt->fetchColumn();
        $coverPath = is_string($cover) && trim($cover) !== '' ? $cover : null;

        $update = $pdo->prepare(
            'UPDATE produit SET image = :image WHERE id_prod = :id_prod'
        );
        $update->execute([
            ':image'   => $coverPath,
            ':id_prod' => $idProduit,
        ]);

        return $coverPath;
    }

    /**
     * Next order index for a product's media items.
     */
    public static function nextOrder(int $idProduit): int
    {
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT COALESCE(MAX(ordre), 0) + 1 FROM produit_media WHERE id_produit = :id_produit'
        );
        $stmt->execute([':id_produit' => $idProduit]);

        return max(1, (int) $stmt->fetchColumn());
    }

    /**
     * Validate and store multiple uploaded media files (`medias[]`).
     *
     * @param array<string, mixed>|null $files $_FILES['medias'] entry
     * @return array{items: array<int, array{chemin: string, type: string}>, errors: array<int, string>}
     */
    public static function validateAndStoreUploads(?array $files, int $keptExistingCount = 0): array
    {
        $entries = self::normaliseUploadedFiles($files);
        $totalCount = $keptExistingCount + count($entries);
        $errors = [];

        if ($totalCount < self::MIN_FILES) {
            $errors[] = 'Au moins 1 média (image ou vidéo) est requis pour le produit.';
            return ['items' => [], 'errors' => $errors];
        }

        if ($totalCount > self::MAX_FILES) {
            $errors[] = 'Maximum ' . self::MAX_FILES . ' médias autorisés par produit (total actuel : ' . $totalCount . ').';
            return ['items' => [], 'errors' => $errors];
        }

        if ($entries === []) {
            return ['items' => [], 'errors' => []];
        }

        $validated = [];
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        foreach ($entries as $entry) {
            $origName = (string) ($entry['name'] ?? 'fichier');
            $errCode = (int) ($entry['error'] ?? UPLOAD_ERR_NO_FILE);

            if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
                $errors[] = 'Le fichier « ' . $origName . ' » dépasse la taille maximale autorisée.';
                continue;
            }

            if ($errCode !== UPLOAD_ERR_OK) {
                $errors[] = 'Échec du téléchargement pour « ' . $origName . ' ».';
                continue;
            }

            $tmpName = (string) ($entry['tmp_name'] ?? '');
            $size = (int) ($entry['size'] ?? 0);

            if ($tmpName === '' || !is_uploaded_file($tmpName)) {
                $errors[] = 'Fichier téléchargé invalide : « ' . $origName . ' ».';
                continue;
            }

            $mime = (string) $finfo->file($tmpName);

            if (isset(self::IMAGE_MIMES[$mime])) {
                if ($size <= 0 || $size > self::IMAGE_MAX_BYTES) {
                    $errors[] = 'L\'image « ' . $origName . ' » ne doit pas dépasser 5 Mo.';
                    continue;
                }
                if (@getimagesize($tmpName) === false) {
                    $errors[] = 'Le fichier « ' . $origName . ' » n\'est pas une image valide.';
                    continue;
                }
                $validated[] = [
                    'tmp_name' => $tmpName,
                    'ext'      => self::IMAGE_MIMES[$mime],
                    'type'     => 'image',
                    'name'     => $origName,
                ];
            } elseif (isset(self::VIDEO_MIMES[$mime])) {
                if ($size <= 0 || $size > self::VIDEO_MAX_BYTES) {
                    $errors[] = 'La vidéo « ' . $origName . ' » ne doit pas dépasser 20 Mo.';
                    continue;
                }
                $validated[] = [
                    'tmp_name' => $tmpName,
                    'ext'      => self::VIDEO_MIMES[$mime],
                    'type'     => 'video',
                    'name'     => $origName,
                ];
            } else {
                $errors[] = 'Format non autorisé pour « ' . $origName . ' » (acceptés : JPG, JPEG, PNG, WebP, GIF, MP4, WebM).';
            }
        }

        if ($errors !== []) {
            return ['items' => [], 'errors' => $errors];
        }

        $targetDir = dirname(__DIR__) . '/' . self::UPLOAD_DIR_RELATIVE;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return [
                'items'  => [],
                'errors' => ['Impossible de créer le dossier de stockage ' . self::UPLOAD_DIR_RELATIVE . '/.'],
            ];
        }

        $stored = [];
        foreach ($validated as $file) {
            $filename = uniqid('prod_', true) . '.' . $file['ext'];
            $destination = $targetDir . '/' . $filename;

            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                foreach ($stored as $item) {
                    self::deleteFile($item['chemin']);
                }
                return [
                    'items'  => [],
                    'errors' => ['Impossible d\'enregistrer le fichier « ' . $file['name'] . ' ».'],
                ];
            }

            $stored[] = [
                'chemin' => self::UPLOAD_DIR_RELATIVE . '/' . $filename,
                'type'   => $file['type'],
            ];
        }

        return ['items' => $stored, 'errors' => []];
    }

    /**
     * Delete an uploaded media file from disk if it belongs to product storage.
     */
    public static function deleteFile(?string $chemin): void
    {
        if ($chemin === null || trim($chemin) === '') {
            return;
        }

        $relative = ltrim(str_replace('\\', '/', $chemin), '/');
        $moduleRoot = dirname(__DIR__);

        if (str_starts_with($relative, self::UPLOAD_DIR_RELATIVE . '/')) {
            $path = $moduleRoot . '/' . $relative;
            if (is_file($path)) {
                @unlink($path);
            }
            return;
        }

        // Legacy uploads/produits/... DB path mapped to Views/assets/uploads/produits/...
        if (str_starts_with($relative, 'uploads/produits/')) {
            $path = $moduleRoot . '/Views/assets/' . $relative;
            if (is_file($path)) {
                @unlink($path);
            }
            return;
        }

        // Legacy uploaded files stored in Views/assets/img/produits/ (keep bundled .svg samples intact? No, only unlink non-placeholder or any legacy upload).
        if (str_starts_with($relative, 'produits/') && !str_ends_with($relative, '.svg')) {
            $path = $moduleRoot . '/Views/assets/img/' . $relative;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * Tell whether a file path points to a supported video format.
     */
    public static function isVideoPath(?string $chemin): bool
    {
        if ($chemin === null) {
            return false;
        }

        $ext = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));
        return in_array($ext, ['mp4', 'webm'], true);
    }

    /**
     * Normalise PHP's multi-file $_FILES structure into a flat list.
     *
     * @param array<string, mixed>|null $files
     * @return array<int, array<string, mixed>>
     */
    private static function normaliseUploadedFiles(?array $files): array
    {
        if ($files === null || !isset($files['error'])) {
            return [];
        }

        $entries = [];
        if (is_array($files['error'])) {
            foreach ($files['error'] as $idx => $error) {
                if ((int) $error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $entries[] = [
                    'name'     => $files['name'][$idx] ?? 'fichier',
                    'type'     => $files['type'][$idx] ?? '',
                    'tmp_name' => $files['tmp_name'][$idx] ?? '',
                    'error'    => (int) $error,
                    'size'     => (int) ($files['size'][$idx] ?? 0),
                ];
            }
        } elseif ((int) $files['error'] !== UPLOAD_ERR_NO_FILE) {
            $entries[] = $files;
        }

        return $entries;
    }
}
