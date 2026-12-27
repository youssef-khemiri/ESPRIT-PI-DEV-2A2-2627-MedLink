<?php
$hero = [
    'sub'   => t('kicker_solidarity'),
    'title' => $cat['nom_cat'],
    'desc'  => $cat['description'],
    'crumb' => $cat['nom_cat'],
];
?>
<div class="list-head">
    <div>
        <h2><?= e(t('list_don_heading')) ?></h2>
        <div class="coral-line"></div>
    </div>
    <div class="card-actions">
        <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'categorie')) ?>"><i class="fas fa-arrow-left"></i> <?= e(t('cat_all')) ?></a>
        <a class="btn btn-teal btn-sm" href="<?= e(url('front', 'don', 'create')) ?>"><i class="fas fa-plus"></i> <?= e(t('btn_add_don')) ?></a>
    </div>
</div>

<?php if (!$dons): ?>
    <div class="empty-state">
        <i class="fas fa-box-open"></i>
        <?= e(t('cat_empty_dons', ['cat' => $cat['nom_cat']])) ?>
    </div>
<?php else: ?>
<div class="grid-3">
    <?php foreach ($dons as $d): ?>
        <?php include __DIR__ . '/../don/_card.php'; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>
