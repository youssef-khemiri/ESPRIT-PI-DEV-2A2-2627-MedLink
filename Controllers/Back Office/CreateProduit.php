<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office create product action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Produit.php';
require_once __DIR__ . '/../../Models/ProduitMedia.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('CreateProduit')) {
    final class CreateProduit
    {
        public function run(): void
        {
            $errors = [];
            $produit = [
                'nom_prod' => '',
                'description' => '',
                'prix' => '',
                'stock' => 0,
                'categorie' => '',
                'image' => null,
            ];

            if (marketplace_post_too_large()) {
                $errors[] = 'Les fichiers envoyés dépassent la taille maximale autorisée par le serveur (post_max_size).';
            } elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                $produit['nom_prod'] = trim((string) ($_POST['nom_prod'] ?? ''));
                $produit['description'] = trim((string) ($_POST['description'] ?? ''));
                $produit['prix'] = $_POST['prix'] ?? '';
                $produit['stock'] = $_POST['stock'] ?? 0;
                $produit['categorie'] = trim((string) ($_POST['categorie'] ?? ''));

                $errors = marketplace_validate_produit($produit);
                $mediaResult = ProduitMedia::validateAndStoreUploads($_FILES['medias'] ?? null, 0);
                $uploadedItems = $mediaResult['items'];
                $errors = array_merge($errors, $mediaResult['errors']);

                if ($errors === []) {
                    $produit['image'] = $uploadedItems[0]['chemin'] ?? null;
                    $pdo = MarketplaceConfig::getConnexion();

                    try {
                        $pdo->beginTransaction();

                        $entity = new Produit(
                            0,
                            $produit['nom_prod'],
                            $produit['description'],
                            (float) $produit['prix'],
                            (int) $produit['stock'],
                            $produit['categorie'],
                            $produit['image']
                        );

                        if (!$entity->create()) {
                            throw new RuntimeException('Erreur lors de la création du produit en base de données.');
                        }

                        $newProdId = $entity->getIdProd();
                        $ordre = 1;
                        foreach ($uploadedItems as $item) {
                            ProduitMedia::insert($newProdId, $item['chemin'], $item['type'], $ordre++);
                        }
                        ProduitMedia::syncCover($newProdId);
                        $pdo->commit();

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
                'Créer un produit',
                'admin-produit',
                [
                    'mode' => 'create',
                    'produit' => $produit,
                    'errors' => $errors,
                    'success' => null,
                    'actionUrl' => marketplace_url('index.php?page=admin-produit&action=create'),
                    'categories' => marketplace_produit_categories(),
                    'existingMedias' => [],
                ]
            );
        }
    }
}
