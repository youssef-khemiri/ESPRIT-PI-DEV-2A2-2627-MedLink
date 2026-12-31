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

$statutBadge = static function (string $statut): string {
    return match ($statut) {
        'Confirmée', 'Livrée' => 'bo-status ok',
        'Annulée' => 'bo-status error',
        default => 'bo-status pending',
    };
};
?>
<section class="admin-page order-detail" aria-labelledby="titre-commande">
    <div class="container">
        <a class="bo-btn bo-btn-light bo-btn-sm" href="<?php echo e(marketplace_url('index.php?page=admin-commande')); ?>">← Retour aux commandes</a>

        <div class="order-head">
            <div>
                <span class="eyebrow">Back Office · Commande</span>
                <h1 class="bo-title" id="titre-commande">Commande <?php echo e($commande['numero'] ?? ''); ?></h1>
                <p class="muted">
                    <?php echo e(date_fr($commande['date_cmd'] ?? null)); ?>
                    · <span class="<?php echo $statutBadge((string) ($commande['status'] ?? '')); ?>"><?php echo e($commande['status'] ?? ''); ?></span>
                </p>
            </div>
            <div class="order-head-actions">
                <?php if ($facture !== null): ?>
                    <a class="bo-btn bo-btn-coral"
                       href="<?php echo e(marketplace_url('index.php?page=admin-facture&action=show&id=' . (int) $facture['id_facture'])); ?>">
                        Télécharger la facture
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($flash !== null): ?>
            <div class="bo-notice <?php echo ($flash['type'] ?? '') === 'success' ? 'bo-notice--success' : 'bo-notice--error'; ?>" role="status">
                <?php echo e($flash['message'] ?? ''); ?>
            </div>
        <?php endif; ?>

        <div class="order-layout">
            <div class="bo-panel">
                <div class="card-body">
                    <h2 class="card-title">Client</h2>
                    <p><strong><?php echo e($nomClient); ?></strong></p>
                    <p class="muted"><?php echo e(($commande['client_email'] ?? '') !== '' ? $commande['client_email'] : '—'); ?></p>
                    <p class="muted small">Identifiant : <?php echo (int) ($commande['id_user'] ?? 0); ?></p>
                </div>
            </div>

            <div class="bo-panel">
                <div class="card-body">
                    <h2 class="card-title">Statut de la commande</h2>
                    <form class="bo-form" action="<?php echo e(marketplace_url('index.php?page=admin-commande&action=update&id=' . $idCommande)); ?>" method="post">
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
                        <button type="submit" class="bo-btn bo-btn-coral"<?php echo count($statuts) <= 1 ? ' disabled' : ''; ?>>Mettre à jour</button>
                    </form>

                    <form class="bo-form" action="<?php echo e(marketplace_url('index.php?page=admin-commande&action=delete&id=' . $idCommande)); ?>"
                          method="post"
                          data-confirm="Supprimer définitivement cette commande et sa facture ?">
                        <button type="submit" class="bo-btn bo-btn-danger bo-btn-sm">Supprimer la commande</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="bo-table-wrap">
            <table class="bo-table">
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
            <?php require_once __DIR__ . '/../../Models/Paiement.php'; $infos = Paiement::resume($commande); ?>
            <?php if ($infos !== []): ?>
                <h3 style="margin:16px 0 6px;">Livraison et paiement</h3>
                <?php foreach ($infos as $libelle => $valeur): ?>
                    <p style="margin:2px 0;"><strong><?php echo e($libelle); ?> :</strong> <?php echo e($valeur); ?></p>
                <?php endforeach; ?>
            <?php endif; ?>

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
                    <dd><?php echo (float) ($commande['frais_livraison'] ?? 0) > 0 ? e(formatPrix($commande['frais_livraison'])) : (($commande['mode_livraison'] ?? '') === 'retrait' ? 'Retrait sur place' : 'Offerte'); ?></dd>
                </div>
                <div class="is-total">
                    <dt>Total TTC</dt>
                    <dd><?php echo e(formatPrix($commande['montant_totale'] ?? 0)); ?></dd>
                </div>
            </dl>
        </div>
    </div>
</section>
