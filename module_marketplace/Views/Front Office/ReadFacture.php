<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Customer invoice list.
 *
 * Expected from the controller: $factures.
 */

$factures = isset($factures) && is_array($factures) ? $factures : [];
?>
<section class="facture-list" aria-labelledby="titre-factures">
    <div class="container">
        <div class="fo-page-header">
            <div>
                <p class="module-eyebrow">MARKETPLACE</p>
                <h1 class="page-title module-title" id="titre-factures">Mes factures</h1>
                <p class="fo-page-subtitle">Consultez et téléchargez vos factures acquittées en dinar tunisien.</p>
            </div>
        </div>

        <div class="fo-hero-banner" role="region" aria-label="Information facturation">
            <div class="fo-hero-icon" aria-hidden="true">
                <svg><use href="#i-receipt"></use></svg>
            </div>
            <p class="fo-hero-text">
                Chaque commande validée génère automatiquement une facture PDF détaillée avec TVA à 19 %.
            </p>
        </div>

        <?php if ($factures === []): ?>
            <div class="empty">
                <p class="empty-title">Aucune facture disponible</p>
                <p>Une facture est générée automatiquement à chaque commande validée.</p>
                <a class="btn btn-primary" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Voir le catalogue</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <caption class="sr-only">Liste de vos factures</caption>
                    <thead>
                        <tr>
                            <th scope="col">Facture</th>
                            <th scope="col">Commande</th>
                            <th scope="col">Émise le</th>
                            <th scope="col">Remise</th>
                            <th scope="col">Total HT</th>
                            <th scope="col">TVA</th>
                            <th scope="col">Livraison</th>
                            <th scope="col">Total TTC</th>
                            <th scope="col"><span class="sr-only">Téléchargement</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($factures as $facture): ?>
                            <?php
                            $remise = (float) ($facture['remise'] ?? 0);
                            $livraison = (float) ($facture['frais_livraison'] ?? 0);
                            ?>
                            <tr>
                                <td><strong><?php echo e($facture['numero'] ?? '—'); ?></strong></td>
                                <td><?php echo e($facture['numero_commande'] ?? '—'); ?></td>
                                <td><?php echo e(date_fr($facture['date_emission'] ?? null)); ?></td>
                                <td><?php echo $remise > 0 ? '-' . e(formatPrix($remise)) : '—'; ?></td>
                                <td><?php echo e(formatPrix($facture['total_ht'] ?? 0)); ?></td>
                                <td><?php echo e(formatPrix($facture['tva'] ?? 0)); ?></td>
                                <td><?php echo $livraison > 0 ? e(formatPrix($livraison)) : 'Offerte'; ?></td>
                                <td><?php echo e(formatPrix($facture['total_ttc'] ?? 0)); ?></td>
                                <td>
                                    <a class="btn btn-small btn-primary"
                                       href="<?php echo e(marketplace_url('index.php?page=facture&action=show&id=' . (int) $facture['id_facture'])); ?>">
                                        PDF
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
