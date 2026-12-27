<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Cart page with its price calculator.
 *
 * Expected from the controller: $items, $totals, $promo, $flash.
 */

$items = isset($items) && is_array($items) ? $items : [];
$totals = isset($totals) && is_array($totals) ? $totals : [];
$promo = $promo ?? null;
$flash = $flash ?? null;

$totalHt = (float) ($totals['total_ht'] ?? 0);
$resteLivraison = max(0.0, MARKETPLACE_SEUIL_LIVRAISON_GRATUITE - $totalHt);
?>
<section class="cart-page" aria-labelledby="titre-panier">
    <div class="container">
        <div class="fo-page-header">
            <div>
                <p class="module-eyebrow">MARKETPLACE</p>
                <h1 class="page-title module-title" id="titre-panier">Mon panier</h1>
                <p class="fo-page-subtitle">Vérifiez vos articles, appliquez un code promo et finalisez votre commande.</p>
            </div>
        </div>

        <div class="fo-hero-banner" role="region" aria-label="Information livraison">
            <div class="fo-hero-icon" aria-hidden="true">
                <svg><use href="#i-cart"></use></svg>
            </div>
            <p class="fo-hero-text">
                <?php if ($totalHt < MARKETPLACE_SEUIL_LIVRAISON_GRATUITE): ?>
                    Plus que <strong><?php echo e(formatPrix($resteLivraison)); ?></strong> d'achat HT pour bénéficier de la livraison offerte.
                <?php else: ?>
                    Bonne nouvelle : votre panier bénéficie de la livraison offerte !
                <?php endif; ?>
            </p>
        </div>

        <?php if ($flash !== null): ?>
            <div class="alert alert-<?php echo ($flash['type'] ?? '') === 'success' ? 'success' : 'error'; ?>" role="status">
                <?php echo e($flash['message'] ?? ''); ?>
            </div>
        <?php endif; ?>

        <?php if ($items === []): ?>
            <div class="empty">
                <p class="empty-title">Votre panier est vide</p>
                <p>Parcourez le catalogue pour ajouter du matériel médical.</p>
                <a class="btn btn-primary" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Voir le catalogue</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="cart-main">
                    <form action="<?php echo e(marketplace_url('index.php?page=panier&action=update')); ?>" method="post" id="cart-update">
                        <div class="table-wrap">
                            <table class="table cart-table">
                                <caption class="sr-only">Produits de votre panier</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Produit</th>
                                        <th scope="col">Prix unitaire</th>
                                        <th scope="col">Quantité</th>
                                        <th scope="col">Sous-total</th>
                                        <th scope="col"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <?php $idProduit = (int) $item['id_prod']; ?>
                                        <tr>
                                            <td>
                                                <div class="cart-product">
                                                    <?php echo marketplace_render_media_thumb($item['image'] ?? null, 64, 48); ?>
                                                    <div>
                                                        <a href="<?php echo e(marketplace_url('index.php?page=produit&action=show&id=' . $idProduit)); ?>">
                                                            <?php echo e($item['nom_prod'] ?? 'Produit'); ?>
                                                        </a>
                                                        <?php if (empty($item['disponible'])): ?>
                                                            <span class="badge badge-cancelled">Stock insuffisant</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo e(formatPrix($item['prix'] ?? 0)); ?></td>
                                            <td>
                                                <label class="sr-only" for="qte-<?php echo $idProduit; ?>">Quantité pour <?php echo e($item['nom_prod'] ?? ''); ?></label>
                                                <input class="input input--qty" type="number"
                                                       id="qte-<?php echo $idProduit; ?>"
                                                       name="qte[<?php echo $idProduit; ?>]"
                                                       value="<?php echo (int) ($item['quantite'] ?? 1); ?>"
                                                       min="0" max="<?php echo min(99, max((int) ($item['stock'] ?? 0), (int) ($item['quantite'] ?? 1))); ?>">
                                            </td>
                                            <td><?php echo e(formatPrix($item['sous_total'] ?? 0)); ?></td>
                                            <td>
                                                <button type="submit" form="remove-<?php echo $idProduit; ?>"
                                                        class="btn btn-small btn-outline"
                                                        aria-label="Retirer <?php echo e($item['nom_prod'] ?? 'ce produit'); ?> du panier">
                                                    Retirer
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="cart-actions">
                            <button type="submit" class="btn btn-outline">Mettre à jour les quantités</button>
                            <a class="btn btn-outline" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Continuer mes achats</a>
                        </div>
                    </form>

                    <?php foreach ($items as $item): ?>
                        <form id="remove-<?php echo (int) $item['id_prod']; ?>"
                              action="<?php echo e(marketplace_url('index.php?page=panier&action=remove')); ?>" method="post">
                            <input type="hidden" name="id_prod" value="<?php echo (int) $item['id_prod']; ?>">
                        </form>
                    <?php endforeach; ?>

                    <form action="<?php echo e(marketplace_url('index.php?page=panier&action=clear')); ?>" method="post"
                          data-confirm="Vider tout le panier ?">
                        <button type="submit" class="btn btn-small btn-danger">Vider le panier</button>
                    </form>
                </div>

                <aside class="cart-summary" aria-labelledby="titre-recapitulatif">
                    <h2 id="titre-recapitulatif">Récapitulatif</h2>

                    <?php if ($totalHt < MARKETPLACE_SEUIL_LIVRAISON_GRATUITE): ?>
                        <p class="cart-shipping-note">
                            Plus que <strong><?php echo e(formatPrix($resteLivraison)); ?></strong> d'achat HT
                            pour la livraison offerte.
                        </p>
                    <?php else: ?>
                        <p class="cart-shipping-note is-free">Livraison offerte ✔</p>
                    <?php endif; ?>

                    <dl class="totals">
                        <div>
                            <dt>Sous-total</dt>
                            <dd><?php echo e(formatPrix($totals['sous_total'] ?? 0)); ?></dd>
                        </div>
                        <?php if ((float) ($totals['remise'] ?? 0) > 0): ?>
                            <div class="is-discount">
                                <dt>Remise <?php echo $promo !== null ? '(' . e($promo['code']) . ')' : ''; ?></dt>
                                <dd>-<?php echo e(formatPrix($totals['remise'] ?? 0)); ?></dd>
                            </div>
                        <?php endif; ?>
                        <div>
                            <dt>Total HT</dt>
                            <dd><?php echo e(formatPrix($totals['total_ht'] ?? 0)); ?></dd>
                        </div>
                        <div>
                            <dt>TVA <?php echo e((string) (MARKETPLACE_TVA * 100)); ?> %</dt>
                            <dd><?php echo e(formatPrix($totals['tva'] ?? 0)); ?></dd>
                        </div>
                        <div>
                            <dt>Livraison</dt>
                            <dd><?php echo ((float) ($totals['livraison'] ?? 0) > 0) ? e(formatPrix($totals['livraison'])) : 'Offerte'; ?></dd>
                        </div>
                        <div class="is-total">
                            <dt>Total TTC</dt>
                            <dd><?php echo e(formatPrix($totals['total_ttc'] ?? 0)); ?></dd>
                        </div>
                    </dl>

                    <form action="<?php echo e(marketplace_url('index.php?page=panier&action=promo')); ?>" method="post" class="promo-form">
                        <label for="code">Code promo</label>
                        <div class="promo-row">
                            <input class="input" type="text" id="code" name="code"
                                   value="<?php echo $promo !== null ? e($promo['code']) : ''; ?>"
                                   placeholder="MEDLINK10" maxlength="50">
                            <button type="submit" class="btn btn-outline">Appliquer</button>
                        </div>
                    </form>

                    <?php if ($promo !== null): ?>
                        <form action="<?php echo e(marketplace_url('index.php?page=panier&action=promo')); ?>" method="post">
                            <input type="hidden" name="remove" value="1">
                            <button type="submit" class="btn btn-small btn-outline">Retirer le code promo</button>
                        </form>
                    <?php endif; ?>

                    <form action="<?php echo e(marketplace_url('index.php?page=panier&action=checkout')); ?>" method="post">
                        <button type="submit" class="btn btn-primary btn-block">Valider ma commande</button>
                    </form>

                    <?php if (marketplace_current_user_id() === null): ?>
                        <p class="muted small">
                            Vous devrez vous connecter pour finaliser la commande.
                        </p>
                    <?php endif; ?>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>
