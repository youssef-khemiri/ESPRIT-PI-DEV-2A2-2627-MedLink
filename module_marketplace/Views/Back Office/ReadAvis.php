<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office review moderation.
 *
 * Expected from the controller: $avis, $noteMoyenne.
 */

$avis = isset($avis) && is_array($avis) ? $avis : [];
$noteMoyenne = isset($noteMoyenne) ? (float) $noteMoyenne : 0.0;

$nomAuteur = static function (array $avis): string {
    $nom = trim((string) ($avis['auteur_nom'] ?? ''));

    return $nom !== '' ? $nom : 'Client #' . (int) ($avis['id_user'] ?? 0);
};
?>
<section class="admin-page" aria-labelledby="titre-avis">
    <div class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Back Office · Modération</span>
                <h1 class="bo-title" id="titre-avis">Modération des avis</h1>
                <p class="muted">
                    <?php echo count($avis); ?> avis · moyenne
                    <span class="stars" aria-hidden="true"><?php echo etoiles($noteMoyenne); ?></span>
                    <?php echo e(number_format($noteMoyenne, 1, ',', ' ')); ?>/5
                </p>
            </div>
        </div>

        <?php if ($avis === []): ?>
            <div class="empty">
                <p class="empty-title">Aucun avis</p>
                <p>Les avis publiés par les clients apparaîtront ici.</p>
            </div>
        <?php else: ?>
            <div class="bo-table-wrap">
                <table class="bo-table">
                    <caption class="sr-only">Avis publiés</caption>
                    <thead>
                        <tr>
                            <th scope="col">Produit</th>
                            <th scope="col">Auteur</th>
                            <th scope="col">Note</th>
                            <th scope="col">Commentaire</th>
                            <th scope="col">Date</th>
                            <th scope="col"><span class="sr-only">Action</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($avis as $item): ?>
                            <?php $idAvis = (int) $item['id_avis']; ?>
                            <tr>
                                <td>
                                    <?php echo e($item['nom_prod'] ?? 'Produit'); ?>
                                </td>
                                <td><?php echo e($nomAuteur($item)); ?></td>
                                <td>
                                    <span class="stars" aria-label="Note <?php echo (int) $item['note']; ?> sur 5">
                                        <span aria-hidden="true"><?php echo etoiles((float) $item['note']); ?></span>
                                    </span>
                                </td>
                                <td class="cell-comment"><?php echo e($item['commentaire'] ?? ''); ?></td>
                                <td><?php echo e(date_fr($item['date_creation'] ?? null)); ?></td>
                                <td>
                                    <form class="bo-form" action="<?php echo e(marketplace_url('index.php?page=admin-avis&action=delete&id=' . $idAvis)); ?>"
                                          method="post"
                                          data-confirm="Supprimer cet avis ?">
                                        <button type="submit" class="bo-btn bo-btn-danger bo-btn-sm">Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
