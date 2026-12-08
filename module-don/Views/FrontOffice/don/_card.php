<?php
$photos = $d['photos'] ?? [];
if (!$photos && !empty($d['photo'])) {
    $photos = [['id_photo' => 0, 'fichier' => $d['photo']]];
}
$photoUrls = array_map(fn($p) => UPLOAD_URL . $p['fichier'], $photos);
$galleryJson = json_encode($photoUrls, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$etatKey   = $d['etat_produit'] ?? 'bon_etat';
$etatLabel = tEtat($etatKey);
$isUrgent  = !empty($d['urgent']);
?>
<article class="med-card <?= $isUrgent ? 'is-urgent' : '' ?>"
         data-don-id="<?= (int)$d['id_dons'] ?>"
         data-localisation="<?= e($d['localisation']) ?>">
    <div class="med-card-img">
        <?php if ($photoUrls): ?>
            <img src="<?= e($photoUrls[0]) ?>"
                 alt="<?= e($d['titre']) ?>"
                 class="card-gallery-trigger"
                 data-gallery="<?= e($galleryJson) ?>"
                 data-gallery-title="<?= e($d['titre']) ?>"
                 data-gallery-index="0">
            <?php if (count($photoUrls) > 1): ?>
                <button type="button"
                        class="card-photo-count"
                        data-gallery="<?= e($galleryJson) ?>"
                        data-gallery-title="<?= e($d['titre']) ?>"
                        data-gallery-index="0">
                    <i class="fas fa-images"></i> <?= e(t('photos_count', ['n' => count($photoUrls)])) ?>
                </button>
            <?php endif; ?>
        <?php else: ?>
            <div class="card-noimg"><i class="fas fa-box-open"></i><?= e(t('no_photo')) ?></div>
        <?php endif; ?>

        <span class="card-badge-top card-badge-teal"><?= e($d['nom_cat']) ?></span>
        <span class="card-badge-top card-badge-right st-<?= e($d['statut']) ?>"><?= e(tStatut($d['statut'])) ?></span>

        <?php if ($isUrgent): ?>
            <span class="card-badge-urgent"><i class="fas fa-bolt"></i> <?= e(t('urgent_badge')) ?></span>
        <?php endif; ?>
    </div>

    <?php if (count($photoUrls) > 1): ?>
    <div class="card-thumbs">
        <?php foreach (array_slice($photoUrls, 0, 4) as $idx => $pUrl): ?>
            <button type="button"
                    class="card-thumb-btn"
                    data-gallery="<?= e($galleryJson) ?>"
                    data-gallery-title="<?= e($d['titre']) ?>"
                    data-gallery-index="<?= (int)$idx ?>"
                    aria-label="Photo <?= (int)$idx + 1 ?>">
                <img src="<?= e($pUrl) ?>" alt="">
                <?php if ($idx === 3 && count($photoUrls) > 4): ?>
                    <span class="card-thumb-more">+<?= count($photoUrls) - 4 ?></span>
                <?php endif; ?>
            </button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="med-card-body">
        <div class="card-sub-row">
            <span class="med-card-meta"><i class="far fa-calendar-alt"></i> <?= e(t('published_on')) ?> <?= e(date('d/m/Y', strtotime($d['date_publication']))) ?></span>
            <span class="etat-pill etat-<?= e($etatKey) ?>"><?= e($etatLabel) ?></span>
        </div>
        <h3><?= e($d['titre']) ?></h3>
        <?php $donorName = trim(($d['donateur_prenom'] ?? '') . ' ' . ($d['donateur_nom'] ?? '')); ?>
        <p class="don-owner"><i class="fas fa-user"></i><?= e($donorName !== '' ? t('donor_by', ['name' => $donorName]) : t('donor_unknown')) ?></p>
        <p><?= e(mb_strimwidth($d['description'], 0, 140, '…')) ?></p>
        <ul class="don-meta">
            <li><i class="fas fa-cubes"></i> <?= e(t('quantity')) ?> <strong><?= (int)$d['quantite'] ?></strong></li>
            <li>
                <i class="fas fa-map-marker-alt"></i> <?= e($d['localisation']) ?>
                <span class="dist-pill" hidden></span>
            </li>
        </ul>
        <?php if (can_manage_don($d)): /* boutons visibles uniquement pour le donateur ou un administrateur */ ?>
        <div class="card-actions">
            <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'don', 'update', ['id' => $d['id_dons']])) ?>"><i class="fas fa-pen"></i> <?= e(t('btn_edit')) ?></a>
            <form class="inline-form" method="post" action="<?= e(url('front', 'don', 'delete', ['id' => $d['id_dons']])) ?>"
                  onsubmit="return confirm(<?= e(json_encode(t('confirm_delete'), JSON_UNESCAPED_UNICODE)) ?>);">
                <?= csrf_field() ?>
                <input type="hidden" name="id_dons" value="<?= (int)$d['id_dons'] ?>">
                <button class="btn btn-outline-coral btn-sm" type="submit"><i class="fas fa-trash"></i> <?= e(t('btn_delete')) ?></button>
            </form>
        </div>
        <?php endif; ?>

    </div>
</article>
