<?php
$pageTitle = 'Gestion des tests – Santé mentale';
require __DIR__ . '/../../Shared/header.php';
$initialQuery = $initialQuery ?? '';
?>
<section class="vx-page-head">
  <div>
    <p class="vx-eyebrow">SANTÉ MENTALE</p>
    <h1>Gestion des tests</h1>
    <p>Consultez les questionnaires enregistrés dans <code>TESTMENTAL</code>, filtrez par date ou niveau de score et accédez aux bilans.</p>
  </div>
  <a class="vx-btn-primary" href="index.php?space=back&page=admin.ai">Génération IA</a>
</section>

<?php if (!empty($_SESSION['apple_admin_flash_error'])): ?>
  <p class="vx-alert"><?= e($_SESSION['apple_admin_flash_error']) ?></p>
  <?php unset($_SESSION['apple_admin_flash_error']); ?>
<?php endif; ?>

<section class="vx-table-card">
  <div class="vx-toolbar">
    <div class="vx-filter-pills" id="vxTestScoreFilters">
      <button type="button" class="vx-filter-btn active" data-filter-score="all">Tous</button>
      <button type="button" class="vx-filter-btn" data-filter-score="low">Bas (0–5)</button>
      <button type="button" class="vx-filter-btn" data-filter-score="mid">Modéré (6–11)</button>
      <button type="button" class="vx-filter-btn" data-filter-score="high">Élevé (12–18)</button>
      <button type="button" class="vx-filter-btn" data-filter-score="pending">Sans bilan</button>
    </div>
    <div class="vx-filter-inputs">
      <input type="search" class="vx-filter-input" id="vxTestSearchInput" placeholder="Filtrer par nom, ID, patient..." value="<?= e($initialQuery) ?>">
      <input type="date" class="vx-filter-input" id="vxTestDateInput" title="Filtrer par date de réalisation">
    </div>
  </div>

  <div class="vx-table-scroll">
    <table class="vx-table" id="vxTestsTable">
      <thead>
        <tr>
          <th>Identifiant</th>
          <th>Patient</th>
          <th>Nom du test</th>
          <th>Date de réalisation</th>
          <th>Score total</th>
          <th>Niveau de score</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tests as $t):
          $tid = (int)$t['idtest'];
          $bilan = $bilansByTest[$tid] ?? null;
          $score = (int)$t['etatmental'] + (int)$t['ideenoir'] + (int)$t['estimesoi'] + (int)$t['isolement'] + (int)$t['desepoir'] + (int)$t['souffrance'];
          if ($score >= 12) {
              $levelKey = 'high';
              $levelLabel = 'Élevé';
              $pillCls = 'vx-pill-red';
          } elseif ($score >= 6) {
              $levelKey = 'mid';
              $levelLabel = 'Modéré';
              $pillCls = 'vx-pill-orange';
          } else {
              $levelKey = 'low';
              $levelLabel = 'Bas';
              $pillCls = 'vx-pill-green';
          }
          $initials = !empty($t['iduser']) ? patient_initials($t['iduser']) : 'PT';
          $dateOnly = substr((string)$t['date'], 0, 10);
          $searchText = mb_strtolower('#' . $tid . ' ' . $t['nomtest'] . ' ' . (!empty($t['iduser']) ? patient_name($t['iduser']) . ' #' . $t['iduser'] : 'session autonome') . ' ' . $levelLabel);
        ?>
          <tr data-score-level="<?= e($levelKey) ?>"
              data-has-bilan="<?= $bilan ? '1' : '0' ?>"
              data-date="<?= e($dateOnly) ?>"
              data-search="<?= e($searchText) ?>">
            <td><strong>#<?= e($tid) ?></strong></td>
            <td>
              <div class="vx-patient-cell">
                <div class="vx-patient-initials"><?= e(mb_substr($initials, 0, 3)) ?></div>
                <div>
                  <span class="vx-row-title"><?= !empty($t['iduser']) ? e(patient_name($t['iduser'])) : 'Patient autonome' ?></span>
                  <span class="vx-row-sub"><?= !empty($t['iduser']) ? ('ID #' . e($t['iduser'])) : 'Session' ?></span>
                </div>
              </div>
            </td>
            <td><?= e($t['nomtest']) ?></td>
            <td><?= e($t['date']) ?></td>
            <td><strong><?= $score ?> / 18</strong></td>
            <td><span class="vx-pill <?= e($pillCls) ?>"><?= e($levelLabel) ?></span></td>
            <td class="vx-actions-cell">
              <div class="vx-actions-group">
                <a class="vx-btn-light vx-btn-sm" href="index.php?space=back&page=admin.test.show&id=<?= e($tid) ?>">Détails</a>
                <?php if ($bilan): ?>
                  <a class="vx-btn-primary vx-btn-sm" href="index.php?space=back&page=admin.bilan.show&id=<?= e($bilan['idbilan']) ?>">
                    Bilan (<?= e($bilan['statut']) ?>)
                  </a>
                <?php else: ?>
                  <a class="vx-btn-primary vx-btn-sm" href="index.php?space=back&page=admin.bilan.create&idtest=<?= e($tid) ?>">Créer bilan</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$tests): ?>
          <tr><td colspan="7" class="vx-empty">Aucun test enregistré dans TESTMENTAL.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
