<?php /* En-tête commun MEDLINK et sous-navigation du module ($sbSub vient de header.php). */ ?>
<?php
require_once dirname(__DIR__, 3) . '/views/shared/chrome.php';
mlc_header();
mlc_subnav(array_map(function ($it) {
    return ['label' => $it['label'], 'icon' => 'fas ' . $it['icon'], 'url' => $it['url'], 'active' => !empty($it['active']),
        'badge' => $it['count'] ?? 0, 'attrs' => !empty($it['spy']) ? ['data-spy' => $it['spy']] : []];
}, $sbSub), 'Pages du module Nutrition', 'fo-nav');
?>
