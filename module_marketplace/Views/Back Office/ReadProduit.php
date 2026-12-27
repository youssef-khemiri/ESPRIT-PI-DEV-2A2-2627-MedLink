<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office product table.
 *
 * Expected from the controller: $produits, $categories, $totalStock,
 * $valeurStock, $alertes.
 */

$produits = isset($produits) && is_array($produits) ? $produits : [];
$categories = isset($categories) && is_array($categories) ? $categories : [];
$totalStock = isset($totalStock) ? (int) $totalStock : 0;
$valeurStock = isset($valeurStock) ? (float) $valeurStock : 0.0;
$alertes = isset($alertes) ? (int) $alertes : 0;
$categorieActive = (string) ($_GET['categorie'] ?? '');
?>
<section class="admin-page" aria-labelledby="titre-produits">
    <div class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Back Office · Catalogue</span>
                <h1 class="bo-title" id="titre-produits">Gestion des produits</h1>
                <p class="muted">Créer, modifier et retirer les produits du catalogue.</p>
            </div>
            <div class="page-head-actions">
                <a class="bo-btn bo-btn-coral" href="<?php echo e(marketplace_url('index.php?page=admin-produit&action=create')); ?>">Nouveau produit</a>
            </div>
        </div>

        <div class="bo-stats bo-stats--3">
            <div class="bo-stat">
                <p class="value"><?php echo count($produits); ?></p>
                <p class="label">Produits affichés</p>
            </div>
            <div class="bo-stat">
                <p class="value"><?php echo $totalStock; ?></p>
                <p class="label">Unités en stock</p>
            </div>
            <div class="bo-stat">
                <p class="value"><?php echo e(formatPrix($valeurStock)); ?></p>
                <p class="label">Valeur du stock</p>
            </div>
        </div>

        <?php if ($alertes > 0): ?>
            <div class="bo-notice bo-notice--error" role="status">
                <?php echo $alertes; ?> produit(s) sous le seuil de <?php echo (int) MARKETPLACE_STOCK_FAIBLE; ?> unités.
            </div>
        <?php endif; ?>

        <div class="amount-chips">
            <a class="amount-chip <?php echo $categorieActive === '' ? 'active' : ''; ?>"
               href="<?php echo e(marketplace_url('index.php?page=admin-produit')); ?>">Toutes</a>
            <?php foreach ($categories as $categorie): ?>
                <a class="amount-chip <?php echo $categorieActive === $categorie ? 'active' : ''; ?>"
                   href="<?php echo e(marketplace_url('index.php?page=admin-produit&categorie=' . urlencode($categorie))); ?>">
                    <?php echo e(marketplace_produit_category_label($categorie)); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($produits === []): ?>
            <div class="empty">
                <p class="empty-title">Aucun produit</p>
                <p>Commencez par publier un premier produit.</p>
                <a class="bo-btn bo-btn-coral" href="<?php echo e(marketplace_url('index.php?page=admin-produit&action=create')); ?>">Nouveau produit</a>
            </div>
        <?php else: ?>
            <div class="bo-table-wrap">
                <table class="bo-table">
                    <caption class="sr-only">Produits du catalogue</caption>
                    <thead>
                        <tr>
                            <th scope="col">Produit</th>
                            <th scope="col">Catégorie</th>
                            <th scope="col">Prix HT</th>
                            <th scope="col">Stock</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produits as $produit): ?>
                            <?php
                            $idProduit = (int) $produit['id_prod'];
                            $stock = (int) $produit['stock'];
                            $stockTone = $stock <= 0 ? 'error' : ($stock <= MARKETPLACE_STOCK_FAIBLE ? 'pending' : 'ok');
                            $stockLabel = $stock <= 0 ? 'Épuisé' : ($stock <= MARKETPLACE_STOCK_FAIBLE ? 'Stock faible : ' . $stock : 'En stock');
                            ?>
                            <tr>
                                <td>
                                    <div class="cart-product">
                                        <?php
                                        $coverChemin = $produit['cover_chemin'] ?? ($produit['image'] ?? null);
                                        echo marketplace_render_media_thumb(is_string($coverChemin) ? $coverChemin : null, 64, 48);
                                        ?>
                                        <div>
                                            <strong><?php echo e($produit['nom_prod'] ?? 'Produit'); ?></strong>
                                            <span class="muted small">#<?php echo $idProduit; ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo e(marketplace_produit_category_label($produit['categorie'] ?? null)); ?></td>
                                <td><?php echo e(formatPrix($produit['prix'] ?? 0)); ?></td>
                                <td><span class="bo-status <?php echo $stockTone; ?>"><?php echo e($stockLabel); ?></span></td>
                                <td>
                                    <div class="row-actions">
                                        <a class="bo-btn bo-btn-light bo-btn-sm"
                                           href="<?php echo e(marketplace_url('index.php?page=admin-produit&action=update&id=' . $idProduit)); ?>">Modifier</a>
                                        <form action="<?php echo e(marketplace_url('index.php?page=admin-produit&action=delete&id=' . $idProduit)); ?>"
                                              method="post"
                                              data-confirm="Supprimer ce produit ? Les commandes passées conservent leur historique.">
                                            <button type="submit" class="bo-btn bo-btn-danger bo-btn-sm">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
