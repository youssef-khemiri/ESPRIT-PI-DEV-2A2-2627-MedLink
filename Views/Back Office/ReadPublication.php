<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/** Attendu du contrôleur : $annonces, $flash. */
$enAttente = count(array_filter($annonces, static fn (array $a): bool => $a['statut'] === 'en_attente'));
$bouton = static function (string $action, int $id, string $label, string $class, string $confirm = ''): string {
    return '<form method="post" action="' . e(marketplace_url('index.php?page=admin-publication&action=' . $action . '&id=' . $id)) . '"'
        . ($confirm !== '' ? ' onsubmit="return confirm(\'' . e($confirm) . '\')"' : '') . ' style="display:inline;">'
        . '<input type="hidden" name="csrf_token" value="' . e(marketplace_csrf_token()) . '">'
        . '<button type="submit" class="bo-btn bo-btn-sm ' . $class . '">' . e($label) . '</button></form> ';
};
?>
<section class="admin-page" aria-labelledby="titre-publications">
    <div class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Back Office · Modération</span>
                <h1 class="bo-title" id="titre-publications">Publications à vendre</h1>
                <p class="muted"><?php echo count($annonces); ?> publication(s) · <?php echo $enAttente; ?> en attente</p>
            </div>
            <a class="bo-btn bo-btn-primary" href="<?php echo e(marketplace_url('index.php?page=admin-produit&action=create')); ?>">+ Ajouter une publication</a>
        </div>

        <?php if ($flash !== ''): ?>
            <p role="status" style="padding:12px 16px;border-radius:10px;background:#ebf1ec;color:#3e5844;"><?php echo e($flash); ?></p>
        <?php endif; ?>

        <?php if ($annonces === []): ?>
            <div class="empty">
                <p class="empty-title">Aucune publication</p>
                <p>Les produits proposés par les utilisateurs apparaîtront ici.</p>
            </div>
        <?php else: ?>
            <div class="bo-table-wrap">
                <table class="bo-table">
                    <thead>
                        <tr><th>Photo</th><th>Produit</th><th>Vendeur</th><th>Prix</th><th>État</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($annonces as $a): $id = (int) $a['id_annonce']; [$etat, $couleur] = Annonce::etat($a); ?>
                            <tr>
                                <td><img src="<?php echo e(media_url($a['image'])); ?>" alt="" width="88" height="66" style="object-fit:cover;border-radius:8px;"></td>
                                <td><strong><?php echo e($a['nom']); ?></strong><br><?php echo e($a['categorie']); ?> · quantité <?php echo (int) $a['stock']; ?><br><span class="muted"><?php echo nl2br(e($a['description'])); ?></span></td>
                                <td><?php echo e(trim((string) $a['vendeur']) ?: 'Utilisateur #' . (int) $a['user_id']); ?><br><?php echo e($a['telephone']); ?></td>
                                <td><?php echo e(formatPrix((float) $a['prix'])); ?></td>
                                <td><strong style="color:<?php echo $couleur; ?>;"><?php echo e($etat); ?></strong></td>
                                <td>
                                    <?php if ($a['statut'] === 'en_attente'): ?>
                                        <?php echo $bouton('publish', $id, 'Confirmer', 'bo-btn-primary'); ?>
                                        <?php echo $bouton('refuse', $id, 'Refuser', 'bo-btn-light'); ?>
                                    <?php endif; ?>
                                    <?php echo $bouton('delete', $id, 'Supprimer', 'bo-btn-light', 'Supprimer définitivement cette publication ?'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
