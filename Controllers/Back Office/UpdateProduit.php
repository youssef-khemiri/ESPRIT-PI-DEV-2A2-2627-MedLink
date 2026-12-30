<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office update product action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Produit.php';
require_once __DIR__ . '/../../Models/ProduitMedia.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('UpdateProduit')) {
    final class UpdateProduit
    {
        public function run(int $id = 0): void
        {
            $id = marketplace_resolve_id($id, 'id_prod');

            if ($id <= 0) {
                marketplace_redirect('index.php?page=admin-produit');
            }

            $produit = Produit::find($id);

            if ($produit === null) {
                marketplace_redirect('index.php?page=admin-produit');
            }

            $errors = [];
            $requestedDeletes = [];
            $originalCategory = (string) ($produit['categorie'] ?? '');
            $existingMedias = ProduitMedia::forProduit($id);
            $existingMediaIds = array_map(
                static fn (array $m): int => (int) $m['id_media'],
                $existingMedias
            );

            if (marketplace_post_too_large()) {
                $errors[] = 'Les fichiers envoyés dépassent la taille maximale autorisée par le serveur (post_max_size).';
            } elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                $oldImage = $produit['image'] !== null ? (string) $produit['image'] : null;

                $produit['nom_prod'] = trim((string) ($_POST['nom_prod'] ?? ''));
                $produit['description'] = trim((string) ($_POST['description'] ?? ''));
                $produit['prix'] = $_POST['prix'] ?? '';
                $produit['stock'] = $_POST['stock'] ?? 0;
                $produit['categorie'] = trim((string) ($_POST['categorie'] ?? ''));

                $requestedDeletes = array_values(array_unique(array_filter(
                    array_map('intval', (array) ($_POST['delete_media'] ?? [])),
                    static fn (int $mid): bool => in_array($mid, $existingMediaIds, true)
                )));

                $keptCount = count($existingMedias) - count($requestedDeletes);

                $errors = marketplace_validate_produit($produit, $originalCategory);
                $mediaResult = ProduitMedia::validateAndStoreUploads($_FILES['medias'] ?? null, $keptCount);
                $uploadedItems = $mediaResult['items'];
                $errors = array_merge($errors, $mediaResult['errors']);

                if ($errors === []) {
                    $pdo = MarketplaceConfig::getConnexion();
                    $deletedFilesToUnlink = [];

                    try {
                        $pdo->beginTransaction();

                        $entity = new Produit(
                            $id,
                            $produit['nom_prod'],
                            $produit['description'],
                            (float) $produit['prix'],
                            (int) $produit['stock'],
                            $produit['categorie'],
                            $oldImage
                        );

                        if (!$entity->update()) {
                            throw new RuntimeException('Erreur lors de la mise à jour du produit en base de données.');
                        }

                        foreach ($requestedDeletes as $mediaId) {
                            $deletedPath = ProduitMedia::deleteRowById($mediaId);
                            if ($deletedPath !== null && $deletedPath !== '') {
                                $deletedFilesToUnlink[] = $deletedPath;
                            }
                        }

                        $ordre = ProduitMedia::nextOrder($id);
                        foreach ($uploadedItems as $item) {
                            ProduitMedia::insert($id, $item['chemin'], $item['type'], $ordre++);
                        }
                        ProduitMedia::syncCover($id);
                        $pdo->commit();

                        foreach ($deletedFilesToUnlink as $oldFile) {
                            ProduitMedia::deleteFile($oldFile);
                        }

                        marketplace_redirect('index.php?page=admin-produit');
                    } catch (Throwable) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        foreach ($uploadedItems as $item) {
                            ProduitMedia::deleteFile($item['chemin']);
                        }
                        $errors[] = 'Erreur lors de l\'enregistrement du produit. Veuillez réessayer.';
                    }
                } else {
                    foreach ($uploadedItems as $item) {
                        ProduitMedia::deleteFile($item['chemin']);
                    }
                }
            }

            marketplace_render(
                __DIR__ . '/../../Views/Back Office/ManageProduit.php',
                'Modifier un produit',
                'admin-produit',
                [
                    'mode' => 'edit',
                    'produit' => $produit,
                    'errors' => $errors,
                    'success' => null,
                    'actionUrl' => marketplace_url('index.php?page=admin-produit&action=update&id=' . $id),
                    'categories' => marketplace_produit_categories(),
                    'existingMedias' => $existingMedias,
                    'requestedDeletes' => $requestedDeletes,
                    'originalCategory' => $originalCategory,
                ]
            );
        }
    }
}
