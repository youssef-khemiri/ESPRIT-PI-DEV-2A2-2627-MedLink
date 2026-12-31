<?php
/**
 * Navigation du Back Office Nutrition. Tableau $bo : active ('n-dashboard' | 'n-advice' | 'n-health' | 'n-recipes' | 'n-bilans'),
 * home (URL du logo), assets (dossier du logo), nutrition (URL du module), counts, tools (callable facultatif).
 */
// Variables locales : le gabarit ne doit pas écraser celles de la page qui l'inclut.
(static function (array $bo) {
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$act = (string) ($bo['active'] ?? '');
$nut = rtrim((string) ($bo['nutrition'] ?? ''), '/');
$cnt = $bo['counts'] ?? [];
$page = function (string $key, ?string $url, string $icon, string $label, ?int $count = null, int $badge = 0) use ($e, $act) {
    if (!$url) return;
    $on = $act === $key;
    echo '<a class="bo-nav-page' . ($on ? ' is-active' : '') . '" href="' . $e($url) . '"' . ($on ? ' aria-current="page"' : '') . '>'
        . '<i class="fas ' . $icon . '" aria-hidden="true"></i><span>' . $e($label) . '</span>'
        . ($count !== null ? '<em>' . $count . '</em>' : '')
        . ($badge > 0 ? '<b class="bo-nav-new" title="Nouveaux">' . $badge . '</b>' : '')
        . "</a>\n";
};
?>
<header class="bo-nav">
  <div class="bo-nav-bar">
    <div class="bo-nav-inner">
      <a class="bo-nav-brand" href="<?= $e($bo['home'] ?? '#') ?>" aria-label="MEDLINK — Back Office">
        <span class="bo-nav-logo"><img src="<?= $e(rtrim((string) ($bo['assets'] ?? ''), '/')) ?>/medlink-mark.png" alt="MEDLINK"></span>
        <span class="bo-nav-word">MED<b>LINK</b></span>
        <span class="bo-nav-brand-txt">Back Office</span>
      </a>

    </div>
  </div>

  <div class="bo-nav-sub">
    <div class="bo-nav-inner">
      <nav class="bo-nav-pages" aria-label="Pages — Nutrition">
          <?php $page('n-dashboard', $nut . '/admin', 'fa-chart-pie', 'Tableau de bord'); ?>
          <?php $page('n-advice', $nut . '/admin/advice', 'fa-lightbulb', 'Conseils', isset($cnt['advice']) ? (int) $cnt['advice'] : null); ?>
          <?php $page('n-health', $nut . '/admin/health', 'fa-heart-pulse', 'États de santé', isset($cnt['health']) ? (int) $cnt['health'] : null); ?>
          <?php $page('n-recipes', $nut . '/admin/recipes', 'fa-utensils', 'Recettes', isset($cnt['recipes']) ? (int) $cnt['recipes'] : null); ?>
          <?php $page('n-bilans', $nut . '/admin/bilans', 'fa-bullseye', 'Bilans', isset($cnt['bilans']) ? (int) $cnt['bilans'] : null, (int) ($cnt['new'] ?? 0)); ?>
          <a class="bo-nav-page bo-nav-ext" href="<?= $e($nut) ?>/" target="_blank" rel="noopener"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i><span>Espace visiteur</span></a>
          <?php if (USERS_APP_URL !== null): ?>
          <a class="bo-nav-page bo-nav-ext" href="<?= $e(USERS_APP_URL) ?>/views/BackOffice/index.php"><i class="fas fa-users" aria-hidden="true"></i><span>Utilisateurs</span></a>
          <?php endif; ?>
      </nav>
      <?php if (isset($bo['tools']) && is_callable($bo['tools'])): ?>
      <div class="bo-nav-tools"><?php ($bo['tools'])(); ?></div>
      <?php endif; ?>
    </div>
  </div>
</header>
<?php })($bo); ?>
