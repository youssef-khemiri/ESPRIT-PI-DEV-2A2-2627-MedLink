<?php
require_once __DIR__ . '/../../controllers/UserController.php';

$controller = new UserController();
$admin = $controller->requireAdmin();
$users = $controller->getAllUsers();
$flash = $controller->pullFlash();
$csrf  = $controller->csrfToken();

$totalUsers  = count($users);
$adminCount  = count(array_filter($users, fn($u) => ($u['type'] ?? '') === 'admin'));
$normalCount = $totalUsers - $adminCount;
$currentYm   = date('Y-m');
$monthCount  = count(array_filter($users, fn($u) => strpos((string) ($u['created_at'] ?? ''), $currentYm) === 0));

// Données pour les graphiques (Inscriptions par mois & Tranches d'âge)
$monthsMap = [];
$ageBuckets = ['< 25 ans' => 0, '25 - 40 ans' => 0, '41 - 60 ans' => 0, '60+ ans' => 0];
foreach ($users as $u) {
    $ym = substr((string) ($u['created_at'] ?? ''), 0, 7);
    if ($ym !== '') {
        $monthsMap[$ym] = ($monthsMap[$ym] ?? 0) + 1;
    }
    $age = (int) ($u['age'] ?? 0);
    if ($age < 25) $ageBuckets['< 25 ans']++;
    elseif ($age <= 40) $ageBuckets['25 - 40 ans']++;
    elseif ($age <= 60) $ageBuckets['41 - 60 ans']++;
    else $ageBuckets['60+ ans']++;
}
ksort($monthsMap);
$chartMonthsLabels = array_keys($monthsMap);
$chartMonthsValues = array_values($monthsMap);
$chartAgeLabels    = array_keys($ageBuckets);
$chartAgeValues    = array_values($ageBuckets);

$pageTitle = 'Gestion des utilisateurs';
$pageSubtitle = 'Utilisateurs';
include __DIR__ . '/_header.php';
?>

<?php if ($flash && !empty($flash['messages'])): ?>
  <div class="bo-alert <?= ($flash['type'] ?? '') === 'success' ? 'bo-alert-success' : 'bo-alert-error' ?>">
    <ul><?php foreach ($flash['messages'] as $m): ?><li><?= $h($m) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<section class="bo-quick-links" aria-label="Raccourcis rapides">
  <div class="bo-quick-head">
    <i class="fas fa-bolt"></i>
    <span>Raccourcis rapides</span>
  </div>
  <div class="bo-quick-row">
    <a class="bo-quick-item" href="<?= UserController::backUrl() ?>"><i class="fas fa-users"></i><span>Utilisateurs</span></a>
    <a class="bo-quick-item" href="<?= UserController::backFormUrl() ?>"><i class="fas fa-user-plus"></i><span>Ajouter un compte</span></a>
    <a class="bo-quick-item" href="<?= UserController::backProfileUrl() ?>"><i class="fas fa-id-badge"></i><span>Mon profil</span></a>
    <a class="bo-quick-item" href="<?= UserController::frontUrl() ?>"><i class="fas fa-globe"></i><span>Voir le site</span></a>
  </div>
</section>

<section class="bo-kpi-tiles" aria-label="Indicateurs">
  <div class="bo-tile ink">
    <div>
      <div class="bo-tile-label">Utilisateurs</div>
      <div class="bo-tile-value"><?= $totalUsers ?></div>
      <div class="bo-tile-sub">Comptes totaux</div>
    </div>
    <i class="fas fa-users bo-tile-icon"></i>
  </div>

  <div class="bo-tile teal">
    <div>
      <div class="bo-tile-label">Admins</div>
      <div class="bo-tile-value"><?= $adminCount ?></div>
      <div class="bo-tile-sub">Accès Back Office</div>
    </div>
    <i class="fas fa-user-shield bo-tile-icon"></i>
  </div>

  <div class="bo-tile ink-soft">
    <div>
      <div class="bo-tile-label">Normaux</div>
      <div class="bo-tile-value"><?= $normalCount ?></div>
      <div class="bo-tile-sub">Comptes patients</div>
    </div>
    <i class="fas fa-user bo-tile-icon"></i>
  </div>

  <div class="bo-tile coral">
    <div>
      <div class="bo-tile-label">Ce mois-ci</div>
      <div class="bo-tile-value"><?= $monthCount ?></div>
      <div class="bo-tile-sub">Nouveaux inscrits</div>
    </div>
    <i class="fas fa-calendar-plus bo-tile-icon"></i>
  </div>
</section>

<section class="bo-charts-grid" aria-label="Statistiques détaillées">
  <div class="bo-chart-card">
    <div class="bo-chart-head">
      <h3><i class="fas fa-chart-bar"></i> Inscriptions par mois</h3>
      <span>Historique des comptes</span>
    </div>
    <div class="bo-chart-wrap">
      <canvas id="boChartMonths"></canvas>
    </div>
  </div>

  <div class="bo-chart-card">
    <div class="bo-chart-head">
      <h3><i class="fas fa-chart-pie"></i> Répartition par tranche d'âge</h3>
      <span><?= $totalUsers ?> utilisateurs</span>
    </div>
    <div class="bo-chart-wrap">
      <canvas id="boChartAges"></canvas>
    </div>
  </div>
</section>

<section class="bo-card">
  <div class="bo-card-header">
    <div>
      <span class="bo-eyebrow">Annuaire</span>
      <h2 class="bo-card-title">Liste des utilisateurs</h2>
      <p class="bo-card-subtitle">Seuls les administrateurs peuvent ajouter, modifier ou supprimer des comptes et changer leur rôle.</p>
    </div>
    <a class="bo-btn bo-btn-coral" href="<?= UserController::backFormUrl() ?>">
      <i class="fas fa-plus"></i>
      <span>Ajouter un utilisateur</span>
    </a>
  </div>

  <?php if (!$users): ?>
    <div style="text-align:center; padding:32px; color:var(--bo-muted);">Aucun utilisateur enregistré.</div>
  <?php else: ?>
    <div class="bo-table-wrap">
      <table class="bo-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Nom</th>
            <th>E-mail</th>
            <th>Âge</th>
            <th>Type</th>
            <th>Inscrit le</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>#<?= (int) $u['id'] ?></td>
            <td><strong><?= $h($u['first_name'] . ' ' . $u['last_name']) ?></strong></td>
            <td><?= $h($u['email']) ?></td>
            <td><?= (int) $u['age'] ?></td>
            <td><span class="bo-badge <?= $u['type'] === 'admin' ? 'bo-badge-admin' : 'bo-badge-normal' ?>"><?= $h($u['type']) ?></span></td>
            <td><?= $h(date('d/m/Y', strtotime($u['created_at']))) ?></td>
            <td>
              <div class="bo-table-actions">
                <a class="bo-btn bo-btn-primary bo-btn-sm" href="<?= UserController::backFormUrl((int) $u['id']) ?>">
                  <i class="fas fa-pen"></i> Modifier
                </a>
                <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                <form method="post" action="<?= UserController::actionUrl('admin-delete') ?>" onsubmit="return confirm('Supprimer cet utilisateur ?')">
                  <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <button class="bo-btn bo-btn-coral bo-btn-sm" type="submit">
                    <i class="fas fa-trash"></i> Supprimer
                  </button>
                </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/_footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  if (typeof Chart === 'undefined') return;
  const monthsCtx = document.getElementById('boChartMonths');
  if (monthsCtx) {
    new Chart(monthsCtx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($chartMonthsLabels) ?>,
        datasets: [{
          label: 'Inscriptions',
          data: <?= json_encode($chartMonthsValues) ?>,
          backgroundColor: '#173B3F',
          borderRadius: 8,
          maxBarThickness: 38
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
      }
    });
  }

  const agesCtx = document.getElementById('boChartAges');
  if (agesCtx) {
    new Chart(agesCtx, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode($chartAgeLabels) ?>,
        datasets: [{
          data: <?= json_encode($chartAgeValues) ?>,
          backgroundColor: ['#173B3F', '#C58B65', '#D5E5DE', '#E7A49A'],
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'right' } }
      }
    });
  }
})();
</script>
