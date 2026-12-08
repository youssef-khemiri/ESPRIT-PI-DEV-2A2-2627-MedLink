<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office order detail.
 *
 * Expected from the controller: $commande, $lignes, $facture, $statuts.
 */

$commande = isset($commande) && is_array($commande) ? $commande : [];
$lignes = isset($lignes) && is_array($lignes) ? $lignes : [];
$facture = $facture ?? null;
$statuts = isset($statuts) && is_array($statuts) ? $statuts : [];
$flash = $flash ?? null;

$idCommande = (int) ($commande['id_cmd'] ?? 0);
$nomClient = trim((string) ($commande['client_nom'] ?? ''));
if ($nomClient === '') {
    $nomClient = 'Client #' . (int) ($commande['id_user'] ?? 0);
}
?>
<section class="admin-page order-detail" aria-labelledby="titre-commande">
    <div class="container">
        <a class="back-link" href="index.php?page=admin-commande">← Retour aux commandes</a>

        <div class="order-head">
            <div>
                <p class="module-eyebrow">Back Office · Commande</p>
                <h1 class="page-title module-title" id="titre-commande">Commande <?php echo e($commande['numero'] ?? ''); ?></h1>
                <p class="muted">
                    <?php echo e(date_fr($commande['date_cmd'] ?? null)); ?>
                    · <span class="<?php echo badge_statut((string) ($commande['status'] ?? '')); ?>"><?php echo e($commande['status'] ?? ''); ?></span>
                </p>
            </div>
            <div class="order-head-actions">
                <?php if ($facture !== null): ?>
                    <a class="btn btn-primary"
                       href="index.php?page=admin-facture&amp;action=show&amp;id=<?php echo (int) $facture['id_facture']; ?>">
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

        <div class="order-layout">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title">Client</h2>
                    <p><strong><?php echo e($nomClient); ?></strong></p>
                    <p class="muted"><?php echo e(($commande['client_email'] ?? '') !== '' ? $commande['client_email'] : '—'); ?></p>
                    <p class="muted small">Identifiant : <?php echo (int) ($commande['id_user'] ?? 0); ?></p>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h2 class="card-title">Statut de la commande</h2>
                    <form action="index.php?page=admin-commande&amp;action=update&amp;id=<?php echo $idCommande; ?>" method="post">
                        <div class="form-group">
                            <label class="sr-only" for="status">Nouveau statut</label>
                            <select class="input" id="status" name="status">
                                <?php foreach ($statuts as $statut): ?>
                                    <option value="<?php echo e($statut); ?>"<?php echo ($commande['status'] ?? '') === $statut ? ' selected' : ''; ?>>
                                        <?php echo e($statut); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary"<?php echo count($statuts) <= 1 ? ' disabled' : ''; ?>>Mettre à jour</button>
                    </form>

                    <form action="index.php?page=admin-commande&amp;action=delete&amp;id=<?php echo $idCommande; ?>"
                          method="post"
                          data-confirm="Supprimer définitivement cette commande et sa facture ?">
                        <button type="submit" class="btn btn-small btn-danger">Supprimer la commande</button>
                    </form>
                </div>
            </div>
        </div>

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
                                <?php echo e($ligne['nom_produit'] ?? 'Produit'); ?>
                                <?php if (empty($ligne['id_produit'])): ?>
                                    <span class="muted small">(produit supprimé)</span>
                                <?php endif; ?>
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
            <dl class="totals">
                <?php if ((float) ($commande['remise'] ?? 0) > 0): ?>
                    <div class="is-discount">
                        <dt>Remise<?php echo !empty($commande['code_promo']) ? ' (' . e($commande['code_promo']) . ')' : ''; ?></dt>
                        <dd>-<?php echo e(formatPrix($commande['remise'])); ?></dd>
                    </div>
                <?php endif; ?>
                <div>
                    <dt>Total HT</dt>
                    <dd><?php echo e(formatPrix($commande['total_ht'] ?? 0)); ?></dd>
                </div>
                <div>
                    <dt>TVA</dt>
                    <dd><?php echo e(formatPrix($commande['tva'] ?? 0)); ?></dd>
                </div>
                <div>
                    <dt>Livraison</dt>
                    <dd><?php echo (float) ($commande['frais_livraison'] ?? 0) > 0 ? e(formatPrix($commande['frais_livraison'])) : 'Offerte'; ?></dd>
                </div>
                <div class="is-total">
                    <dt>Total TTC</dt>
                    <dd><?php echo e(formatPrix($commande['montant_totale'] ?? 0)); ?></dd>
                </div>
            </dl>
        </div>
    </div>
</section>
