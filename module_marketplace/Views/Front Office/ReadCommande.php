<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Customer order history.
 *
 * Expected from the controller: $commandes, $factures, $flash.
 */

$commandes = isset($commandes) && is_array($commandes) ? $commandes : [];
$factures = isset($factures) && is_array($factures) ? $factures : [];
$flash = $flash ?? null;

$statusFiltre = (string) ($_GET['status'] ?? '');
$dateFrom = (string) ($_GET['date_from'] ?? '');
$dateTo = (string) ($_GET['date_to'] ?? '');
$statuts = isset($statuts) && is_array($statuts) ? $statuts : [];
?>
<section class="read-commande" aria-labelledby="titre-commandes">
    <div class="container">
        <div class="fo-page-header">
            <div>
                <p class="module-eyebrow">MARKETPLACE</p>
                <h1 class="page-title module-title" id="titre-commandes">Mes commandes</h1>
                <p class="fo-page-subtitle">Suivez l'avancement de vos achats et téléchargez vos factures PDF.</p>
            </div>
        </div>

        <div class="fo-hero-banner" role="region" aria-label="Suivi des commandes">
            <div class="fo-hero-icon" aria-hidden="true">
                <svg><use href="#i-inbox"></use></svg>
            </div>
            <p class="fo-hero-text">
                Retrouvez l'historique complet de vos commandes MedLink, leurs montants TTC en TND et leur statut d'expédition.
            </p>
        </div>

        <?php if ($flash !== null): ?>
            <div class="alert alert-<?php echo ($flash['type'] ?? '') === 'success' ? 'success' : 'error'; ?>" role="status">
                <?php echo e($flash['message'] ?? ''); ?>
            </div>
        <?php endif; ?>

        <form class="filter-bar filter-bar--compact" action="<?php echo e(marketplace_url('index.php')); ?>" method="get" aria-label="Filtrer mes commandes">
            <input type="hidden" name="page" value="commande">

            <div class="filter-field">
                <label for="f-statut">Statut</label>
                <select class="input" id="f-statut" name="status">
                    <option value="">Tous</option>
                    <?php foreach ($statuts as $statut): ?>
                        <option value="<?php echo e($statut); ?>"<?php echo $statusFiltre === $statut ? ' selected' : ''; ?>>
                            <?php echo e($statut); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-field">
                <label for="f-date-from">Du</label>
                <input class="input" type="date" id="f-date-from" name="date_from" value="<?php echo e($dateFrom); ?>">
            </div>

            <div class="filter-field">
                <label for="f-date-to">Au</label>
                <input class="input" type="date" id="f-date-to" name="date_to" value="<?php echo e($dateTo); ?>">
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a class="btn btn-outline" href="<?php echo e(marketplace_url('index.php?page=commande')); ?>">Réinitialiser</a>
            </div>
        </form>

        <?php if ($commandes === []): ?>
            <div class="empty">
                <p class="empty-title">Aucune commande pour le moment</p>
                <p>Vos commandes apparaîtront ici après validation de votre panier.</p>
                <a class="btn btn-primary" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Retour au catalogue</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <caption class="sr-only">Liste de vos commandes</caption>
                    <thead>
                        <tr>
                            <th scope="col">Commande</th>
                            <th scope="col">Date</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Total TTC</th>
                            <th scope="col">Facture</th>
                            <th scope="col"><span class="sr-only">Détails</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commandes as $commande): ?>
                            <?php
                            $idCommande = (int) $commande['id_cmd'];
                            $facture = $factures[$idCommande] ?? null;
                            ?>
                            <tr>
                                <td><strong><?php echo e($commande['numero'] ?? '—'); ?></strong></td>
                                <td><?php echo e(date_fr($commande['date_cmd'] ?? null)); ?></td>
                                <td>
                                    <span class="<?php echo badge_statut((string) ($commande['status'] ?? '')); ?>">
                                        <?php echo e($commande['status'] ?? '—'); ?>
                                    </span>
                                </td>
                                <td><?php echo e(formatPrix($commande['montant_totale'] ?? 0)); ?></td>
                                <td>
                                    <?php if ($facture !== null): ?>
                                        <a class="btn btn-small btn-outline"
                                           href="<?php echo e(marketplace_url('index.php?page=facture&action=show&id=' . (int) $facture['id_facture'])); ?>">
                                            PDF
                                        </a>
                                    <?php else: ?>
                                        <span class="muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a class="btn btn-small btn-primary"
                                       href="<?php echo e(marketplace_url('index.php?page=commande&action=show&id=' . $idCommande)); ?>">
                                        Détails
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
