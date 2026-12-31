<?php
require __DIR__ . '/../../Shared/header.php';
$st = $demande['statut'] ?? 'En attente';
$stClass = $st === 'Traitée' ? 'vx-pill-success' : ($st === 'Refusée' ? 'vx-pill-danger' : 'vx-top-badge');
$prio = $demande['priorite'] ?? 'Faible';
$prioClass = $prio === 'Élevé' ? 'vx-pill-danger' : ($prio === 'Moyen' ? 'vx-top-badge' : 'vx-pill-purple');
$trackingCode = 'MED-' . str_pad((string)$demande['iddemande'], 5, '0', STR_PAD_LEFT);
$dynamicDetails = DemandeAssistance::formatDetails($demande);
$sync = $sync ?? null;
$wfStatus = $sync['workflow_status'] ?? 'Nouvelle demande';
$aiAnalysis = !empty($sync['ai_analysis_json']) ? json_decode($sync['ai_analysis_json'], true) : [];
$matchedPros = !empty($sync['professionals_json']) ? json_decode($sync['professionals_json'], true) : [];
if (!is_array($aiAnalysis)) $aiAnalysis = [];
if (!is_array($matchedPros)) $matchedPros = [];
?>

<div class="vx-card" style="margin-bottom:22px;">
  <div class="vx-card-head" style="flex-wrap:wrap;gap:12px;">
    <div>
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <h3 style="margin:0;">Détails de la demande <?= htmlspecialchars($trackingCode) ?></h3>
        <span class="vx-pill <?= $prioClass ?>"><?= htmlspecialchars(__v($prio)) ?></span>
        <span class="vx-pill <?= $stClass ?>"><?= htmlspecialchars(__v($st)) ?></span>
      </div>
      <span class="vx-muted">Créée le <?= htmlspecialchars((string)($demande['date_demande'] ?? '')) ?> · <?= htmlspecialchars(__v($demande['type_assistance'] ?? '')) ?></span>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=messages&id=<?= (int)$demande['iddemande'] ?>">
        <?= htmlspecialchars(__('bo_messages')) ?><?= !empty($unreadMsgCount) ? ' (' . (int)$unreadMsgCount . ')' : '' ?>
      </a>
      <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande"><?= htmlspecialchars(__('bo_back_demandes')) ?></a>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;margin-top:14px;">
    <div style="padding:16px;border-radius:14px;background:#f3f2eb;border:1px solid rgba(35, 51, 39,0.11);">
      <h4 style="margin:0 0 12px;color:#233327;font-size:14.5px;">Informations générales</h4>
      <div style="display:flex;flex-direction:column;gap:8px;font-size:13.5px;">
        <div><span class="vx-muted">Code suivi :</span> <b><?= htmlspecialchars($trackingCode) ?></b></div>
        <div><span class="vx-muted">Type d'assistance :</span> <b><?= htmlspecialchars(__v($demande['type_assistance'])) ?></b></div>
        <div><span class="vx-muted">Date :</span> <b><?= htmlspecialchars((string)$demande['date_demande']) ?></b></div>
        <div><span class="vx-muted">Localisation :</span> <b><?= htmlspecialchars((string)$demande['localisation']) ?></b></div>
        <?php if (!empty($demande['point_service'])): ?>
          <div><span class="vx-muted">Équipe la plus proche :</span> <b><?= htmlspecialchars($demande['point_service']) ?></b> (<?= htmlspecialchars((string)$demande['distance_km']) ?> km)</div>
        <?php endif; ?>
        <div><span class="vx-muted">Description :</span><div style="margin-top:4px;color:#233327;"><?= nl2br(htmlspecialchars((string)$demande['description'])) ?></div></div>
        <?php if (!empty($demande['piece_jointe'])): ?>
          <div><span class="vx-muted">Pièce jointe :</span> <a href="<?= BASE_URL ?>/uploads/demandes/<?= rawurlencode($demande['piece_jointe']) ?>" target="_blank" style="color:#52857e;font-weight:700;"><?= htmlspecialchars(__('bo_document')) ?></a></div>
        <?php endif; ?>
      </div>
    </div>

    <div style="padding:16px;border-radius:14px;background:#f3f2eb;border:1px solid rgba(35, 51, 39,0.11);">
      <h4 style="margin:0 0 12px;color:#233327;font-size:14.5px;">Patient & Statut</h4>
      <?php if (!empty($patient)): ?>
        <div style="display:flex;flex-direction:column;gap:8px;font-size:13.5px;margin-bottom:14px;">
          <div><span class="vx-muted">Nom complet :</span> <b><?= htmlspecialchars(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? '')) ?></b></div>
          <div><span class="vx-muted">Téléphone :</span> <b><?= htmlspecialchars((string)($patient['tel'] ?? '')) ?></b></div>
          <div><span class="vx-muted">Contact urgence :</span> <b><?= htmlspecialchars((string)($patient['contact_urgence'] ?? '')) ?></b></div>
          <div><span class="vx-muted">Adresse patient :</span> <b><?= htmlspecialchars((string)($patient['adresse'] ?? '')) ?></b></div>
        </div>
      <?php endif; ?>
      <form class="vx-status-form" method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=editStatus&id=<?= (int)$demande['iddemande'] ?>">
        <select name="statut" class="vx-select">
          <?php foreach (['En attente', 'En cours', 'Traitée', 'Refusée'] as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= $st === $s ? 'selected' : '' ?>><?= htmlspecialchars(__v($s)) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="vx-btn-sm" type="submit"><?= htmlspecialchars(__('bo_update_btn')) ?></button>
      </form>
    </div>
  </div>

  <?php if (!empty($dynamicDetails)): ?>
    <div style="margin-top:18px;padding:16px;border-radius:14px;background:#f3f2eb;border:1px solid rgba(35, 51, 39,0.11);">
      <h4 style="margin:0 0 12px;color:#233327;font-size:14.5px;">Détails spécifiques — <?= htmlspecialchars(__v($demande['type_assistance'])) ?></h4>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px 18px;font-size:13.5px;">
        <?php foreach ($dynamicDetails as $dd): ?>
          <div>
            <span style="color:#526163;display:block;font-size:11.5px;"><?= htmlspecialchars($dd['label']) ?></span>
            <?php if ($dd['type'] === 'file'): ?>
              <a href="<?= BASE_URL ?>/uploads/demandes/<?= rawurlencode($dd['value']) ?>" target="_blank" style="color:#52857e;font-weight:700;"><?= htmlspecialchars(__('bo_document')) ?></a>
            <?php else: ?>
              <strong style="color:#233327;"><?= nl2br(htmlspecialchars($dd['value'])) ?></strong>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <div style="margin-top:18px;padding-top:16px;border-top:1px solid rgba(35, 51, 39,0.11);">
    <h4 style="margin:0 0 10px;font-size:14.5px;color:#233327;">Localisation sur la carte</h4>
    <div id="bo-detail-map" class="geo-map-box" style="height:280px;min-height:260px;"></div>
  </div>
</div>

<!-- Panneau Agent IA 1 & Synchronisation module Rendez-vous -->
<div class="vx-card" style="margin-bottom:22px;">
  <div class="vx-card-head" style="flex-wrap:wrap;gap:12px;">
    <div>
      <h3 style="margin:0;">🤖 Agent IA d'analyse & Orientation</h3>
      <span class="vx-muted">Statut workflow : <b><?= htmlspecialchars($wfStatus) ?></b></span>
    </div>
    <?php if (!empty($aiAnalysis['requires_rdv_search'])): ?>
      <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=analyzeRdv&id=<?= (int)$demande['iddemande'] ?>">
        <button type="submit" class="vx-btn-primary">
          <?= $wfStatus === 'Validation humaine requise' ? '✓ Valider & envoyer vers Rendez-vous' : '↻ Relancer analyse IA & recherche' ?>
        </button>
      </form>
    <?php else: ?>
      <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=intervenant">Gérer les équipes & chauffeurs</a>
    <?php endif; ?>
  </div>

  <?php if (!empty($sync['api_error'])): ?>
    <div style="margin:12px 0;padding:12px 14px;border-radius:10px;background:#FFF0F0;border:1px solid #d9e0cd;color:#963B3B;font-size:13px;">
      <strong>⚠ Communication module Rendez-vous :</strong> <?= htmlspecialchars($sync['api_error']) ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($aiAnalysis)): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px 16px;padding:14px;border-radius:12px;background:#f3f2eb;font-size:13px;margin-top:12px;">
      <div><span class="vx-muted">Nature :</span> <b><?= !empty($aiAnalysis['is_medical']) ? 'Médicale' : 'Non médicale' ?></b></div>
      <div><span class="vx-muted">Profession recherchée :</span> <b><?= htmlspecialchars((string)($aiAnalysis['profession_recherchee'] ?? '')) ?></b></div>
      <div><span class="vx-muted">Spécialité :</span> <b><?= htmlspecialchars((string)($aiAnalysis['specialite'] ?? '')) ?></b></div>
      <div><span class="vx-muted">Mode d'intervention :</span> <b><?= htmlspecialchars((string)($aiAnalysis['mode_intervention'] ?? '')) ?></b></div>
      <div><span class="vx-muted">Date / Heure :</span> <b><?= htmlspecialchars(trim(($aiAnalysis['date_souhaitee'] ?? '') . ' ' . ($aiAnalysis['heure_souhaitee'] ?? ''))) ?></b></div>
      <div><span class="vx-muted">Validation humaine :</span> <b><?= !empty($aiAnalysis['needs_human_validation']) ? 'Requise' : 'Non requise' ?></b></div>
      <?php if (!empty($aiAnalysis['summary'])): ?>
        <div style="grid-column:1 / -1;"><span class="vx-muted">Synthèse IA :</span> <b><?= htmlspecialchars((string)$aiAnalysis['summary']) ?></b></div>
      <?php endif; ?>
      <?php if (!empty($aiAnalysis['validation_reason'])): ?>
        <div style="grid-column:1 / -1;color:#304e4a;"><b>Raison validation humaine :</b> <?= htmlspecialchars((string)$aiAnalysis['validation_reason']) ?></div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($sync['id_rdv'])): ?>
    <div style="margin-top:14px;padding:14px;border-radius:12px;background:#ebf1ec;border:1px solid #acc6b3;color:#3e5844;font-size:13.5px;">
      <strong>📅 Rendez-vous synchronisé (#<?= htmlspecialchars((string)$sync['id_rdv']) ?>) :</strong>
      <?= htmlspecialchars((string)($sync['rdv_statut'] ?? '')) ?> ·
      <?php if (!empty($sync['professionnel_nom'])): ?>Pro : <b><?= htmlspecialchars($sync['professionnel_nom']) ?></b> · <?php endif; ?>
      Date : <b><?= htmlspecialchars((string)($sync['date_rdv'] ?? '')) ?></b> à <b><?= htmlspecialchars((string)($sync['heure_rdv'] ?? '')) ?></b>
    </div>
  <?php endif; ?>

  <?php if (empty($aiAnalysis['requires_rdv_search'])): ?>
    <div style="margin-top:16px;padding:16px;border-radius:14px;background:#f3f2eb;border:1px solid rgba(35, 51, 39,0.12);">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
        <h4 style="margin:0;color:#233327;font-size:15px;">🚑 Intervenants disponibles — Accepter & Envoyer les coordonnées au patient</h4>
        <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=calendrier">📅 Ouvrir le Calendrier</a>
      </div>

      <?php if (!empty($availableIntervenants)):
        $targetDate = (string)($aiAnalysis['date_souhaitee'] ?? ($demande['date_demande'] ?? date('Y-m-d')));
        $targetHeure = (string)($aiAnalysis['heure_souhaitee'] ?? '');
        $ivModelCheck = new IntervenantInterne();
        $defaultSelectedId = null;
        foreach ($availableIntervenants as $ivTmp) {
            if (empty($ivModelCheck->conflictsForSlot((int)$ivTmp['idintervenant'], $targetDate, $targetHeure ?: null))) {
                $defaultSelectedId = (int)$ivTmp['idintervenant'];
                break;
            }
        }
        if ($defaultSelectedId === null) {
            $defaultSelectedId = (int)$availableIntervenants[0]['idintervenant'];
        }
      ?>
        <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande&action=assignIntervenant&id=<?= (int)$demande['iddemande'] ?>">
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:10px;margin-bottom:14px;">
            <?php foreach ($availableIntervenants as $iv):
              $ivId = (int)$iv['idintervenant'];
              $conflicts = $ivModelCheck->conflictsForSlot($ivId, $targetDate, $targetHeure ?: null);
              $isBusyNow = !empty($conflicts);
            ?>
              <label style="display:flex;gap:10px;align-items:flex-start;padding:12px;border-radius:12px;background:<?= $isBusyNow ? '#FFF8F6' : '#FFFFFF' ?>;border:1.5px solid <?= $isBusyNow ? '#d9e0cd' : 'rgba(35, 51, 39,0.14)' ?>;cursor:pointer;">
                <input type="radio" name="idintervenant" value="<?= $ivId ?>" <?= $ivId === $defaultSelectedId ? 'checked' : '' ?> style="margin-top:3px;">
                <div style="font-size:13px;">
                  <div style="font-weight:700;color:#233327;"><?= htmlspecialchars($iv['nom_complet']) ?></div>
                  <div style="color:#52857e;font-weight:600;font-size:12px;"><?= htmlspecialchars($iv['vehicule_ou_specialite']) ?></div>
                  <div style="color:#526163;font-size:12px;margin-top:3px;">📞 <b><?= htmlspecialchars($iv['telephone']) ?></b> · 📍 <?= htmlspecialchars($iv['zone']) ?></div>
                  <?php if ($isBusyNow): ?>
                    <div style="margin-top:4px;font-size:11.5px;color:#963B3B;font-weight:600;">
                      ⚠ Occupé le <?= htmlspecialchars($targetDate) ?> (<?= htmlspecialchars($conflicts[0]['heure_debut']) ?>–<?= htmlspecialchars($conflicts[0]['heure_fin']) ?>)
                    </div>
                  <?php else: ?>
                    <div style="margin-top:4px;font-size:11.5px;color:#3e5844;font-weight:600;">
                      ✓ Disponible le <?= htmlspecialchars($targetDate) ?><?= $targetHeure ? ' à ' . htmlspecialchars($targetHeure) : '' ?>
                    </div>
                  <?php endif; ?>
                </div>
              </label>
            <?php endforeach; ?>
          </div>
          <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <input type="date" name="date_rdv" value="<?= htmlspecialchars($targetDate) ?>" class="vx-select" required>
            <input type="time" name="heure_rdv" value="<?= htmlspecialchars($targetHeure ?: '09:00') ?>" class="vx-select" title="Heure de début">
            <input type="time" name="heure_fin" value="<?= htmlspecialchars($targetHeure ? date('H:i', strtotime($targetHeure . ' +2 hours')) : '11:00') ?>" class="vx-select" title="Heure de fin">
            <button type="submit" class="vx-btn-primary">✓ Accepter la demande & Envoyer les coordonnées au patient</button>
          </div>
        </form>
      <?php else: ?>
        <p class="vx-muted" style="margin:0;">Aucun intervenant disponible dans cette catégorie. <a href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=intervenant" style="color:#52857e;font-weight:700;">Ajouter un intervenant</a></p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($matchedPros)): ?>
    <div style="margin-top:14px;">
      <h4 style="margin:0 0 10px;font-size:14px;color:#233327;">Professionnels retenus après 2ᵉ analyse (<?= count($matchedPros) ?>)</h4>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
        <?php foreach ($matchedPros as $pro): ?>
          <div style="padding:12px;border-radius:12px;border:1px solid rgba(35, 51, 39,0.12);background:#FFFFFF;font-size:13px;">
            <div style="font-weight:700;color:#233327;"><?= htmlspecialchars(trim(($pro['prenom'] ?? '') . ' ' . ($pro['nom'] ?? ''))) ?></div>
            <div style="color:#52857e;font-weight:600;"><?= htmlspecialchars((string)($pro['profession'] ?? '')) ?><?= !empty($pro['specialite']) ? ' · ' . htmlspecialchars((string)$pro['specialite']) : '' ?></div>
            <div class="vx-muted" style="margin-top:4px;">Score pertinence : <b><?= (int)($pro['match_score'] ?? 0) ?>%</b></div>
            <?php if (!empty($pro['zone_intervention'])): ?>
              <div class="vx-muted">Zone : <?= htmlspecialchars((string)$pro['zone_intervention']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<script src="<?= BASE_URL ?>/module_assistance/Views/assets/js/tunisia-map.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/tunisia-map.js') ?: 1 ?>"></script>
<script>
if (window.medlinkGeo) {
  window.medlinkGeo.initReadOnlyMap({
    mapId: 'bo-detail-map',
    lat: <?= json_encode($demande['lat'] ?? null) ?>,
    lon: <?= json_encode($demande['lon'] ?? null) ?>,
    localisation: <?= json_encode($demande['localisation'] ?? '') ?>,
    popupHtml: <?= json_encode('<strong>' . htmlspecialchars($trackingCode) . '</strong><br>' . htmlspecialchars($demande['localisation'] ?? '')) ?>
  });
}
</script>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
