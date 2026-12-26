<?php
$hero = [
    'sub'   => t('kicker_solidarity'),
    'title' => t('cat_title'),
    'desc'  => t('cat_desc'),
    'crumb' => t('cat_title'),
];
?>
<div class="list-head">
    <div>
        <h2><?= e(t('cat_title')) ?></h2>
        <div class="coral-line"></div>
    </div>
    <div class="card-actions">
        <a class="btn btn-teal btn-sm" href="<?= e(url('front', 'don', 'create')) ?>"><i class="fas fa-plus"></i> <?= e(t('btn_add_don')) ?></a>
    </div>
</div>

<?php if (!$categories): ?>
    <div class="empty-state">
        <i class="fas fa-tags"></i>
        <?= e(t('cat_empty')) ?>
    </div>
<?php else: ?>
<div class="grid-3">
    <?php foreach ($categories as $c):
        $isAutre = Categorie::isAutre($c);
    ?>
    <article class="med-card <?= $isAutre ? 'is-autre-cat' : '' ?>">
        <div class="med-card-body">
            <div class="card-sub-row">
                <span class="med-card-meta">
                    <i class="fas <?= $isAutre ? 'fa-ellipsis' : 'fa-tag' ?>"></i>
                    <?= (int)$c['nb_dons'] ?> <?= e((int)$c['nb_dons'] > 1 ? t('don_plural') : t('don_singular')) ?>
                </span>
                <?php if ($isAutre): ?>
                    <span class="etat-pill etat-bon_etat">Personnalisable</span>
                <?php endif; ?>
            </div>
            <h3><a href="<?= e(url('front', 'categorie', 'show', ['id' => $c['id_cat']])) ?>"><?= e($c['nom_cat']) ?></a></h3>
            <p><?= e($c['description'] ?: ($isAutre ? 'Précisez librement le nom de votre catégorie lors de la publication d\'un don ou d\'une demande.' : '')) ?></p>
            <div class="card-actions">
                <a class="btn btn-teal btn-sm" href="<?= e(url('front', 'categorie', 'show', ['id' => $c['id_cat']])) ?>"><?= e(t('cat_see_dons')) ?> <i class="fas fa-arrow-right"></i></a>
                <?php if ($isAutre): ?>
                    <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'don', 'create')) ?>"><i class="fas fa-plus"></i> Publier</a>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
