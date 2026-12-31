<?php
$photos = $d['photos'] ?? [];
if (!$photos && !empty($d['photo'])) {
    $photos = [['id_photo' => 0, 'fichier' => $d['photo']]];
}
$photoUrls   = array_map(fn($p) => UPLOAD_URL . $p['fichier'], $photos);
$galleryJson = json_encode($photoUrls, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$etatKey     = $d['etat_produit'] ?? 'bon_etat';
$etatLabel   = tEtat($etatKey);
$isUrgent    = !empty($d['urgent']);
$catLabel    = $d['nom_cat_affiche'] ?? $d['nom_cat'];
$qInit       = (int)($d['quantite_initiale'] ?? $d['quantite'] ?? 1);
$qRes        = (int)($d['quantite_reservee'] ?? 0);
$qDist       = (int)($d['quantite_distribuee'] ?? 0);
$qDisp       = (int)($d['quantite_disponible'] ?? max(0, $qInit - $qRes - $qDist));
$canReserve  = $qDisp > 0 && in_array($d['statut'], ['accepte', 'partiellement_distribue', 'reserve'], true);
$isOwner     = AuthContext::owns(
    isset($d['id_user']) && $d['id_user'] !== null ? (int)$d['id_user'] : null,
    $d['owner_token'] ?? null
);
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

        <span class="card-badge-top card-badge-teal"><?= e($catLabel) ?></span>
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
            <span class="med-card-meta"><i class="far fa-calendar-alt"></i> <?= e(date('d/m/Y', strtotime($d['date_publication']))) ?></span>
            <span class="etat-pill etat-<?= e($etatKey) ?>"><?= e($etatLabel) ?></span>
        </div>

        <h3><a href="<?= e(url('front', 'don', 'show', ['id' => $d['id_dons']])) ?>"><?= e($d['titre']) ?></a></h3>
        <p><?= e(mb_strimwidth($d['description'], 0, 130, '…')) ?></p>

        <div class="qty-mini-bar" aria-label="Quantités">
            <span><strong><?= $qDisp ?></strong>/<?= $qInit ?> <?= e(t('qty_available')) ?></span>
            <?php if ($qRes > 0): ?><span class="qty-tag-res"><?= $qRes ?> <?= e(t('qty_reserved')) ?></span><?php endif; ?>
            <?php if ($qDist > 0): ?><span class="qty-tag-dist"><?= $qDist ?> <?= e(t('qty_distributed')) ?></span><?php endif; ?>
        </div>

        <ul class="don-meta">
            <li>
                <i class="fas fa-map-marker-alt"></i> <?= e($d['ville'] ?: $d['localisation']) ?>
                <span class="dist-pill" hidden></span>
            </li>
            <?php if (($d['risk_level'] ?? 'faible') === 'moyen'): ?>
                <li class="risk-hint"><i class="fas fa-circle-info"></i> Vérification complémentaire</li>
            <?php endif; ?>
        </ul>

        <div class="card-actions">
            <a class="btn btn-teal btn-sm" href="<?= e(url('front', 'don', 'show', ['id' => $d['id_dons']])) ?>">
                <i class="fas <?= $canReserve ? 'fa-bookmark' : 'fa-eye' ?>"></i>
                <?= e($canReserve ? t('btn_reserve') : t('btn_details')) ?>
            </a>

            <?php $partageDon = $d; include __DIR__ . '/_partage.php'; ?>

            <?php if ($isOwner): ?>
                <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'don', 'update', ['id' => $d['id_dons']])) ?>">
                    <i class="fas fa-pen"></i> <?= e(t('btn_edit')) ?>
                </a>
                <?php if ($qRes === 0 && $qDist === 0): ?>
                <form class="inline-form" method="post" action="<?= e(url('front', 'don', 'delete', ['id' => $d['id_dons']])) ?>"
                      onsubmit="return confirm('<?= e(t('confirm_delete')) ?>');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_dons" value="<?= (int)$d['id_dons'] ?>">
                    <button class="btn btn-outline-coral btn-sm" type="submit"><i class="fas fa-trash"></i></button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</article>
