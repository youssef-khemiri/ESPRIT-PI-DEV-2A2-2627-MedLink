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

<?php include __DIR__ . '/_grid.php'; ?>
