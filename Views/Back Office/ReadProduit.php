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
                <p class="module-eyebrow">Back Office · Catalogue</p>
                <h1 class="page-title module-title" id="titre-produits">Gestion des produits</h1>
                <p class="muted">Créer, modifier et retirer les produits du catalogue.</p>
            </div>
            <div class="page-head-actions">
                <a class="btn btn-primary" href="index.php?page=admin-produit&amp;action=create">Nouveau produit</a>
            </div>
        </div>

        <div class="stats-grid stats-grid--3">
            <div class="card stat-card">
                <p class="stat-number"><?php echo count($produits); ?></p>
                <p>Produits affichés</p>
            </div>
            <div class="card stat-card">
                <p class="stat-number"><?php echo $totalStock; ?></p>
                <p>Unités en stock</p>
            </div>
            <div class="card stat-card">
                <p class="stat-number"><?php echo e(formatPrix($valeurStock)); ?></p>
                <p>Valeur du stock</p>
            </div>
        </div>

        <?php if ($alertes > 0): ?>
            <div class="alert alert-error" role="status">
                <?php echo $alertes; ?> produit(s) sous le seuil de <?php echo (int) MARKETPLACE_STOCK_FAIBLE; ?> unités.
            </div>
        <?php endif; ?>

        <div class="amount-chips">
            <a class="amount-chip <?php echo $categorieActive === '' ? 'active' : ''; ?>"
               href="index.php?page=admin-produit">Toutes</a>
            <?php foreach ($categories as $categorie): ?>
                <a class="amount-chip <?php echo $categorieActive === $categorie ? 'active' : ''; ?>"
                   href="<?php echo e('index.php?page=admin-produit&categorie=' . urlencode($categorie)); ?>">
                    <?php echo e(marketplace_produit_category_label($categorie)); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($produits === []): ?>
            <div class="empty">
                <p class="empty-title">Aucun produit</p>
                <p>Commencez par publier un premier produit.</p>
                <a class="btn btn-primary" href="index.php?page=admin-produit&amp;action=create">Nouveau produit</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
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
                            [$stockClass, $stockLabel] = badge_stock($stock);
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
                                <td><span class="<?php echo $stockClass; ?>"><?php echo e($stockLabel); ?></span></td>
                                <td>
                                    <div class="row-actions">
                                        <a class="btn btn-small btn-outline"
                                           href="index.php?page=admin-produit&amp;action=update&amp;id=<?php echo $idProduit; ?>">Modifier</a>
                                        <form action="index.php?page=admin-produit&amp;action=delete&amp;id=<?php echo $idProduit; ?>"
                                              method="post"
                                              data-confirm="Supprimer ce produit ? Les commandes passées conservent leur historique.">
                                            <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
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
