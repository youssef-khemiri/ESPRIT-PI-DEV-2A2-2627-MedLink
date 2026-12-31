<?php require __DIR__.'/../../Shared/header.php';
$mapJsVer = @filemtime(__DIR__ . '/../../assets/js/tunisia-map.js') ?: 1;
$curPrio = $demande['priorite'] ?? (in_array($_GET['prio'] ?? '', ['Faible', 'Moyen', 'Élevé'], true) ? $_GET['prio'] : 'Faible');
$typesConfig = DemandeAssistance::typesConfig();
$allowedTypes = array_keys($typesConfig);
$curType = $demande['type_assistance'] ?? (in_array($_GET['type'] ?? '', $allowedTypes, true) ? $_GET['type'] : $allowedTypes[0]);
$curDesc = $demande['description'] ?? trim((string)($_GET['desc'] ?? ''));
$curPatient = (int)($demande['idpatient'] ?? 0);
$curDetails = DemandeAssistance::decodeDetails($demande['details_json'] ?? null);
?>
  <div class="module-title">
  <div>
    <span class="eyebrow"><?= htmlspecialchars(__('nav_assistance_group')) ?></span>
    <h1><?= htmlspecialchars($demande ? __('dem_form_edit_title') : __('dem_form_create_title')) ?></h1>
    <p><?= htmlspecialchars(__('dem_form_sub')) ?></p>
  </div>
  <button type="button" class="module-btn module-btn-light" onclick="document.getElementById('medicare-chat-toggle')?.click()"><?= htmlspecialchars(__('dem_guide_btn')) ?></button>
</div>

<?php if (!$patients): ?>
  <div class="module-notice">
    <?= htmlspecialchars(__('dem_form_need_patient')) ?> <a href="<?= BASE_URL ?>/views/FrontOffice/assistance.php?entity=patient&action=create"><?= htmlspecialchars(__('card_patient_btn')) ?></a>
  </div>
<?php else: ?>
  <form method="post" enctype="multipart/form-data" class="aesthetic-form">
    <div class="form-hero">
      <div class="form-hero-ico">✚</div>
      <div>
        <h2><?= htmlspecialchars(__('dem_hero_title')) ?></h2>
        <p><?= htmlspecialchars(__('dem_hero_sub')) ?></p>
      </div>
    </div>

    <section class="form-section">
      <h3 class="form-section-title"><span class="step">1</span> <?= htmlspecialchars(__('dem_step_1')) ?></h3>
      <div class="patient-picker">
        <?php foreach ($patients as $i => $p):
          $ini = mb_strtoupper(mb_substr($p['prenom'],0,1,'UTF-8').mb_substr($p['nom'],0,1,'UTF-8'),'UTF-8');
          $checked = $curPatient ? ($curPatient === (int)$p['idpatient']) : ($i === 0);
        ?>
          <label class="patient-pick">
            <input type="radio" name="idpatient" value="<?= (int)$p['idpatient'] ?>" required <?= $checked ? 'checked' : '' ?>>
            <?php if (!empty($p['photo'])): ?>
              <img class="pt-avatar" src="<?= BASE_URL ?>/module_assistance/uploads/patients/<?= rawurlencode($p['photo']) ?>" alt="">
            <?php else: ?>
              <span class="pt-avatar"><?= htmlspecialchars($ini) ?></span>
            <?php endif; ?>
            <span><strong><?= htmlspecialchars($p['prenom'].' '.$p['nom']) ?></strong><small>📞 <?= htmlspecialchars($p['tel']) ?></small></span>
          </label>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="form-section">
      <h3 class="form-section-title"><span class="step">2</span> <?= htmlspecialchars(__('dem_step_2')) ?></h3>
      <div class="type-tiles">
        <?php foreach ($typesConfig as $t => $cfg): ?>
          <label class="type-tile">
            <input type="radio" name="type_assistance" value="<?= htmlspecialchars($t) ?>" required <?= $curType === $t ? 'checked' : '' ?>>
            <span class="t-ico"><?= $cfg['icon'] ?></span><span><?= htmlspecialchars(__v($t)) ?></span>
          </label>
        <?php endforeach; ?>
      </div>

      <div id="dynamic-type-fields" style="margin-top:20px;">
        <?php foreach ($typesConfig as $t => $cfg):
          $isActiveType = ($curType === $t);
        ?>
          <div class="dynamic-type-panel" data-type="<?= htmlspecialchars($t) ?>" data-map-label="<?= htmlspecialchars($cfg['map_label'] ?? 'Localisation') ?>" <?= $isActiveType ? '' : 'hidden' ?> style="padding:18px;border-radius:14px;background:#f3f2eb;border:1px solid rgba(35, 51, 39,0.12);">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px;font-weight:700;color:#233327;font-size:15px;">
              <span><?= $cfg['icon'] ?></span>
              <span>Champs spécifiques — <?= htmlspecialchars(__v($t)) ?></span>
            </div>
            <div class="form-grid">
              <?php foreach ($cfg['fields'] as $f):
                $fk = $f['key'];
                $fVal = $isActiveType ? ($curDetails[$fk] ?? '') : '';
                if ($f['type'] === 'map' && $fVal === '' && !empty($demande['localisation'])) {
                    $fVal = $demande['localisation'];
                }
                $reqAttr = !empty($f['required']) ? 'data-required="1"' : '';
                $disAttr = $isActiveType ? '' : 'disabled';
                $isWide = in_array($f['type'], ['textarea', 'file', 'map', 'pharmacy_map'], true);
              ?>
                <div class="field <?= $isWide ? 'wide' : '' ?>">
                  <span class="field-label"><?= htmlspecialchars($f['label']) ?><?php if (!empty($f['required'])): ?> <em>*</em><?php endif; ?></span>
                  <?php if ($f['type'] === 'select' || $f['type'] === 'yesno'):
                    $opts = $f['type'] === 'yesno' ? ['Oui', 'Non'] : $f['options'];
                  ?>
                    <div class="cselect-wrap" data-title="<?= htmlspecialchars($f['label']) ?>">
                      <input type="hidden" class="cselect-value" name="details[<?= htmlspecialchars($fk) ?>]" value="<?= htmlspecialchars($fVal) ?>" <?= $reqAttr ?> <?= $disAttr ?>>
                      <button type="button" class="cselect-trigger" <?= $disAttr ?>>
                        <span class="cselect-text"><?= $fVal !== '' ? htmlspecialchars($fVal) : '-- Sélectionner --' ?></span>
                        <span class="cselect-chev">⌄</span>
                      </button>
                      <div class="cselect-popover" hidden>
                        <div class="cselect-head">
                          <span class="cselect-head-title"><?= htmlspecialchars($f['label']) ?></span>
                          <span class="cselect-head-ico" aria-hidden="true">📅</span>
                        </div>
                        <div class="cselect-list">
                          <?php foreach ($opts as $opt): ?>
                            <button type="button" class="cselect-opt <?= $fVal === $opt ? 'is-selected' : '' ?>" data-val="<?= htmlspecialchars($opt) ?>">
                              <span class="cselect-opt-lbl">• <?= htmlspecialchars($opt) ?></span>
                              <span class="cselect-opt-dot"></span>
                            </button>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    </div>
                  <?php elseif ($f['type'] === 'time'):
                    $initTime = $fVal !== '' ? $fVal : '';
                  ?>
                    <div class="ctime-wrap">
                      <input type="hidden" class="ctime-value" name="details[<?= htmlspecialchars($fk) ?>]" value="<?= htmlspecialchars($initTime) ?>" <?= $reqAttr ?> <?= $disAttr ?>>
                      <button type="button" class="ctime-trigger" <?= $disAttr ?>>
                        <span class="ctime-trigger-text"><?= $initTime !== '' ? htmlspecialchars($initTime) : 'Choisir un horaire' ?></span>
                        <span class="cselect-chev">⌄</span>
                      </button>
                      <div class="ctime-popover" hidden>
                        <div class="cselect-head">
                          <span class="cselect-head-title">Choisir un horaire</span>
                          <span class="cselect-head-ico" aria-hidden="true">🕒</span>
                        </div>
                        <div class="clock-face" role="group" aria-label="Horloge">
                          <div class="clock-ticks"></div>
                          <div class="clock-hand-min"></div>
                          <div class="clock-hand-hour"></div>
                          <div class="clock-center-dot"></div>
                          <?php for ($h = 1; $h <= 12; $h++): ?>
                            <button type="button" class="clock-num" data-hour="<?= $h ?>"><?= $h ?></button>
                          <?php endfor; ?>
                        </div>
                        <div class="clock-sub-controls">
                          <div class="clock-mins">
                            <?php foreach ([0, 15, 30, 45] as $mOpt): ?>
                              <button type="button" class="clock-pill clock-min-btn" data-min="<?= $mOpt ?>"><?= str_pad((string)$mOpt, 2, '0', STR_PAD_LEFT) ?></button>
                            <?php endforeach; ?>
                          </div>
                          <div class="clock-ampm">
                            <button type="button" class="clock-pill clock-ampm-btn is-active" data-ampm="am">AM</button>
                            <button type="button" class="clock-pill clock-ampm-btn" data-ampm="pm">PM</button>
                          </div>
                        </div>
                        <button type="button" class="cselect-confirm ctime-save">Confirmer</button>
                      </div>
                    </div>
                  <?php elseif ($f['type'] === 'pharmacy_map'): ?>
                    <div class="pharmacy-map-picker">
                      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                        <input type="text" id="pharmacy-name-input" name="details[<?= htmlspecialchars($fk) ?>]" value="<?= htmlspecialchars($fVal) ?>" <?= !empty($f['required']) ? 'required' : '' ?> <?= $disAttr ?> placeholder="Cliquez sur une pharmacie ci-dessous ou sur la carte..." style="flex:1;min-width:220px;">
                        <input type="text" id="pharmacy-filter-input" placeholder="🔍 Filtrer par ville ou nom..." style="min-width:200px;border:1.5px solid #E3E7E8;border-radius:10px;padding:9px 12px;background:#FFFFFF;font-size:13px;">
                      </div>
                      <div id="pharmacy-quick-list" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(195px,1fr));gap:8px;max-height:165px;overflow-y:auto;padding:4px 2px 8px;margin-bottom:8px;"></div>
                      <div id="pharmacy-tunisia-map" style="height:260px;border-radius:14px;border:1.5px solid rgba(35, 51, 39,0.14);background:#e9eeea;z-index:1;"></div>
                      <small class="hint" id="pharmacy-map-hint">Cliquez simplement sur une pharmacie dans la liste ou sur un marqueur vert 💊 sur la carte.</small>
                    </div>
                  <?php elseif ($f['type'] === 'map'): ?>
                    <div class="map-sync-row" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                      <input type="text" class="map-sync-input" data-map-field-label="<?= htmlspecialchars($f['label']) ?>" name="details[<?= htmlspecialchars($fk) ?>]" value="<?= htmlspecialchars($fVal) ?>" <?= !empty($f['required']) ? 'required' : '' ?> <?= $disAttr ?> placeholder="<?= htmlspecialchars($f['placeholder'] ?? '') ?>" style="flex:1;min-width:220px;">
                      <button type="button" class="module-btn module-btn-light map-jump-btn" style="padding:10px 14px;white-space:nowrap;">📍 Choisir sur la carte</button>
                    </div>
                  <?php elseif ($f['type'] === 'textarea'): ?>
                    <textarea name="details[<?= htmlspecialchars($fk) ?>]" rows="3" <?= !empty($f['required']) ? 'required' : '' ?> <?= $disAttr ?> placeholder="<?= htmlspecialchars($f['placeholder'] ?? '') ?>"><?= htmlspecialchars($fVal) ?></textarea>
                  <?php elseif ($f['type'] === 'file'): ?>
                    <input type="file" name="details_file_<?= htmlspecialchars($fk) ?>" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" <?= $disAttr ?>>
                    <small class="hint">Formats acceptés : PDF, JPG, PNG, WEBP, DOC, DOCX (max 5 Mo)</small>
                    <?php if ($fVal !== ''): ?>
                      <small class="hint">Fichier actuel : <a href="<?= BASE_URL ?>/module_assistance/uploads/demandes/<?= rawurlencode($fVal) ?>" target="_blank" style="color:#52857e;font-weight:700;"><?= htmlspecialchars(__('dem_view_doc')) ?></a></small>
                    <?php endif; ?>
                  <?php else: ?>
                    <input type="<?= htmlspecialchars($f['type']) ?>" name="details[<?= htmlspecialchars($fk) ?>]" value="<?= htmlspecialchars($fVal) ?>" <?= !empty($f['required']) ? 'required' : '' ?> <?= $disAttr ?> <?= isset($f['min']) ? 'min="' . (int)$f['min'] . '"' : '' ?> <?= isset($f['max']) ? 'max="' . (int)$f['max'] . '"' : '' ?> placeholder="<?= htmlspecialchars($f['placeholder'] ?? '') ?>">
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div id="step-map-section" style="margin-top:16px;padding:18px;border-radius:14px;background:#FFFFFF;border:1.5px solid rgba(35, 51, 39,0.12);">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;font-weight:700;color:#233327;font-size:15px;">
          <span>📍</span>
          <span id="step-map-title"><?= htmlspecialchars(__('dem_step_4')) ?></span>
        </div>
        <input type="hidden" name="lat" id="lat_input" value="<?= htmlspecialchars((string)($demande['lat'] ?? '')) ?>">
        <input type="hidden" name="lon" id="lon_input" value="<?= htmlspecialchars((string)($demande['lon'] ?? '')) ?>">
        <div class="map-search">
          <input id="address" name="localisation" required placeholder="<?= htmlspecialchars(__('map_search_ph')) ?>" value="<?= htmlspecialchars($demande['localisation'] ?? '') ?>" style="border:1.5px solid #E3E7E8;border-radius:12px;padding:13px 14px;background:#fbfbf9;">
          <button class="module-btn module-btn-coral" type="button" id="searchMap"><?= htmlspecialchars(__('btn_search')) ?></button>
          <button class="module-btn module-btn-light" type="button" id="locate"><?= htmlspecialchars(__('btn_my_pos')) ?></button>
        </div>
        <div id="map"></div>
        <small class="hint" id="demande-coords-hint"><?= htmlspecialchars(__('map_hint')) ?></small>
      </div>
    </section>

    <section class="form-section">
      <h3 class="form-section-title"><span class="step">3</span> <?= htmlspecialchars(__('dem_step_3')) ?></h3>
      <div class="form-grid">
        <label class="field has-ico"><span class="field-label"><?= htmlspecialchars(__('dem_date_lbl')) ?> <em>*</em></span><span class="ico">📅</span>
          <input type="date" name="date_demande" required value="<?= htmlspecialchars($demande['date_demande'] ?? date('Y-m-d')) ?>"></label>

        <div class="field">
          <span class="field-label"><?= htmlspecialchars(__('dem_prio_lbl')) ?> <em>*</em></span>
          <div class="prio-cards">
            <label class="prio-card faible"><input type="radio" name="priorite" value="Faible" <?= $curPrio === 'Faible' ? 'checked' : '' ?>><span class="dot"></span><?= htmlspecialchars(__v('Faible')) ?></label>
            <label class="prio-card moyen"><input type="radio" name="priorite" value="Moyen" <?= $curPrio === 'Moyen' ? 'checked' : '' ?>><span class="dot"></span><?= htmlspecialchars(__v('Moyen')) ?></label>
            <label class="prio-card eleve"><input type="radio" name="priorite" value="Élevé" <?= $curPrio === 'Élevé' ? 'checked' : '' ?>><span class="dot"></span><?= htmlspecialchars(__v('Élevé')) ?></label>
          </div>
        </div>

        <label class="field wide"><span class="field-label"><?= htmlspecialchars(__('dem_desc_lbl')) ?> <em>*</em></span>
          <textarea name="description" rows="4" required placeholder="<?= htmlspecialchars(__('dem_desc_ph')) ?>"><?= htmlspecialchars($curDesc) ?></textarea></label>
      </div>
    </section>

    <div class="form-actions">
      <a class="module-btn module-btn-light" href="<?= BASE_URL ?>/views/FrontOffice/assistance.php?entity=demande"><?= htmlspecialchars(__('btn_cancel')) ?></a>
      <button class="module-btn module-btn-coral" type="submit"><?= htmlspecialchars(__('btn_submit_demande')) ?></button>
    </div>
  </form>
<?php endif; ?>

<style>
  .cselect-wrap, .ctime-wrap { position: relative; }
  .cselect-trigger, .ctime-trigger {
    width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 10px;
    padding: 13px 16px; border: 1.5px solid #E3E7E8; border-radius: 14px; background: #FFFFFF;
    font-size: 14.5px; color: #233327; cursor: pointer; text-align: left; font-family: inherit;
    transition: border-color .15s, box-shadow .15s;
  }
  .cselect-trigger:hover, .ctime-trigger:hover { border-color: #52857e; }
  .cselect-chev { font-size: 16px; color: #526163; line-height: 1; }
  .cselect-popover, .ctime-popover {
    position: fixed; left: 50%; top: 50%; transform: translate(-50%, -50%); z-index: 9999;
    background: #FFFFFF; border-radius: 24px; padding: 24px 22px 22px;
    box-shadow: 0 24px 60px rgba(27, 38, 30, 0.22), 0 0 0 100vmax rgba(27, 38, 30, 0.42);
    border: 1px solid rgba(35, 51, 39, 0.11);
    width: calc(100% - 32px); max-width: 350px;
    font-family: 'Geist', system-ui, sans-serif; color: #233327;
  }
  .cselect-head { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 16px; gap: 12px; }
  .cselect-head-title {
    font-family: 'Instrument Serif', Georgia, serif; font-size: 22px; font-weight: 800;
    color: #233327; line-height: 1.15;
  }
  .cselect-head-ico {
    position: relative; width: 52px; height: 50px; border-radius: 12px; background: #52857e; color: #FFFFFF;
    display: inline-flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;
    box-shadow: 0 8px 18px rgba(82, 133, 126, 0.35); margin-top: 2px;
  }
  .cselect-head-ico::before, .cselect-head-ico::after {
    content: ''; position: absolute; top: -5px; width: 7px; height: 10px; border-radius: 4px; background: #46726c;
  }
  .cselect-head-ico::before { left: 11px; }
  .cselect-head-ico::after { right: 11px; }
  .cselect-list { display: flex; flex-direction: column; max-height: 270px; overflow-y: auto; margin-bottom: 4px; }
  .cselect-opt {
    display: flex; align-items: center; justify-content: space-between; width: 100%;
    padding: 11px 14px; border: none; border-bottom: 1px solid rgba(35, 51, 39, 0.08); background: transparent;
    font-size: 13.5px; color: #233327; cursor: pointer; text-align: left; border-radius: 12px; font-family: inherit;
    transition: background .15s;
  }
  .cselect-opt:last-child { border-bottom: none; }
  .cselect-opt:hover { background: #f9f8f5; }
  .cselect-opt.is-selected { background: #f3f2eb; font-weight: 700; color: #233327; }
  .cselect-opt-dot { width: 8px; height: 8px; border-radius: 50%; background: transparent; flex-shrink: 0; }
  .cselect-opt.is-selected .cselect-opt-dot { background: #52857e; }
  .cselect-confirm {
    width: 100%; padding: 12px 16px; border: none; border-radius: 14px;
    background: #52857e; color: #FFFFFF; font-weight: 700; font-size: 14.5px; cursor: pointer; font-family: inherit;
    box-shadow: 0 8px 18px rgba(82, 133, 126, 0.3); transition: background .15s;
  }
  .cselect-confirm:hover { background: #46726c; }

  .ctime-popover { max-width: 350px; }
  .clock-face {
    position: relative; width: 214px; height: 214px; margin: 10px auto 14px;
    border-radius: 50%; background: #f3f2eb; border: 1px solid rgba(35, 51, 39, 0.11);
  }
  .clock-ticks {
    position: absolute; inset: 5px; border-radius: 50%;
    border: 2px dashed rgba(35, 51, 39, 0.16); pointer-events: none;
  }
  .clock-center-dot {
    position: absolute; left: 50%; top: 50%; width: 8px; height: 8px;
    border-radius: 50%; background: #52857e; transform: translate(-50%, -50%); z-index: 4;
  }
  .clock-hand-hour {
    position: absolute; left: 50%; top: 50%; width: 3px; height: 62px;
    background: #52857e; border-radius: 999px; transform-origin: 50% 100%;
    transform: translate(-50%, -100%) rotate(0deg); z-index: 2; transition: transform .2s ease;
  }
  .clock-hand-min {
    position: absolute; left: 50%; top: 50%; width: 2px; height: 78px;
    background: rgba(82, 133, 126, 0.45); border-radius: 999px; transform-origin: 50% 100%;
    transform: translate(-50%, -100%) rotate(0deg); z-index: 1; transition: transform .2s ease;
  }
  .clock-num {
    position: absolute; left: 50%; top: 50%; width: 30px; height: 30px;
    margin: -15px 0 0 -15px; border-radius: 50%; border: none; background: transparent;
    font-size: 13px; font-weight: 700; color: #233327; cursor: pointer; z-index: 3;
    display: flex; align-items: center; justify-content: center; font-family: inherit;
    transition: background .15s, color .15s;
  }
  .clock-num:hover { background: rgba(82, 133, 126, 0.18); }
  .clock-num.is-active { background: #52857e; color: #FFFFFF; font-weight: 700; }
  .clock-sub-controls {
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
    margin-bottom: 14px; flex-wrap: wrap;
  }
  .clock-mins, .clock-ampm { display: flex; gap: 4px; }
  .clock-pill {
    padding: 6px 10px; border-radius: 10px; border: 1px solid rgba(35, 51, 39, 0.12); background: #f3f2eb;
    font-size: 12px; font-weight: 700; color: #233327; cursor: pointer; font-family: inherit;
  }
  .clock-pill.is-active { background: #52857e; border-color: #52857e; color: #FFFFFF; }
</style>

<script src="<?= BASE_URL ?>/module_assistance/Views/assets/js/tunisia-map.js?v=<?= $mapJsVer ?>"></script>
<script>
(function () {
  const typeRadios = document.querySelectorAll('input[name="type_assistance"]');
  const panels = document.querySelectorAll('#dynamic-type-fields .dynamic-type-panel');
  const stepMapTitle = document.getElementById('step-map-title');
  const mainAddress = document.getElementById('address');
  const mapSection = document.getElementById('step-map-section');

  let activeMapInput = null;

  function setActiveMapInput(inp) {
    if (!inp || inp.disabled) return;
    activeMapInput = inp;
    document.querySelectorAll('.map-sync-input').forEach((el) => {
      el.style.borderColor = (el === inp) ? '#52857e' : '';
    });
    if (stepMapTitle) {
      stepMapTitle.textContent = inp.getAttribute('data-map-field-label') || 'Localisation';
    }
    if (mainAddress) {
      mainAddress.value = inp.value;
    }
  }

  function syncDynamicFields() {
    const checked = document.querySelector('input[name="type_assistance"]:checked');
    const selectedType = checked ? checked.value : '';
    panels.forEach((panel) => {
      const isMatch = panel.getAttribute('data-type') === selectedType;
      panel.hidden = !isMatch;
      panel.querySelectorAll('input, select, textarea, button').forEach((el) => {
        el.disabled = !isMatch;
      });
      if (isMatch) {
        const firstMapInput = panel.querySelector('.map-sync-input');
        if (firstMapInput) {
          if (!firstMapInput.value && mainAddress && mainAddress.value) {
            firstMapInput.value = mainAddress.value;
          }
          setActiveMapInput(firstMapInput);
        } else if (stepMapTitle) {
          stepMapTitle.textContent = panel.getAttribute('data-map-label') || 'Localisation';
        }
      }
    });
  }

  typeRadios.forEach((radio) => {
    radio.addEventListener('change', syncDynamicFields);
  });
  syncDynamicFields();

  // Sync bidirectionnel entre champ adresse actif (départ, destination, intervention...) et la carte (#address)
  document.querySelectorAll('.map-sync-input').forEach((inp) => {
    inp.addEventListener('focus', () => setActiveMapInput(inp));
    inp.addEventListener('input', () => {
      setActiveMapInput(inp);
      if (!inp.disabled && mainAddress) {
        mainAddress.value = inp.value;
      }
    });
  });
  if (mainAddress) {
    const syncFromMap = () => {
      const target = (activeMapInput && !activeMapInput.disabled)
        ? activeMapInput
        : document.querySelector('.dynamic-type-panel:not([hidden]) .map-sync-input');
      if (target) target.value = mainAddress.value;
    };
    mainAddress.addEventListener('input', syncFromMap);
    mainAddress.addEventListener('change', syncFromMap);
    const mapEl = document.getElementById('map');
    if (mapEl) {
      mapEl.addEventListener('click', () => setTimeout(syncFromMap, 400));
    }
  }
  document.querySelectorAll('.map-jump-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const row = btn.closest('.map-sync-row');
      const inp = row ? row.querySelector('.map-sync-input') : null;
      if (inp) setActiveMapInput(inp);
      if (mapSection) {
        mapSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => mainAddress && mainAddress.focus(), 350);
      }
    });
  });

  // Fermer tous les popovers au clic extérieur
  function closeAllPopovers(except) {
    document.querySelectorAll('.cselect-popover, .ctime-popover').forEach((pop) => {
      if (pop !== except) pop.hidden = true;
    });
  }
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.cselect-wrap') && !e.target.closest('.ctime-wrap')) {
      closeAllPopovers(null);
    }
  });

  // Listes déroulantes personnalisées : sélection immédiate au clic (sans bouton Confirmer)
  document.querySelectorAll('.cselect-wrap').forEach((wrap) => {
    const hiddenInput = wrap.querySelector('.cselect-value');
    const trigger = wrap.querySelector('.cselect-trigger');
    const triggerText = wrap.querySelector('.cselect-text');
    const popover = wrap.querySelector('.cselect-popover');
    const opts = wrap.querySelectorAll('.cselect-opt');

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = popover.hidden;
      closeAllPopovers(popover);
      popover.hidden = !willOpen;
    });

    opts.forEach((opt) => {
      opt.addEventListener('click', () => {
        const val = opt.getAttribute('data-val') || '';
        opts.forEach((o) => o.classList.remove('is-selected'));
        opt.classList.add('is-selected');
        hiddenInput.value = val;
        triggerText.textContent = val;
        popover.hidden = true;
      });
    });
  });

  // Sélecteur d'horaire analogique (style horloge photo 2)
  document.querySelectorAll('.ctime-wrap').forEach((wrap) => {
    const hiddenInput = wrap.querySelector('.ctime-value');
    const trigger = wrap.querySelector('.ctime-trigger');
    const triggerText = wrap.querySelector('.ctime-trigger-text');
    const popover = wrap.querySelector('.ctime-popover');
    const hourHand = wrap.querySelector('.clock-hand-hour');
    const minHand = wrap.querySelector('.clock-hand-min');
    const numBtns = wrap.querySelectorAll('.clock-num');
    const minBtns = wrap.querySelectorAll('.clock-min-btn');
    const ampmBtns = wrap.querySelectorAll('.clock-ampm-btn');
    const saveBtn = wrap.querySelector('.ctime-save');

    let hour = 8;
    let minute = 0;
    let ampm = 'am';

    if (hiddenInput.value && /^\d{1,2}:\d{2}$/.test(hiddenInput.value)) {
      const parts = hiddenInput.value.split(':');
      const h24 = parseInt(parts[0], 10);
      minute = parseInt(parts[1], 10);
      ampm = h24 >= 12 ? 'pm' : 'am';
      hour = h24 % 12;
      if (hour === 0) hour = 12;
    }

    // Positionner les 12 chiffres autour du cadran
    const radius = 82;
    numBtns.forEach((btn) => {
      const hVal = parseInt(btn.getAttribute('data-hour'), 10);
      const angleRad = ((hVal * 30) - 90) * (Math.PI / 180);
      const x = Math.cos(angleRad) * radius;
      const y = Math.sin(angleRad) * radius;
      btn.style.transform = `translate(${x.toFixed(1)}px, ${y.toFixed(1)}px)`;
    });

    function renderClock() {
      const hDeg = (hour % 12) * 30;
      const mDeg = minute * 6;
      hourHand.style.transform = `translate(-50%, -100%) rotate(${hDeg}deg)`;
      minHand.style.transform = `translate(-50%, -100%) rotate(${mDeg}deg)`;
      numBtns.forEach((b) => b.classList.toggle('is-active', parseInt(b.getAttribute('data-hour'), 10) === hour));
      minBtns.forEach((b) => b.classList.toggle('is-active', parseInt(b.getAttribute('data-min'), 10) === minute));
      ampmBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-ampm') === ampm));
    }
    renderClock();

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = popover.hidden;
      closeAllPopovers(popover);
      popover.hidden = !willOpen;
    });

    numBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        hour = parseInt(btn.getAttribute('data-hour'), 10);
        renderClock();
      });
    });

    minBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        minute = parseInt(btn.getAttribute('data-min'), 10);
        renderClock();
      });
    });

    ampmBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        ampm = btn.getAttribute('data-ampm') || 'am';
        renderClock();
      });
    });

    saveBtn.addEventListener('click', () => {
      let h24 = hour % 12;
      if (ampm === 'pm') h24 += 12;
      const formatted24 = String(h24).padStart(2, '0') + ':' + String(minute).padStart(2, '0');
      hiddenInput.value = formatted24;
      triggerText.textContent = formatted24;
      popover.hidden = true;
    });
  });

  // Validation des champs personnalisés obligatoires à la soumission
  const form = document.querySelector('form.aesthetic-form');
  if (form) {
    form.addEventListener('submit', (e) => {
      const activePanel = document.querySelector('.dynamic-type-panel:not([hidden])');
      if (!activePanel) return;
      const reqHidden = activePanel.querySelectorAll('input[data-required="1"]:not(:disabled)');
      for (const inp of reqHidden) {
        if (!inp.value.trim()) {
          e.preventDefault();
          const wrap = inp.closest('.cselect-wrap, .ctime-wrap');
          if (wrap) {
            wrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const pop = wrap.querySelector('.cselect-popover, .ctime-popover');
            closeAllPopovers(pop);
            if (pop) pop.hidden = false;
          }
          return;
        }
      }
    });
  }
})();

if (typeof initMedlinkMap === 'function') {
  initMedlinkMap({
    mapId: 'map', addressId: 'address', latId: 'lat_input', lonId: 'lon_input',
    searchBtnId: 'searchMap', locateBtnId: 'locate', hintId: 'demande-coords-hint',
    geocodeUrl: <?= json_encode(BASE_URL . '/views/FrontOffice/assistance.php?entity=demande&action=geocode') ?>
  });
}

// Carte et liste simple des pharmacies de Tunisie (pour Livraison de médicaments)
(function () {
  const mapBox = document.getElementById('pharmacy-tunisia-map');
  const listBox = document.getElementById('pharmacy-quick-list');
  const nameInput = document.getElementById('pharmacy-name-input');
  const filterInput = document.getElementById('pharmacy-filter-input');
  const hintEl = document.getElementById('pharmacy-map-hint');
  if (!mapBox || !nameInput || typeof L === 'undefined') return;

  const PHARMACIES = [
    { name: 'Pharmacie Centrale de Tunis', city: 'Tunis', lat: 36.7992, lon: 10.1802 },
    { name: 'Pharmacie Avenue Habib Bourguiba', city: 'Tunis', lat: 36.8005, lon: 10.1860 },
    { name: 'Pharmacie Lafayette', city: 'Tunis', lat: 36.8108, lon: 10.1782 },
    { name: 'Pharmacie El Manar 1', city: 'Tunis', lat: 36.8390, lon: 10.1510 },
    { name: 'Pharmacie El Menzah 6', city: 'Ariana', lat: 36.8495, lon: 10.1695 },
    { name: 'Pharmacie Ennasr 2', city: 'Ariana', lat: 36.8578, lon: 10.1605 },
    { name: 'Pharmacie Ariana Centre', city: 'Ariana', lat: 36.8625, lon: 10.1956 },
    { name: 'Pharmacie La Marsa', city: 'La Marsa', lat: 36.8788, lon: 10.3245 },
    { name: 'Pharmacie Ben Arous', city: 'Ben Arous', lat: 36.7538, lon: 10.2195 },
    { name: 'Pharmacie La Manouba', city: 'Manouba', lat: 36.8086, lon: 10.0978 },
    { name: 'Pharmacie Nabeul Centre', city: 'Nabeul', lat: 36.4565, lon: 10.7379 },
    { name: 'Pharmacie Hammamet', city: 'Hammamet', lat: 36.4012, lon: 10.6169 },
    { name: 'Pharmacie Bizerte Centre', city: 'Bizerte', lat: 37.2748, lon: 9.8742 },
    { name: 'Pharmacie Béja', city: 'Béja', lat: 36.7259, lon: 9.1820 },
    { name: 'Pharmacie Jendouba', city: 'Jendouba', lat: 36.5015, lon: 8.7806 },
    { name: 'Pharmacie Le Kef', city: 'Le Kef', lat: 36.1745, lon: 8.7052 },
    { name: 'Pharmacie Siliana', city: 'Siliana', lat: 36.0852, lon: 9.3712 },
    { name: 'Pharmacie Zaghouan', city: 'Zaghouan', lat: 36.4032, lon: 10.1432 },
    { name: 'Pharmacie Sousse Centre', city: 'Sousse', lat: 35.8260, lon: 10.6375 },
    { name: 'Pharmacie Hammam Sousse', city: 'Sousse', lat: 35.8595, lon: 10.6012 },
    { name: 'Pharmacie Monastir', city: 'Monastir', lat: 35.7646, lon: 10.8118 },
    { name: 'Pharmacie Mahdia', city: 'Mahdia', lat: 35.5050, lon: 11.0626 },
    { name: 'Pharmacie Kairouan', city: 'Kairouan', lat: 35.6785, lon: 10.0967 },
    { name: 'Pharmacie Sfax Médina', city: 'Sfax', lat: 34.7410, lon: 10.7608 },
    { name: 'Pharmacie Route de Tunis Sfax', city: 'Sfax', lat: 34.7565, lon: 10.7520 },
    { name: 'Pharmacie Kasserine', city: 'Kasserine', lat: 35.1679, lon: 8.8369 },
    { name: 'Pharmacie Sidi Bouzid', city: 'Sidi Bouzid', lat: 35.0385, lon: 9.4852 },
    { name: 'Pharmacie Gabès', city: 'Gabès', lat: 33.8819, lon: 10.0986 },
    { name: 'Pharmacie Médenine', city: 'Médenine', lat: 33.3552, lon: 10.5059 },
    { name: 'Pharmacie Houmt Souk Djerba', city: 'Djerba', lat: 33.8758, lon: 10.8575 },
    { name: 'Pharmacie Tataouine', city: 'Tataouine', lat: 32.9301, lon: 10.4521 },
    { name: 'Pharmacie Gafsa', city: 'Gafsa', lat: 34.4254, lon: 8.7846 },
    { name: 'Pharmacie Tozeur', city: 'Tozeur', lat: 33.9201, lon: 8.1339 },
    { name: 'Pharmacie Kébili', city: 'Kébili', lat: 33.7048, lon: 8.9694 }
  ];

  let pMap = null;
  let layerGroup = null;

  function ensureMap() {
    if (pMap) {
      pMap.invalidateSize();
      return;
    }
    pMap = L.map(mapBox).setView([35.6, 9.9], 7);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
      maxZoom: 19,
      attribution: '© Esri, OpenStreetMap'
    }).addTo(pMap);
    layerGroup = L.layerGroup().addTo(pMap);
    renderAll(PHARMACIES);
    setTimeout(() => pMap.invalidateSize(), 200);
  }

  function selectPharmacy(p) {
    const label = `${p.name} (${p.city})`;
    nameInput.value = label;
    if (hintEl) hintEl.textContent = '✓ Pharmacie sélectionnée : ' + label;
    if (pMap) pMap.setView([p.lat, p.lon], 13);
    if (listBox) {
      listBox.querySelectorAll('.ph-card-btn').forEach((b) => {
        b.style.borderColor = (b.getAttribute('data-label') === label) ? '#3e5844' : 'rgba(35, 51, 39,0.14)';
        b.style.background = (b.getAttribute('data-label') === label) ? '#ebf1ec' : '#FFFFFF';
      });
    }
  }

  function renderAll(list) {
    if (layerGroup) {
      layerGroup.clearLayers();
      list.forEach((p) => {
        const m = L.circleMarker([p.lat, p.lon], {
          radius: 8, color: '#FFFFFF', weight: 2, fillColor: '#3e5844', fillOpacity: 0.95
        }).addTo(layerGroup);
        m.bindPopup(`<strong>💊 ${p.name}</strong><br>${p.city}`);
        m.on('click', () => selectPharmacy(p));
      });
    }
    if (listBox) {
      listBox.innerHTML = '';
      list.forEach((p) => {
        const label = `${p.name} (${p.city})`;
        const isSel = nameInput.value === label;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ph-card-btn';
        btn.setAttribute('data-label', label);
        btn.style.cssText = `text-align:left;padding:8px 10px;border-radius:10px;border:1.5px solid ${isSel ? '#3e5844' : 'rgba(35, 51, 39,0.14)'};background:${isSel ? '#ebf1ec' : '#FFFFFF'};cursor:pointer;font-family:inherit;`;
        btn.innerHTML = `<div style="font-size:12.5px;font-weight:700;color:#233327;">💊 ${p.name}</div><div style="font-size:11px;color:#526163;">📍 ${p.city}</div>`;
        btn.addEventListener('click', () => selectPharmacy(p));
        listBox.appendChild(btn);
      });
    }
  }

  if (filterInput) {
    filterInput.addEventListener('input', () => {
      ensureMap();
      const q = filterInput.value.trim().toLowerCase();
      const filtered = !q ? PHARMACIES : PHARMACIES.filter((p) =>
        p.name.toLowerCase().includes(q) || p.city.toLowerCase().includes(q)
      );
      renderAll(filtered);
      if (filtered.length > 0 && pMap) {
        pMap.setView([filtered[0].lat, filtered[0].lon], q ? 11 : 7);
      }
    });
  }

  document.querySelectorAll('input[name="type_assistance"]').forEach((r) => {
    r.addEventListener('change', () => {
      if (r.checked && r.value === 'Livraison de médicaments') {
        setTimeout(ensureMap, 120);
      }
    });
  });
  const checkedNow = document.querySelector('input[name="type_assistance"]:checked');
  if (checkedNow && checkedNow.value === 'Livraison de médicaments') {
    setTimeout(ensureMap, 180);
  }
})();
</script>
<?php require __DIR__.'/../../Shared/footer.php'; ?>
