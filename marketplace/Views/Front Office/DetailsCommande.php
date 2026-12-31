<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Customer order detail.
 *
 * Expected from the controller: $commande, $lignes, $facture, $flash.
 */

$commande = isset($commande) && is_array($commande) ? $commande : [];
$lignes = isset($lignes) && is_array($lignes) ? $lignes : [];
$facture = $facture ?? null;
$flash = $flash ?? null;

$totalHt = (float) ($commande['total_ht'] ?? 0);
$tva = (float) ($commande['tva'] ?? 0);
$remise = (float) ($commande['remise'] ?? 0);
$livraison = (float) ($commande['frais_livraison'] ?? 0);
$totalTtc = (float) ($commande['montant_totale'] ?? 0);
?>
<section class="order-detail" aria-labelledby="titre-commande">
    <div class="container">
        <a class="back-link" href="<?php echo e(marketplace_url('index.php?page=commande')); ?>">← Retour à mes commandes</a>

        <div class="order-head">
            <div>
                <p class="module-eyebrow">Commande</p>
                <h1 class="page-title module-title" id="titre-commande">Commande <?php echo e($commande['numero'] ?? ''); ?></h1>
                <p class="muted">
                    Passée le <?php echo e(date_fr($commande['date_cmd'] ?? null)); ?>
                    · <span class="<?php echo badge_statut((string) ($commande['status'] ?? '')); ?>"><?php echo e($commande['status'] ?? ''); ?></span>
                </p>
            </div>
            <div class="order-head-actions">
                <?php if ($facture !== null): ?>
                    <a class="btn btn-primary"
                       href="<?php echo e(marketplace_url('index.php?page=facture&action=show&id=' . (int) $facture['id_facture'])); ?>">
                        Télécharger la facture
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($flash !== null): ?>
            <div class="alert alert-<?php echo ($flash['type'] ?? '') === 'success' ? 'success' : 'error'; ?>" role="status">
                <?php echo e($flash['message'] ?? ''); ?>
            </div>
        <?php endif; ?>

        <div class="table-wrap">
            <table class="table">
                <caption class="sr-only">Articles de la commande</caption>
                <thead>
                    <tr>
                        <th scope="col">Produit</th>
                        <th scope="col">Prix unitaire</th>
                        <th scope="col">Quantité</th>
                        <th scope="col">Sous-total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lignes as $ligne): ?>
                        <tr>
                            <td>
                                <div class="cart-product">
                                    <?php echo marketplace_render_media_thumb($ligne['image'] ?? null, 64, 48); ?>
                                    <div>
                                        <?php if (!empty($ligne['id_produit'])): ?>
                                            <a href="<?php echo e(marketplace_url('index.php?page=produit&action=show&id=' . (int) $ligne['id_produit'])); ?>">
                                                <?php echo e($ligne['nom_produit'] ?? 'Produit'); ?>
                                            </a>
                                        <?php else: ?>
                                            <?php echo e($ligne['nom_produit'] ?? 'Produit'); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo e(formatPrix($ligne['prix_unitaire'] ?? 0)); ?></td>
                            <td><?php echo (int) ($ligne['quantite'] ?? 0); ?></td>
                            <td><?php echo e(formatPrix((float) ($ligne['prix_unitaire'] ?? 0) * (int) ($ligne['quantite'] ?? 0))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="order-totals">
            <?php require_once __DIR__ . '/../../Models/Paiement.php'; $infos = Paiement::resume($commande); ?>
            <?php if ($infos !== []): ?>
                <h3 style="margin:16px 0 6px;">Livraison et paiement</h3>
                <?php foreach ($infos as $libelle => $valeur): ?>
                    <p style="margin:2px 0;"><strong><?php echo e($libelle); ?> :</strong> <?php echo e($valeur); ?></p>
                <?php endforeach; ?>
            <?php endif; ?>

            <dl class="totals">
                <?php if ($remise > 0): ?>
                    <div class="is-discount">
                        <dt>Remise<?php echo !empty($commande['code_promo']) ? ' (' . e($commande['code_promo']) . ')' : ''; ?></dt>
                        <dd>-<?php echo e(formatPrix($remise)); ?></dd>
                    </div>
                <?php endif; ?>
                <div>
                    <dt>Total HT</dt>
                    <dd><?php echo e(formatPrix($totalHt)); ?></dd>
                </div>
                <div>
                    <dt>TVA</dt>
                    <dd><?php echo e(formatPrix($tva)); ?></dd>
                </div>
                <div>
                    <dt>Livraison</dt>
                    <dd><?php echo $livraison > 0 ? e(formatPrix($livraison)) : (($commande['mode_livraison'] ?? '') === 'retrait' ? 'Retrait sur place' : 'Offerte'); ?></dd>
                </div>
                <div class="is-total">
                    <dt>Total TTC</dt>
                    <dd><?php echo e(formatPrix($totalTtc)); ?></dd>
                </div>
            </dl>
        </div>
    </div>
</section>
