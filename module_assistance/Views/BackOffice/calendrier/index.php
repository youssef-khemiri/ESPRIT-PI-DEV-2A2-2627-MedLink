<?php require __DIR__ . '/../../Shared/header.php';

$monthsFr = [1=>'Janvier',2=>'Février',3=>'Mars',4=>'Avril',5=>'Mai',6=>'Juin',7=>'Juillet',8=>'Août',9=>'Septembre',10=>'Octobre',11=>'Novembre',12=>'Décembre'];
$firstDayTs = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = (int)date('t', $firstDayTs);
$startWeekday = (int)date('N', $firstDayTs); // 1 (Lun) .. 7 (Dim)

$prevTs = strtotime('-1 month', $firstDayTs);
$nextTs = strtotime('+1 month', $firstDayTs);

$eventsByDay = [];
foreach ($events as $ev) {
    $dKey = substr((string)$ev['date_event'], 0, 10);
    if (!isset($eventsByDay[$dKey])) $eventsByDay[$dKey] = [];
    $eventsByDay[$dKey][] = $ev;
}
?>

<div class="vx-card" style="margin-bottom:22px;">
  <div class="vx-card-head" style="flex-wrap:wrap;gap:12px;">
    <div>
      <h3 style="margin:0;">📅 Calendrier Back Office — Rendez-vous & Interventions</h3>
      <span class="vx-muted"><?= htmlspecialchars($monthsFr[$month] . ' ' . $year) ?> · <?= count($events) ?> rendez-vous ce mois-ci</span>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
      <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=calendrier&y=<?= date('Y', $prevTs) ?>&m=<?= date('n', $prevTs) ?>">← <?= htmlspecialchars($monthsFr[(int)date('n', $prevTs)]) ?></a>
      <a class="vx-btn-sm" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=calendrier&y=<?= date('Y') ?>&m=<?= date('n') ?>">Aujourd'hui</a>
      <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=calendrier&y=<?= date('Y', $nextTs) ?>&m=<?= date('n', $nextTs) ?>"><?= htmlspecialchars($monthsFr[(int)date('n', $nextTs)]) ?> →</a>
    </div>
  </div>

  <!-- Grille calendrier mensuelle -->
  <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;margin-top:16px;">
    <?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $wd): ?>
      <div style="text-align:center;font-size:12px;font-weight:700;color:#526163;padding:6px 0;"><?= $wd ?></div>
    <?php endforeach; ?>

    <?php for ($blank = 1; $blank < $startWeekday; $blank++): ?>
      <div style="min-height:92px;border-radius:10px;background:#f9f8f5;opacity:0.5;"></div>
    <?php endfor; ?>

    <?php for ($day = 1; $day <= $daysInMonth; $day++):
      $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
      $isToday = ($dateStr === date('Y-m-d'));
      $dayEvents = $eventsByDay[$dateStr] ?? [];
    ?>
      <div style="min-height:92px;border-radius:10px;padding:7px;background:<?= $isToday ? '#f8f7f3' : '#f3f2eb' ?>;border:1.5px solid <?= $isToday ? '#52857e' : 'rgba(35, 51, 39,0.09)' ?>;display:flex;flex-direction:column;gap:4px;">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <span style="font-size:12px;font-weight:800;color:<?= $isToday ? '#52857e' : '#233327' ?>;"><?= $day ?></span>
          <?php if (!empty($dayEvents)): ?>
            <span style="font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;background:#233327;color:#fff;"><?= count($dayEvents) ?></span>
          <?php endif; ?>
        </div>
        <?php foreach (array_slice($dayEvents, 0, 3) as $ev):
          $bgPill = ($ev['statut'] ?? '') === 'Confirmé' ? '#3e5844' : (($ev['statut'] ?? '') === 'Annulé' ? '#963B3B' : '#52857e');
        ?>
          <div title="<?= htmlspecialchars($ev['titre'] . ($ev['intervenant_nom'] ? ' · ' . $ev['intervenant_nom'] : '')) ?>" style="font-size:10.5px;line-height:1.25;padding:3px 6px;border-radius:6px;background:<?= $bgPill ?>;color:#FFFFFF;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
            <?= !empty($ev['heure_event']) ? htmlspecialchars($ev['heure_event']) . ' ' : '' ?><?= htmlspecialchars($ev['titre']) ?>
          </div>
        <?php endforeach; ?>
        <?php if (count($dayEvents) > 3): ?>
          <div style="font-size:10px;color:#526163;font-weight:600;">+<?= count($dayEvents) - 3 ?> autre(s)</div>
        <?php endif; ?>
      </div>
    <?php endfor; ?>
  </div>
</div>

<!-- Ajouter un rendez-vous au calendrier -->
<div class="vx-card" style="margin-bottom:22px;">
  <div class="vx-card-head">
    <h3 style="margin:0;">＋ Planifier un rendez-vous / une intervention</h3>
  </div>
  <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=calendrier&action=create" style="margin-top:14px;padding:16px;border-radius:14px;background:#f3f2eb;display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;align-items:end;">
    <input type="hidden" name="redirect_ym" value="<?= $year . '-' . $month ?>">
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Titre du rendez-vous *</label>
      <input type="text" name="titre" class="vx-select" style="width:100%;" required placeholder="Ex : Transport médical Mounir">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Catégorie</label>
      <select name="categorie" class="vx-select" style="width:100%;">
        <option value="Transport médical">Transport médical</option>
        <option value="Livraison de médicaments">Livraison de médicaments</option>
        <option value="Assistance sociale et accompagnement">Assistance sociale</option>
        <option value="Accompagnement médical">Accompagnement médical</option>
        <option value="Rendez-vous">Autre rendez-vous</option>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Demande liée (optionnel)</label>
      <select name="iddemande" class="vx-select" style="width:100%;">
        <option value="">-- Aucune --</option>
        <?php foreach ($demandes as $dm): ?>
          <option value="<?= (int)$dm['iddemande'] ?>">MED-<?= str_pad((string)$dm['iddemande'], 5, '0', STR_PAD_LEFT) ?> · <?= htmlspecialchars(trim(($dm['prenom'] ?? '') . ' ' . ($dm['nom'] ?? ''))) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Patient</label>
      <input type="text" name="patient_nom" class="vx-select" style="width:100%;" placeholder="Nom du patient">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Intervenant / Chauffeur</label>
      <input type="text" name="intervenant_nom" list="bo-intervenants-list" class="vx-select" style="width:100%;" placeholder="Choisir ou saisir...">
      <datalist id="bo-intervenants-list">
        <?php foreach ($intervenants as $iv): ?>
          <option value="<?= htmlspecialchars($iv['nom_complet']) ?>"><?= htmlspecialchars($iv['vehicule_ou_specialite'] . ' (' . $iv['telephone'] . ')') ?></option>
        <?php endforeach; ?>
      </datalist>
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Téléphone intervenant</label>
      <input type="text" name="intervenant_tel" class="vx-select" style="width:100%;" placeholder="Ex : 22 410 890">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Date *</label>
      <input type="date" name="date_event" class="vx-select" style="width:100%;" required value="<?= sprintf('%04d-%02d-%02d', $year, $month, (int)date('d')) ?>">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Heure début</label>
      <input type="time" name="heure_event" class="vx-select" style="width:100%;" value="16:45">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Heure fin</label>
      <input type="time" name="heure_fin" class="vx-select" style="width:100%;" value="20:45">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Statut</label>
      <select name="statut" class="vx-select" style="width:100%;">
        <option value="Planifié">Planifié</option>
        <option value="Confirmé">Confirmé</option>
        <option value="Terminé">Terminé</option>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Notes</label>
      <input type="text" name="notes" class="vx-select" style="width:100%;" placeholder="Adresse, remarques...">
    </div>
    <div>
      <button type="submit" class="vx-btn-primary" style="width:100%;">＋ Ajouter au calendrier</button>
    </div>
  </form>
</div>

<!-- Liste moderne en cartes des rendez-vous planifiés -->
<style>
  .bo-cal-shell {
    background: #FFFFFF;
    border: 1px solid rgba(35, 51, 39, 0.10);
    border-radius: 18px;
    padding: 22px;
    box-shadow: 0 8px 28px rgba(35, 51, 39, 0.05);
  }
  .bo-cal-head {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
    gap: 14px; margin-bottom: 14px;
  }
  .bo-cal-title-wrap { display: flex; align-items: center; gap: 12px; }
  .bo-cal-icon {
    width: 42px; height: 42px; border-radius: 12px; background: #233327; color: #FFFFFF;
    display: inline-flex; align-items: center; justify-content: center; font-size: 19px; flex-shrink: 0;
  }
  .bo-cal-badge {
    display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px;
    background: #f3f2eb; color: #233327; font-size: 12px; font-weight: 600;
  }
  .bo-cal-search {
    border: 1px solid rgba(35, 51, 39, 0.16); border-radius: 10px; padding: 8px 12px;
    font-size: 13px; min-width: 230px; background: #faf9f6; color: #233327; font-family: inherit;
  }
  .bo-cal-filters {
    display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 6px; margin-bottom: 18px;
  }
  .bo-cal-grid {
    display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;
  }
  @media (max-width: 960px) { .bo-cal-grid { grid-template-columns: 1fr; } }
  .bo-ev-card {
    background: #FFFFFF; border: 1px solid rgba(35, 51, 39, 0.12); border-radius: 16px; padding: 18px;
    display: flex; flex-direction: column; gap: 12px;
    transition: box-shadow .16s ease, border-color .16s ease;
  }
  .bo-ev-card:hover { border-color: #52857e; box-shadow: 0 10px 26px rgba(35, 51, 39, 0.08); }
  .bo-ev-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
  .bo-ev-left { display: flex; align-items: flex-start; gap: 12px; min-width: 0; }
  .bo-ev-avatar {
    width: 46px; height: 46px; border-radius: 50%; background: #233327; color: #FFFFFF;
    display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; flex-shrink: 0;
  }
  .bo-ev-title { font-size: 15px; font-weight: 700; color: #233327; line-height: 1.25; }
  .bo-ev-sub { font-size: 12px; color: #526163; margin-top: 2px; }
  .bo-ev-chip {
    display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 8px;
    border: 1px solid rgba(35, 51, 39, 0.14); background: #faf9f6; font-size: 12.5px; font-weight: 600; color: #233327;
  }
  .bo-ev-box {
    display: flex; flex-direction: column; gap: 4px; padding: 9px 12px; border-radius: 10px;
    border: 1px solid rgba(35, 51, 39, 0.11); background: #faf9f6; font-size: 12.5px; color: #233327; line-height: 1.35;
  }
  .bo-ev-foot {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
    padding-top: 10px; border-top: 1px solid rgba(35, 51, 39, 0.08); margin-top: auto;
  }
</style>

<?php
$evCounts = ['Planifié' => 0, 'Confirmé' => 0, 'Terminé' => 0, 'Annulé' => 0];
foreach ($upcoming as $evTmp) {
    $sTmp = $evTmp['statut'] ?? 'Planifié';
    if (isset($evCounts[$sTmp])) $evCounts[$sTmp]++;
}
$evPalette = ['#233327', '#52857e', '#3e5844', '#526163', '#304e4a'];
?>

<div class="bo-cal-shell">
  <div class="bo-cal-head">
    <div class="bo-cal-title-wrap">
      <div class="bo-cal-icon" aria-hidden="true">📅</div>
      <div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <h3 style="margin:0;color:#233327;font-size:18px;">Rendez-vous planifiés</h3>
          <span class="bo-cal-badge">🔔 <?= count($upcoming) ?> événement(s)</span>
        </div>
        <span class="vx-muted" style="font-size:12.5px;">Prochains événements enregistrés</span>
      </div>
    </div>
    <input type="search" id="bo-cal-search" class="bo-cal-search" placeholder="🔍 Rechercher par patient, intervenant...">
  </div>

  <div class="bo-cal-filters" id="bo-cal-filters">
    <button type="button" class="vx-filter-btn active" data-status="all">Tous (<?= count($upcoming) ?>)</button>
    <button type="button" class="vx-filter-btn" data-status="Planifié">Planifiés (<?= $evCounts['Planifié'] ?>)</button>
    <button type="button" class="vx-filter-btn" data-status="Confirmé">Confirmés (<?= $evCounts['Confirmé'] ?>)</button>
    <button type="button" class="vx-filter-btn" data-status="Terminé">Terminés (<?= $evCounts['Terminé'] ?>)</button>
    <button type="button" class="vx-filter-btn" data-status="Annulé">Annulés (<?= $evCounts['Annulé'] ?>)</button>
  </div>

  <div class="bo-cal-grid" id="bo-cal-grid">
    <?php foreach ($upcoming as $idx => $ev):
      $stEv = $ev['statut'] ?? 'Planifié';
      $stBg = $stEv === 'Confirmé' ? '#ebf1ec;color:#3e5844' : ($stEv === 'Annulé' ? '#FFF0F0;color:#963B3B' : ($stEv === 'Terminé' ? '#f3f2eb;color:#233327' : '#f6f4ee;color:#304e4a'));
      $avBg = $evPalette[$idx % count($evPalette)];
      $pLabel = trim((string)($ev['patient_nom'] ?? ''));
      $ini = $pLabel !== '' ? mb_strtoupper(mb_substr($pLabel, 0, 2, 'UTF-8'), 'UTF-8') : 'RD';
    ?>
      <article class="bo-ev-card" data-status="<?= htmlspecialchars($stEv) ?>">
        <div class="bo-ev-top">
          <div class="bo-ev-left">
            <div class="bo-ev-avatar" style="background-color:<?= $avBg ?>;"><?= htmlspecialchars($ini) ?></div>
            <div style="min-width:0;">
              <div class="bo-ev-title"><?= htmlspecialchars($ev['titre']) ?></div>
              <div class="bo-ev-sub">
                🗓 <?= htmlspecialchars($ev['date_event']) ?><?= !empty($ev['heure_event']) ? ' · 🕒 ' . htmlspecialchars($ev['heure_event']) : '' ?>
              </div>
              <?php if ($pLabel !== ''): ?>
                <div class="bo-ev-sub">Patient : <b><?= htmlspecialchars(ucwords($pLabel)) ?></b></div>
              <?php endif; ?>
            </div>
          </div>
          <span class="vx-pill" style="background:<?= $stBg ?>;"><?= htmlspecialchars($stEv) ?></span>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
          <span class="bo-ev-chip">🩺 <?= htmlspecialchars($ev['categorie']) ?></span>
        </div>

        <div class="bo-ev-box">
          <?php if (!empty($ev['intervenant_nom'])): ?>
            <div>👤 Intervenant : <b><?= htmlspecialchars($ev['intervenant_nom']) ?></b><?= !empty($ev['intervenant_tel']) ? ' · 📞 <b>' . htmlspecialchars($ev['intervenant_tel']) . '</b>' : '' ?></div>
          <?php endif; ?>
          <?php if (!empty($ev['notes'])): ?>
            <div style="color:#526163;">📍 <?= htmlspecialchars($ev['notes']) ?></div>
          <?php endif; ?>
        </div>

        <div class="bo-ev-foot">
          <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=calendrier&action=editStatus&id=<?= (int)$ev['idcal'] ?>" style="display:flex;gap:6px;align-items:center;">
            <select name="statut" class="vx-select">
              <?php foreach (['Planifié', 'Confirmé', 'Terminé', 'Annulé'] as $stOpt): ?>
                <option value="<?= $stOpt ?>" <?= $stEv === $stOpt ? 'selected' : '' ?>><?= $stOpt ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="vx-btn-sm vx-btn-outline">OK</button>
          </form>

          <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=calendrier&action=delete&id=<?= (int)$ev['idcal'] ?>" onsubmit="return confirm('Supprimer ce rendez-vous du calendrier ?')">
            <button type="submit" class="vx-btn-sm vx-btn-danger">Supprimer</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$upcoming): ?>
      <div style="grid-column:1 / -1;text-align:center;padding:28px;color:#526163;">Aucun rendez-vous planifié pour le moment.</div>
    <?php endif; ?>
  </div>
</div>

<script>
(function () {
  const search = document.getElementById('bo-cal-search');
  const btns = document.querySelectorAll('#bo-cal-filters .vx-filter-btn');
  const cards = Array.from(document.querySelectorAll('#bo-cal-grid .bo-ev-card'));
  let activeSt = 'all';

  function apply() {
    const q = (search ? search.value : '').trim().toLowerCase();
    cards.forEach((c) => {
      const st = c.getAttribute('data-status') || '';
      const okSt = activeSt === 'all' || st === activeSt;
      const okQ = !q || c.textContent.toLowerCase().includes(q);
      c.style.display = (okSt && okQ) ? '' : 'none';
    });
  }

  btns.forEach((b) => {
    b.addEventListener('click', () => {
      btns.forEach((x) => x.classList.remove('active'));
      b.classList.add('active');
      activeSt = b.getAttribute('data-status') || 'all';
      apply();
    });
  });
  if (search) search.addEventListener('input', apply);
})();
</script>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
