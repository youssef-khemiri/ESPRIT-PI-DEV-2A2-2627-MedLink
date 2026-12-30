<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office order list.
 *
 * Expected from the controller: $commandes, $statuts.
 */

$commandes = isset($commandes) && is_array($commandes) ? $commandes : [];
$statuts = isset($statuts) && is_array($statuts) ? $statuts : [];
$statutFiltre = (string) ($_GET['status'] ?? '');

$nomClient = static function (array $commande): string {
    $nom = trim((string) ($commande['client_nom'] ?? ''));

    return $nom !== '' ? $nom : 'Client #' . (int) ($commande['id_user'] ?? 0);
};

$statutBadge = static function (string $statut): string {
    return match ($statut) {
        'Confirmée', 'Livrée' => 'bo-status ok',
        'Annulée' => 'bo-status error',
        default => 'bo-status pending',
    };
};
?>
<section class="admin-page" aria-labelledby="titre-commandes">
    <div class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Back Office · Ventes</span>
                <h1 class="bo-title" id="titre-commandes">Gestion des commandes</h1>
                <p class="muted">Suivre et faire évoluer le statut des commandes.</p>
            </div>
        </div>

        <form class="bo-form filter-bar filter-bar--compact" action="<?php echo e(marketplace_url('index.php')); ?>" method="get">
            <input type="hidden" name="page" value="admin-commande">
            <div class="filter-field">
                <label for="f-statut">Statut</label>
                <select class="input" id="f-statut" name="status">
                    <option value="">Tous les statuts</option>
                    <?php foreach ($statuts as $statut): ?>
                        <option value="<?php echo e($statut); ?>"<?php echo $statutFiltre === $statut ? ' selected' : ''; ?>>
                            <?php echo e($statut); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="bo-btn bo-btn-coral">Filtrer</button>
                <a class="bo-btn bo-btn-light" href="<?php echo e(marketplace_url('index.php?page=admin-commande')); ?>">Réinitialiser</a>
            </div>
        </form>

        <?php if ($commandes === []): ?>
            <div class="empty">
                <p class="empty-title">Aucune commande</p>
                <p>Aucune commande ne correspond à ce filtre.</p>
            </div>
        <?php else: ?>
            <div class="bo-table-wrap">
                <table class="bo-table">
                    <caption class="sr-only">Toutes les commandes</caption>
                    <thead>
                        <tr>
                            <th scope="col">N°</th>
                            <th scope="col">Date</th>
                            <th scope="col">Client</th>
                            <th scope="col">Total TTC</th>
                            <th scope="col">Statut</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commandes as $commande): ?>
                            <?php $idCommande = (int) $commande['id_cmd']; ?>
                            <tr>
                                <td><strong><?php echo e($commande['numero'] ?? '—'); ?></strong></td>
                                <td><?php echo e(date_fr($commande['date_cmd'] ?? null)); ?></td>
                                <td><?php echo e($nomClient($commande)); ?></td>
                                <td><?php echo e(formatPrix($commande['montant_totale'] ?? 0)); ?></td>
                                <td>
                                    <span class="<?php echo $statutBadge((string) ($commande['status'] ?? '')); ?>">
                                        <?php echo e($commande['status'] ?? ''); ?>
                                    </span>
                                </td>
                                <td>
                                    <a class="bo-btn bo-btn-sm"
                                       href="<?php echo e(marketplace_url('index.php?page=admin-commande&action=show&id=' . $idCommande)); ?>">
                                        Ouvrir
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
