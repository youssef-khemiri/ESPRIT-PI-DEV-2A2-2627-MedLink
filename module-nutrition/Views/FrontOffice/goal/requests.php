<?php /* Page « Mes demandes » : variables $demandes (rendez-vous avec un nutritionniste) et $booked (message de Clara). */
$statuts = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'annulee' => 'Annulée', 'terminee' => 'Terminée'];
$photos = dirname(BASE_URL) . '/module_rendezvous/';
$nouvelle = dirname(BASE_URL) . '/module_rendezvous/index.php?space=front&controller=consultation&action=form&from=nutrition';
?>
<section class="fo-section">
  <div class="fo-container">
    <?php if ($booked !== ''): ?>
      <article class="og-card" role="status" style="border-left:5px solid #3e5844;margin-bottom:22px;">
        <i class="fas fa-circle-check" style="color:#3e5844;"></i> <?= e($booked) ?>
      </article>
    <?php endif; ?>

    <article class="og-card">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
        <h2 class="og-h3" style="margin:0;"><i class="fas fa-clipboard-list"></i> Mes demandes</h2>
        <a class="fo-btn fo-btn-primary" href="<?= e($nouvelle) ?>"><i class="fas fa-user-doctor"></i> Consultez un nutritionniste</a>
      </div>

      <?php if (!$demandes): ?>
        <p>Vous n'avez pas encore de demande auprès d'un nutritionniste.</p>
      <?php endif; ?>

      <?php foreach ($demandes as $d): ?>
        <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start;padding:16px 0;border-top:1px solid rgba(35, 51, 39,.12);">
          <?php if (!empty($d['photo'])): ?>
            <img src="<?= e($photos . $d['photo']) ?>" alt="" style="width:72px;height:72px;border-radius:50%;object-fit:cover;">
          <?php endif; ?>
          <div style="flex:1;min-width:220px;">
            <b><?= e($d['prenom'] . ' ' . $d['nom']) ?></b> · <?= e($d['service']) ?>, <?= e($d['localisation']) ?><br>
            <i class="fas fa-calendar-day"></i> <?= e(date('d/m/Y', strtotime($d['date_rdv']))) ?> à <?= e(substr($d['heure_rdv'], 0, 5)) ?>
            · <?= $d['type_consultation'] === 'whatsapp' ? 'En ligne (WhatsApp)' : 'En présentiel' ?>
            · <?= number_format((float)$d['tarif'], 2) ?> DT
            <details style="margin-top:6px;">
              <summary>Voir le dossier envoyé</summary>
              <p style="white-space:pre-line;margin:6px 0 0;"><?= e($d['motif']) ?></p>
            </details>
          </div>
          <span style="padding:5px 12px;border-radius:999px;background:#edebe0;font-weight:700;font-size:13px;"><?= e($statuts[$d['statut']] ?? $d['statut']) ?></span>
        </div>
      <?php endforeach; ?>
    </article>
  </div>
</section>
