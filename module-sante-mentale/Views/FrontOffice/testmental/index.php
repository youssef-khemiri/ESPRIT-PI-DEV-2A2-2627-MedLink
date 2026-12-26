<?php $pageTitle = 'Mes tests'; require __DIR__ . '/../../Shared/header.php'; ?>
<section class="module-title">
  <p class="eyebrow">SANTÉ MENTALE · APPLE</p>
  <h1>Mes tests</h1>
  <p>Consultez l'historique de vos questionnaires enregistrés et leurs scores calculés automatiquement.</p>
  <a class="module-btn" href="index.php?space=front&page=front.test.create">Passer un test</a>
</section>

<?php if (isset($_GET['created'])): ?><p class="module-success">Test enregistré.</p><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><p class="module-success">Test modifié.</p><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><p class="module-success">Test supprimé.</p><?php endif; ?>
<?php if (isset($_GET['locked'])): ?><p class="module-alert">Ce test est verrouillé car un bilan lui est déjà associé.</p><?php endif; ?>

<div class="module-table-wrap">
  <table class="module-table">
    <thead>
      <tr>
        <th>ID</th>
        <th>Nom du test</th>
        <th>Date</th>
        <th>Réponses (0–3)</th>
        <th>Score (lecture seule)</th>
        <th>Statut bilan</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($tests as $t):
        $tid = (int)$t['idtest'];
        $hasBilan = !empty($testsWithBilan[$tid]);
        $pubBilan = $publishedBilans[$tid] ?? null;
        $score = (int)$t['etatmental'] + (int)$t['ideenoir'] + (int)$t['estimesoi'] + (int)$t['isolement'] + (int)$t['desepoir'] + (int)$t['souffrance'];
      ?>
        <tr>
          <td>#<?= e($tid) ?></td>
          <td><?= e($t['nomtest']) ?></td>
          <td><?= e($t['date']) ?></td>
          <td><?= e(implode(' / ', [$t['etatmental'], $t['ideenoir'], $t['estimesoi'], $t['isolement'], $t['desepoir'], $t['souffrance']])) ?></td>
          <td><strong><?= $score ?> / 18</strong></td>
          <td>
            <?php if ($pubBilan): ?>
              <span class="module-status publie">Bilan publié</span>
            <?php elseif ($hasBilan): ?>
              <span class="module-status brouillon">En préparation</span>
            <?php else: ?>
              <span class="module-status">En attente</span>
            <?php endif; ?>
          </td>
          <td class="actions">
            <a href="index.php?space=front&page=front.test.result&id=<?= e($tid) ?>">Résultat</a>
            <?php if ($pubBilan): ?>
              · <a href="index.php?space=front&page=front.bilan.show&id=<?= e($pubBilan['idbilan']) ?>">Voir bilan</a>
            <?php endif; ?>
            <?php if ($hasBilan): ?>
              · <span class="module-lock-note">Verrouillé</span>
            <?php else: ?>
              · <a href="index.php?space=front&page=front.test.edit&id=<?= e($tid) ?>">Modifier</a>
              <form method="post" action="index.php?space=front&page=front.test.delete" onsubmit="return confirm('Supprimer ce test ?');">
                <?= Security::csrfField() ?>
                <input type="hidden" name="id" value="<?= e($tid) ?>">
                <button class="link-danger" type="submit">Supprimer</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$tests): ?>
        <tr><td colspan="7" class="empty">Aucun test enregistré dans votre session.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
