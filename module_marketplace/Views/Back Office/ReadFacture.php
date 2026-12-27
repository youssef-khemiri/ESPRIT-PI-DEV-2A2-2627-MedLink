<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office invoice list.
 *
 * Expected from the controller: $factures, $totalFacture.
 */

$factures = isset($factures) && is_array($factures) ? $factures : [];
$totalFacture = isset($totalFacture) ? (float) $totalFacture : 0.0;

$nomClient = static function (array $facture): string {
    $nom = trim((string) ($facture['client_nom'] ?? ''));

    return $nom !== '' ? $nom : 'Client #' . (int) ($facture['id_user'] ?? 0);
};

$statutBadge = static function (string $statut): string {
    return match ($statut) {
        'Confirmée', 'Livrée', 'Payée' => 'bo-status ok',
        'Annulée', 'Refusée' => 'bo-status error',
        default => 'bo-status pending',
    };
};
?>
<section class="admin-page" aria-labelledby="titre-factures">
    <div class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Back Office · Facturation</span>
                <h1 class="bo-title" id="titre-factures">Gestion des factures</h1>
                <p class="muted">
                    <?php echo count($factures); ?> facture(s) · total facturé
                    <strong><?php echo e(formatPrix($totalFacture)); ?></strong>
                </p>
            </div>
        </div>

        <?php if ($factures === []): ?>
            <div class="empty">
                <p class="empty-title">Aucune facture</p>
                <p>Les factures sont créées automatiquement lors de la validation d'une commande.</p>
            </div>
        <?php else: ?>
            <div class="bo-table-wrap">
                <table class="bo-table">
                    <caption class="sr-only">Toutes les factures</caption>
                    <thead>
                        <tr>
                            <th scope="col">Facture</th>
                            <th scope="col">Commande</th>
                            <th scope="col">Client</th>
                            <th scope="col">Émise le</th>
                            <th scope="col">Total TTC</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($factures as $facture): ?>
                            <?php $idFacture = (int) $facture['id_facture']; ?>
                            <tr>
                                <td><strong><?php echo e($facture['numero'] ?? '—'); ?></strong></td>
                                <td>
                                    <a href="<?php echo e(marketplace_url('index.php?page=admin-commande&action=show&id=' . (int) $facture['id_commande'])); ?>">
                                        <?php echo e($facture['numero_commande'] ?? '—'); ?>
                                    </a>
                                </td>
                                <td><?php echo e($nomClient($facture)); ?></td>
                                <td><?php echo e(date_fr($facture['date_emission'] ?? null)); ?></td>
                                <td><?php echo e(formatPrix($facture['total_ttc'] ?? 0)); ?></td>
                                <td>
                                    <span class="<?php echo $statutBadge((string) ($facture['status'] ?? '')); ?>">
                                        <?php echo e($facture['status'] ?? ''); ?>
                                    </span>
                                    <?php if (($facture['status'] ?? '') === 'Annulée'): ?>
                                        <span class="muted small">(exclue du total)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a class="bo-btn bo-btn-sm"
                                           href="<?php echo e(marketplace_url('index.php?page=admin-facture&action=show&id=' . $idFacture)); ?>">PDF</a>

                                        <form class="bo-form" action="<?php echo e(marketplace_url('index.php?page=admin-facture&action=regenerate&id=' . $idFacture)); ?>"
                                              method="post"
                                              data-confirm="Resynchroniser les totaux de cette facture ?">
                                            <button type="submit" class="bo-btn bo-btn-light bo-btn-sm">Resynchroniser</button>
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
