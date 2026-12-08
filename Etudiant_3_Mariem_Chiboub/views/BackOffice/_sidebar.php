<?php
/**
 * Barre latérale du Back Office — UNE seule version, incluse par le Back Office utilisateurs et par celui du module Nutrition.
 * Tableau $bo : active ('dashboard' | 'user-form' | 'n-dashboard' | 'n-advice' | 'n-health' | 'n-bilans'),
 * dashboard, form, profile, site (URL, ou null pour masquer le lien), nutrition (URL du module).
 */
// Variables locales : le gabarit ne doit pas écraser celles de la page qui l'inclut.
(static function (array $bo) {
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$act = $bo['active'] ?? '';
$item = function (string $key, ?string $url, string $icon, string $label) use ($e, $act) {
    if (!$url) return;
    echo '<a class="bo-nav-link ' . ($act === $key ? 'active' : '') . '" href="' . $e($url) . '"' . ($act === $key ? ' aria-current="page"' : '') . '>'
        . '<span class="bo-nav-link-main"><i class="fas ' . $icon . ' nav-ico"></i><span>' . $e($label) . '</span></span>'
        . '<i class="fas fa-chevron-right" style="font-size:10px;"></i></a>' . "
";
};
$nut = rtrim((string) ($bo['nutrition'] ?? ''), '/');
?>
  <aside class="bo-sidebar" aria-label="Menu du Back Office">
    <?php $item('dashboard', $bo['dashboard'] ?? null, 'fa-tachometer-alt', 'Dashboard'); ?>
    <?php $item('user-form', $bo['form'] ?? null, 'fa-user-plus', 'Ajouter un compte'); ?>
    <?php if ($nut !== ''): $nOpen = str_starts_with($act, 'n-'); ?>
    <div class="bo-nav-group <?= $nOpen ? 'is-open' : '' ?>" data-bo-group>
      <a class="bo-nav-link <?= $nOpen ? 'active' : '' ?>" href="<?= $e($nut) ?>/admin" data-bo-toggle aria-expanded="<?= $nOpen ? 'true' : 'false' ?>" aria-controls="boNutrition">
        <span class="bo-nav-link-main"><i class="fas fa-apple-alt nav-ico"></i><span>Nutrition</span></span>
        <i class="fas fa-chevron-down bo-nav-chev" style="font-size:10px;"></i>
      </a>
      <div class="bo-nav-sub" id="boNutrition"<?= $nOpen ? '' : ' hidden' ?>>
        <?php $item('n-dashboard', $nut . '/admin', 'fa-chart-pie', 'Tableau de bord'); ?>
        <?php $item('n-advice', $nut . '/admin/advice', 'fa-lightbulb', 'Conseils'); ?>
        <?php $item('n-health', $nut . '/admin/health', 'fa-heart-pulse', 'États de santé'); ?>
        <?php $item('n-bilans', $nut . '/admin/bilans', 'fa-bullseye', 'Bilans'); ?>
      </div>
    </div>
    <?php endif; ?>
    <?php $item('profile', $bo['profile'] ?? null, 'fa-id-badge', 'Mon profil'); ?>
    <?php $item('site', $bo['site'] ?? null, 'fa-globe', 'Voir le site'); ?>
  </aside>
<script>
document.addEventListener('click', function (e) {
  var t = e.target.closest && e.target.closest('[data-bo-toggle]');
  if (!t) return;
  var g = t.closest('[data-bo-group]'), panel = g && g.querySelector('.bo-nav-sub');
  if (!panel) return;
  e.preventDefault();
  var open = panel.hasAttribute('hidden');
  if (open) panel.removeAttribute('hidden'); else panel.setAttribute('hidden', '');
  t.setAttribute('aria-expanded', open ? 'true' : 'false');
  g.classList.toggle('is-open', open);
});
</script>
<?php })($bo); ?>
