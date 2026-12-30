<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Page « Vendre » : formulaire de proposition d'un produit et suivi de ses publications.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Annonce.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadVendre')) {
    final class ReadVendre
    {
        public function run(): void
        {
            $userId = (int) marketplace_current_user_id();
            $errors = [];
            $old = ['nom_prod' => '', 'description' => '', 'prix' => '', 'stock' => '1', 'categorie' => '', 'telephone' => ''];

            if (marketplace_post_too_large()) {
                $errors[] = 'La photo envoyée est trop volumineuse.';
            } elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                foreach ($old as $key => $unused) {
                    $old[$key] = trim((string) ($_POST[$key] ?? ''));
                }
                $old['prix'] = str_replace(',', '.', $old['prix']);

                if (!marketplace_verify_csrf_token($_POST['csrf_token'] ?? null)) {
                    $errors[] = 'Session expirée : renvoyez le formulaire.';
                }
                $errors = array_merge($errors, marketplace_validate_produit($old));
                if (!preg_match('/^\+?[0-9 ]{8,20}$/', $old['telephone'])) {
                    $errors[] = 'Indiquez un numéro de téléphone valide (au moins 8 chiffres).';
                }

                if ($errors === []) {
                    $upload = ProduitMedia::validateAndStoreUploads($_FILES['photo'] ?? null, 0);
                    $errors = $upload['errors'];
                    $item = $upload['items'][0] ?? null;
                    if ($item !== null && ($item['type'] !== 'image' || count($upload['items']) > 1)) {
                        foreach ($upload['items'] as $stored) {
                            ProduitMedia::deleteFile($stored['chemin']);
                        }
                        $errors[] = 'Envoyez une seule photo (JPG, PNG, WebP ou GIF).';
                    } elseif ($errors === [] && $item !== null) {
                        Annonce::create($userId, $old + ['image' => $item['chemin']]);
                        $_SESSION['vente_envoyee'] = true;
                        marketplace_redirect('index.php?page=vendre');
                    }
                }
            }

            $envoyee = !empty($_SESSION['vente_envoyee']);
            unset($_SESSION['vente_envoyee']);

            marketplace_render(
                __DIR__ . '/../../Views/Front Office/Vendre.php',
                'Vendre un produit',
                'vendre',
                [
                    'errors' => $errors,
                    'old' => $old,
                    'envoyee' => $envoyee,
                    'categories' => marketplace_produit_categories(),
                    'annonces' => Annonce::forUser($userId),
                ]
            );
        }
    }
}
