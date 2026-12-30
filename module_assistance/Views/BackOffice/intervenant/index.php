<?php require __DIR__ . '/../../Shared/header.php'; ?>

<div class="vx-card" style="margin-bottom:22px;">
  <div class="vx-card-head" style="flex-wrap:wrap;gap:12px;">
    <div>
      <h3 style="margin:0;">🚑 Équipes internes, Chauffeurs & Accompagnants</h3>
      <span class="vx-muted">Listes disponibles pour l'envoi de coordonnées aux patients (Transport médical, Livraison de médicaments, Assistance sociale)</span>
    </div>
    <a class="vx-btn-sm vx-btn-outline" href="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=demande"><?= htmlspecialchars(__('bo_back_demandes')) ?></a>
  </div>

  <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=intervenant&action=create" style="margin-top:16px;padding:16px;border-radius:14px;background:#f3f2eb;display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;align-items:end;">
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Catégorie *</label>
      <select name="categorie" class="vx-select" style="width:100%;" required>
        <?php foreach (IntervenantInterne::CATEGORIES as $k => $lbl): ?>
          <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Nom complet *</label>
      <input type="text" name="nom_complet" class="vx-select" style="width:100%;" required placeholder="Ex : Karim Ben Youssef">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Téléphone *</label>
      <input type="text" name="telephone" class="vx-select" style="width:100%;" required placeholder="Ex : 22 410 890">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Ambulance / Véhicule / Spécialité *</label>
      <input type="text" name="vehicule_ou_specialite" class="vx-select" style="width:100%;" required placeholder="Ex : Ambulance privée équipée">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Zone d'intervention</label>
      <input type="text" name="zone" class="vx-select" style="width:100%;" value="Grand Tunis" placeholder="Ex : Tunis / Ariana">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Notes</label>
      <input type="text" name="notes" class="vx-select" style="width:100%;" placeholder="Infos utiles...">
    </div>
    <div style="display:flex;align-items:center;gap:10px;">
      <label style="font-size:13px;font-weight:600;color:#233327;display:flex;align-items:center;gap:6px;cursor:pointer;">
        <input type="checkbox" name="disponible" value="1" checked> Disponible
      </label>
      <button type="submit" class="vx-btn-primary">＋ Ajouter</button>
    </div>
  </form>

  <!-- Formulaire rapide : Marquer occupé par jour & créneau horaire -->
  <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=intervenant&action=addBusySlot" style="margin-top:12px;padding:14px 16px;border-radius:14px;background:#f8f7f3;border:1px solid rgba(82, 133, 126,0.3);display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;align-items:end;">
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Intervenant à bloquer *</label>
      <select name="idintervenant" class="vx-select" style="width:100%;" required>
        <?php foreach ($intervenants as $ivOpt): ?>
          <option value="<?= (int)$ivOpt['idintervenant'] ?>"><?= htmlspecialchars($ivOpt['nom_complet']) ?> (<?= htmlspecialchars(IntervenantInterne::CATEGORIES[$ivOpt['categorie']] ?? '') ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Date occupée *</label>
      <input type="date" name="date_occupe" class="vx-select" style="width:100%;" required value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">De (heure début)</label>
      <input type="time" name="heure_debut" class="vx-select" style="width:100%;" value="07:00">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">À (heure fin)</label>
      <input type="time" name="heure_fin" class="vx-select" style="width:100%;" value="19:00">
    </div>
    <div>
      <label style="display:block;font-size:12px;font-weight:700;color:#233327;margin-bottom:4px;">Motif / Rendez-vous</label>
      <input type="text" name="motif" class="vx-select" style="width:100%;" placeholder="Ex : Transport médical">
    </div>
    <div>
      <button type="submit" class="vx-btn-sm" style="width:100%;background:#52857e;color:#fff;border:none;padding:10px 14px;">🔒 Marquer occupé ce jour</button>
    </div>
  </form>
</div>

<?php foreach (IntervenantInterne::CATEGORIES as $catKey => $catLabel):
  $list = $grouped[$catKey] ?? [];
  $availCount = count(array_filter($list, function($x) { return !empty($x['disponible']); }));
?>
  <div class="vx-card vx-table-card" style="margin-bottom:22px;">
    <div class="vx-table-head">
      <div>
        <h3 style="margin:0;"><?= htmlspecialchars($catLabel) ?></h3>
        <span class="vx-muted"><?= $availCount ?> disponible(s) sur <?= count($list) ?></span>
      </div>
    </div>
    <div class="vx-table-wrap">
      <table class="vx-table">
        <thead>
          <tr>
            <th>Nom complet</th>
            <th>Téléphone</th>
            <th>Véhicule / Spécialité</th>
            <th>Zone</th>
            <th>Disponibilité</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($list as $iv): $isDisp = !empty($iv['disponible']); ?>
            <tr>
              <td>
                <div class="vx-row-name"><?= htmlspecialchars($iv['nom_complet']) ?></div>
                <?php if (!empty($iv['notes'])): ?>
                  <div class="vx-row-sub"><?= htmlspecialchars($iv['notes']) ?></div>
                <?php endif; ?>
              </td>
              <td><b><?= htmlspecialchars($iv['telephone']) ?></b></td>
              <td><?= htmlspecialchars($iv['vehicule_ou_specialite']) ?></td>
              <td><?= htmlspecialchars($iv['zone']) ?></td>
              <td>
                <span class="vx-pill" style="background:<?= $isDisp ? '#ebf1ec' : '#FFF0F0' ?>;color:<?= $isDisp ? '#3e5844' : '#963B3B' ?>;">
                  <?= $isDisp ? '✓ Disponible' : '✕ Occupé' ?>
                </span>
                <?php $ivBusy = $busyMap[(int)$iv['idintervenant']] ?? []; ?>
                <?php if (!empty($ivBusy)): ?>
                  <div style="margin-top:6px;display:flex;flex-direction:column;gap:4px;">
                    <?php foreach ($ivBusy as $bs): ?>
                      <div style="display:flex;align-items:center;gap:6px;font-size:11px;background:#f6f4ee;color:#304e4a;padding:3px 7px;border-radius:6px;">
                        <span>🔒 <?= htmlspecialchars($bs['date_occupe']) ?> (<?= htmlspecialchars($bs['heure_debut']) ?>–<?= htmlspecialchars($bs['heure_fin']) ?>)<?= !empty($bs['motif']) ? ' · ' . htmlspecialchars($bs['motif']) : '' ?></span>
                        <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=intervenant&action=removeBusySlot&id=<?= (int)$bs['idindispo'] ?>" style="margin:0;">
                          <button type="submit" title="Libérer ce créneau" style="border:none;background:transparent;color:#963B3B;cursor:pointer;font-weight:700;padding:0 2px;">✕</button>
                        </form>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </td>
              <td>
                <div class="actions">
                  <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=intervenant&action=toggle&id=<?= (int)$iv['idintervenant'] ?>">
                    <button type="submit" class="vx-btn-sm vx-btn-outline"><?= $isDisp ? 'Marquer occupé' : 'Marquer dispo' ?></button>
                  </form>
                  <form method="post" action="<?= BASE_URL ?>/views/BackOffice/assistance.php?entity=intervenant&action=delete&id=<?= (int)$iv['idintervenant'] ?>" onsubmit="return confirm('Supprimer cet intervenant ?')">
                    <button type="submit" class="vx-btn-sm vx-btn-danger">Supprimer</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$list): ?>
            <tr><td colspan="6" class="empty">Aucun intervenant enregistré dans cette catégorie.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
