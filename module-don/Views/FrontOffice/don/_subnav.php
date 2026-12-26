<?php
$activeTab = $activeTab ?? 'all';
?>
<div class="don-subnav" role="navigation" aria-label="Navigation Dons">
    <a href="<?= e(url('front', 'don')) ?>" class="don-subnav-tab <?= $activeTab === 'all' ? 'is-active' : '' ?>">
        <i class="fas fa-boxes-stacked" aria-hidden="true"></i>
        <span><?= e(t('tab_all_dons')) ?></span>
    </a>
    <a href="<?= e(url('front', 'don', 'create')) ?>" class="don-subnav-tab <?= $activeTab === 'add' ? 'is-active' : '' ?>">
        <i class="fas fa-circle-plus" aria-hidden="true"></i>
        <span><?= e(t('tab_add_don')) ?></span>
    </a>
    <a href="<?= e(url('front', 'don', 'mesDons')) ?>" class="don-subnav-tab <?= $activeTab === 'mine' ? 'is-active' : '' ?>">
        <i class="fas fa-user-check" aria-hidden="true"></i>
        <span><?= e(t('tab_my_dons')) ?></span>
    </a>
</div>
