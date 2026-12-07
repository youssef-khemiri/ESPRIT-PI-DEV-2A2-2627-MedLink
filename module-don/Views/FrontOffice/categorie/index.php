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
</div>

<?php if (!$categories): ?>
    <div class="empty-state">
        <i class="fas fa-tags"></i>
        <?= e(t('cat_empty')) ?>
    </div>
<?php else: ?>
<div class="grid-3">
    <?php foreach ($categories as $c): ?>
    <article class="med-card">
        <div class="med-card-body">
            <span class="med-card-meta"><i class="fas fa-tag"></i> <?= (int)$c['nb_dons'] ?> <?= e((int)$c['nb_dons'] > 1 ? t('don_plural') : t('don_singular')) ?></span>
            <h3><a href="<?= e(url('front', 'categorie', 'show', ['id' => $c['id_cat']])) ?>"><?= e($c['nom_cat']) ?></a></h3>
            <p><?= e($c['description']) ?></p>
            <div class="card-actions">
                <a class="btn btn-teal btn-sm" href="<?= e(url('front', 'categorie', 'show', ['id' => $c['id_cat']])) ?>"><?= e(t('cat_see_dons')) ?> <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
