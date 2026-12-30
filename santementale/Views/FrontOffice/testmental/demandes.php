<?php $pageTitle = 'Mes demandes'; require __DIR__ . '/../../Shared/header.php'; ?>
<?php $rdvForm = '../module_rendezvous/index.php?space=front&controller=consultation&action=form&from=sante'; ?>
<section class="module-title">
  <p class="eyebrow">SANTÉ MENTALE · RENDEZ-VOUS</p>
  <h1>Mes demandes</h1>
  <p>Vos demandes de rendez-vous avec un psychologue ou un psychiatre, et leur confirmation.</p>
</section>

<?php if ($booked !== ''): ?><p class="module-success" role="status">✓ <?= e($booked) ?></p><?php endif; ?>

<?php if (!$requests): ?>
  <div class="module-panel">
    <p>Vous n'avez pas encore de demande. Ouvrez un bilan publié puis cliquez sur « Voir un psychologue ».</p>
    <a class="module-btn module-btn-coral" href="index.php?space=front&page=front.tests">Mes tests</a>
  </div>
<?php endif; ?>

<?php foreach ($requests as $i => $d): ?>
  <article class="module-panel" style="margin-bottom:16px;display:flex;gap:18px;flex-wrap:wrap;align-items:flex-start;">
    <?php if (!empty($d['photo'])): ?>
      <img src="../module_rendezvous/<?= e($d['photo']) ?>" alt="" width="88" height="88" style="border-radius:14px;object-fit:cover;">
    <?php endif; ?>
    <div style="flex:1;min-width:240px;">
      <h2 style="margin:0 0 4px;font-size:19px;"><?= e(trim($d['prenom'] . ' ' . $d['nom'])) ?></h2>
      <p style="margin:0 0 6px;"><?= e($d['specialite'] . ' · ' . $d['localisation']) ?> · <?= number_format((float)$d['tarif'], 2) ?> DT</p>
      <p style="margin:0 0 8px;">Rendez-vous le <strong><?= e(date('d/m/Y', strtotime($d['date_rdv']))) ?> à <?= e(substr($d['heure_rdv'], 0, 5)) ?></strong> (<?= e($d['type_consultation']) ?>)</p>
      <p style="margin:0 0 8px;"><span class="module-status"><?= e($d['etat']) ?></span> · Demande traitée par Clara</p>
      <?php if ($d['etat'] === 'En attente'): ?>
        <p class="muted-note">Confirmation attendue avant le <?= e(date('d/m/Y à H:i', strtotime($d['limite']))) ?>.</p>
      <?php elseif ($d['etat'] === 'Non confirmé' && $i === 0): ?>
        <p class="module-alert">Ce rendez-vous n'a pas été confirmé. Choisissez un autre professionnel.</p>
        <a class="module-btn module-btn-coral" data-noslide="1" target="_top" href="<?= e($rdvForm . '&bilan=' . (int)$d['idbilan']) ?>">Choisir un autre professionnel</a>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
<?php require __DIR__ . '/../../Shared/footer.php'; ?>
