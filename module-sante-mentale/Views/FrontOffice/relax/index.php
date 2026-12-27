<?php
$pageTitle = 'Espace anti-stress interactif · APPLE';
require __DIR__ . '/../../Shared/header.php';
?>

<div class="module-title">
  <p class="eyebrow">SANTÉ MENTALE · APPLE</p>
  <h1>Espace anti-stress interactif</h1>
</div>

<div class="relax-grid">
  <!-- 1. Respiration guidée 4-4-6 -->
  <section class="module-panel relax-card">
    <span class="relax-badge">RESPIREZ · 4-4-6</span>
    <h2>Respiration guidée</h2>
    <p class="relax-desc">Suivez le rythme du cercle pour apaiser votre système nerveux en quelques cycles.</p>

    <div class="breath-stage">
      <div id="breathCircle" class="breath-circle">
        <span id="breathPhase">Prêt</span>
      </div>
    </div>

    <div class="relax-actions">
      <button type="button" id="breathToggleBtn" class="module-btn" style="width:100%;">Démarrer la respiration</button>
    </div>
  </section>

  <!-- 2. Relaxation de 2 minutes -->
  <section class="module-panel relax-card">
    <span class="relax-badge">DÉTENTE · 2 MIN</span>
    <h2>Relaxation de 2 minutes</h2>
    <p class="relax-desc">Relâchez vos épaules, desserrez la mâchoire et concentrez-vous sur votre respiration.</p>

    <div class="timer-display" id="relaxTimer">02:00</div>
    <p id="relaxCue" class="relax-cue">Installez-vous confortablement et cliquez sur Démarrer.</p>

    <div class="relax-actions" style="display:flex;gap:8px;">
      <button type="button" id="relaxStartBtn" class="module-btn" style="flex:1;">Démarrer</button>
      <button type="button" id="relaxResetBtn" class="module-btn module-btn-light">Réinitialiser</button>
    </div>
  </section>

  <!-- 3. Petite séance de méditation -->
  <section class="module-panel relax-card">
    <span class="relax-badge">PLEINE CONSCIENCE · 3 MIN</span>
    <h2>Séance de méditation</h2>
    <p class="relax-desc">Observez vos pensées sans jugement pendant 3 minutes, puis validez votre séance.</p>

    <div class="timer-display" id="meditationTimer">03:00</div>
    <p id="meditationCue" class="relax-cue">Fermez les yeux doucement et écoutez votre souffle.</p>

    <div class="relax-actions" style="display:flex;gap:8px;flex-wrap:wrap;">
      <button type="button" id="meditationStartBtn" class="module-btn" style="flex:1;">Démarrer</button>
      <form method="post" action="index.php?space=front&page=front.wellness.complete" style="flex:1;">
        <?= Security::csrfField() ?>
        <button type="submit" class="module-btn module-btn-coral" style="width:100%;">Séance terminée ✓</button>
      </form>
    </div>
  </section>
</div>

<section class="module-panel" style="margin-top: 24px;">
  <span class="relax-badge">BIBLIOTHÈQUE APAISANTE</span>
  <h2 style="margin: 8px 0 6px; font-size: 20px; color: var(--ml-forest);">Coin détente · Sons de nature &amp; paysages</h2>
  <p class="relax-desc" style="margin-bottom: 18px;">Choisissez une ambiance sonore apaisante, observez un paysage calme ou lancez un exercice rapide.</p>

  <div class="detente-grid">
    <!-- Son 1 : Pluie douce -->
    <article class="detente-card">
      <div class="detente-scene scene-rain" aria-hidden="true">
        <svg viewBox="0 0 220 90" width="220" height="90">
          <rect width="220" height="90" rx="12" fill="#E8F1F8"/>
          <path d="M0,70 Q55,52 110,66 T220,62 L220,90 L0,90 Z" fill="var(--ml-forest)" opacity="0.14"/>
          <line x1="45" y1="18" x2="39" y2="36" stroke="#3B82F6" stroke-width="2" stroke-linecap="round"/>
          <line x1="95" y1="12" x2="89" y2="30" stroke="#3B82F6" stroke-width="2" stroke-linecap="round"/>
          <line x1="150" y1="20" x2="144" y2="38" stroke="#3B82F6" stroke-width="2" stroke-linecap="round"/>
          <line x1="185" y1="14" x2="179" y2="32" stroke="#3B82F6" stroke-width="2" stroke-linecap="round"/>
        </svg>
      </div>
      <h3>Pluie douce</h3>
      <p>Bruit de pluie légère pour calmer le mental et favoriser la concentration.</p>
      <button type="button" class="module-btn module-btn-light sound-toggle-btn" data-sound="rain">Écouter</button>
    </article>

    <!-- Son 2 : Vagues de l'océan -->
    <article class="detente-card">
      <div class="detente-scene scene-ocean" aria-hidden="true">
        <svg viewBox="0 0 220 90" width="220" height="90">
          <rect width="220" height="90" rx="12" fill="#EAF7F4"/>
          <circle cx="176" cy="24" r="12" fill="#FF9F43" opacity="0.45"/>
          <path d="M0,56 Q36,44 72,56 T144,56 T220,56 L220,90 L0,90 Z" fill="#28C76F" opacity="0.22"/>
          <path d="M0,68 Q40,58 80,68 T160,68 T220,68 L220,90 L0,90 Z" fill="var(--ml-forest)" opacity="0.16"/>
        </svg>
      </div>
      <h3>Vagues de l'océan</h3>
      <p>Flux et reflux régulier pour accompagner votre respiration lente.</p>
      <button type="button" class="module-btn module-btn-light sound-toggle-btn" data-sound="ocean">Écouter</button>
    </article>

    <!-- Son 3 : Forêt & vent léger -->
    <article class="detente-card">
      <div class="detente-scene scene-forest" aria-hidden="true">
        <svg viewBox="0 0 220 90" width="220" height="90">
          <rect width="220" height="90" rx="12" fill="#F2F7EE"/>
          <polygon points="48,74 64,32 80,74" fill="#28C76F" opacity="0.45"/>
          <polygon points="88,74 108,22 128,74" fill="#1B9E56" opacity="0.5"/>
          <polygon points="140,74 156,36 172,74" fill="#28C76F" opacity="0.4"/>
          <rect y="72" width="220" height="18" fill="var(--ml-forest)" opacity="0.12"/>
        </svg>
      </div>
      <h3>Vent dans la forêt</h3>
      <p>Brise douce à travers les arbres pour relâcher les tensions.</p>
      <button type="button" class="module-btn module-btn-light sound-toggle-btn" data-sound="forest">Écouter</button>
    </article>

    <!-- Vidéo de relaxation (QR Code YouTube) -->
    <article class="detente-card" style="align-items:center;text-align:center;">
      <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=https%3A%2F%2Fyoutu.be%2Feqerxsh63jQ%3Fsi%3DMYH7co2Is9tfBUZd" alt="QR Code Vidéo de relaxation YouTube" width="140" height="140" style="border-radius:10px;border:1px solid var(--ml-border);background:#fff;padding:6px;margin-bottom:8px;">
      <h3>Vidéo de relaxation</h3>
      <p>Scannez ce QR code avec votre téléphone pour ouvrir la séance vidéo sur YouTube.</p>
      <a href="https://youtu.be/eqerxsh63jQ?si=MYH7co2Is9tfBUZd" target="_blank" rel="noopener" class="module-btn" style="text-decoration:none;">Ouvrir sur YouTube</a>
    </article>
  </div>
</section>

<?php
  $gardenActivities = is_array($_SESSION['apple_weekly_activities'] ?? null) ? count($_SESSION['apple_weekly_activities']) : 0;
  $gardenJournal = is_array($_SESSION['apple_private_journal'] ?? null) ? count($_SESSION['apple_private_journal']) : 0;
  $gardenEmotions = is_array($_SESSION['apple_emotions'] ?? null) ? count($_SESSION['apple_emotions']) : 0;
  $gardenTotal = $gardenActivities + $gardenJournal + $gardenEmotions;

  if ($gardenTotal >= 6) {
      $gardenStage = 'Forêt sereine 🌳';
  } elseif ($gardenTotal >= 3) {
      $gardenStage = 'Jardin en fleurs 🌸';
  } elseif ($gardenTotal >= 1) {
      $gardenStage = 'Jeunes pousses 🌱';
  } else {
      $gardenStage = 'Terrain prêt à fleurir';
  }
?>
<section class="module-panel garden-card" style="margin-top: 24px;">
  <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
    <div>
      <span class="relax-badge">PROGRESSION PERSONNELLE</span>
      <h2 style="margin: 8px 0 4px; font-size: 20px; color: var(--ml-forest);">Mon jardin intérieur 🌱</h2>
      <p class="relax-desc" style="margin:0;">Chaque activité positive (respiration, journal privé, émotion enregistrée) fait pousser votre jardin.</p>
    </div>
    <span class="garden-stage-pill"><?= e($gardenStage) ?> · <?= $gardenTotal ?> action(s)</span>
  </div>

  <div class="garden-bed" aria-label="Votre jardin virtuel">
    <?php if ($gardenTotal === 0): ?>
      <p style="margin:0;color:var(--ml-text-muted);font-size:13.5px;">Aucune plante encore. Terminez une séance de relaxation, écrivez dans votre journal ou notez votre émotion du jour pour planter votre première graine.</p>
    <?php else: ?>
      <?php for ($i = 0; $i < min($gardenActivities, 8); $i++): ?>
        <span class="garden-item" title="Pause bien-être / Méditation">🌳</span>
      <?php endfor; ?>
      <?php for ($i = 0; $i < min($gardenJournal, 8); $i++): ?>
        <span class="garden-item" title="Note de journal privé">🌸</span>
      <?php endfor; ?>
      <?php for ($i = 0; $i < min($gardenEmotions, 8); $i++): ?>
        <span class="garden-item" title="Émotion enregistrée">🌱</span>
      <?php endfor; ?>
    <?php endif; ?>
  </div>

  <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:14px;">
    <div style="font-size:12.5px;color:var(--ml-text-muted);">
      🌳 <?= $gardenActivities ?> pause(s) · 🌸 <?= $gardenJournal ?> note(s) journal · 🌱 <?= $gardenEmotions ?> émotion(s)
    </div>
    <form method="post" action="index.php?space=front&page=front.wellness.complete">
      <?= Security::csrfField() ?>
      <button type="submit" class="module-btn" style="padding:8px 14px;font-size:12.5px;">Arroser mon jardin (+1 🌳)</button>
    </form>
  </div>
</section>

<?php
  $room = $_SESSION['apple_calm_room'] ?? ['wall' => '#F5F1E9', 'plants' => 2, 'light' => 'douce'];
  $isDarkWall = ($room['wall'] ?? '') === '#173B3F';
  $lightLabel = ['douce' => '💡 Lampe chaude', 'tamisee' => '🕯️ Lumière tamisée', 'jour' => '☀️ Lumière du jour'][$room['light'] ?? 'douce'] ?? '💡 Lampe chaude';
?>
<section class="module-panel" style="margin-top: 24px;">
  <span class="relax-badge">ESPACE PERSONNALISABLE</span>
  <h2 style="margin: 8px 0 6px; font-size: 20px; color: var(--ml-forest);">Ma pièce de calme 🛋️</h2>
  <p class="relax-desc" style="margin-bottom: 16px;">Décorez votre espace virtuel selon vos goûts pour faire une pause à tout moment.</p>

  <div class="calm-room-preview" id="calmRoomPreview" style="background: <?= e($room['wall'] ?? '#F5F1E9') ?>; color: <?= $isDarkWall ? 'var(--ml-white)' : '#173B3F' ?>;">
    <div class="calm-room-top">
      <span id="roomLightBadge" class="calm-room-pill"><?= $lightLabel ?></span>
      <button type="button" id="roomMusicBtn" class="calm-room-pill" style="cursor:pointer;border:0;">🎵 Musique douce</button>
    </div>
    <div class="calm-room-stage">
      <span class="calm-room-sofa" title="Votre coin repos">🛋️</span>
      <span id="roomPlantsDisplay" class="calm-room-plants">
        <?= str_repeat('🪴 ', (int)($room['plants'] ?? 2)) ?>
      </span>
    </div>
  </div>

  <form method="post" action="index.php?space=front&page=front.calmroom.save" style="margin-top:16px;">
    <?= Security::csrfField() ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:14px;">
      <div>
        <label for="room_wall" style="display:block;font-size:12.5px;font-weight:700;color:var(--ml-forest);margin-bottom:5px;">Couleur des murs</label>
        <select id="room_wall" name="room_wall" style="width:100%;padding:8px 10px;border:1px solid var(--ml-border);border-radius:8px;font:inherit;font-size:13px;">
          <option value="#F5F1E9" <?= ($room['wall'] ?? '') === '#F5F1E9' ? 'selected' : '' ?>>Blanc perle</option>
          <option value="#D5E5DE" <?= ($room['wall'] ?? '') === '#D5E5DE' ? 'selected' : '' ?>>Sauge apaisant</option>
          <option value="#EFEAF8" <?= ($room['wall'] ?? '') === '#EFEAF8' ? 'selected' : '' ?>>Lavande douce</option>
          <option value="#173B3F" <?= ($room['wall'] ?? '') === '#173B3F' ? 'selected' : '' ?>>Bleu nuit</option>
        </select>
      </div>
      <div>
        <label for="room_plants" style="display:block;font-size:12.5px;font-weight:700;color:var(--ml-forest);margin-bottom:5px;">Plantes</label>
        <select id="room_plants" name="room_plants" style="width:100%;padding:8px 10px;border:1px solid var(--ml-border);border-radius:8px;font:inherit;font-size:13px;">
          <option value="0" <?= (int)($room['plants'] ?? 2) === 0 ? 'selected' : '' ?>>Aucune</option>
          <option value="1" <?= (int)($room['plants'] ?? 2) === 1 ? 'selected' : '' ?>>1 plante 🪴</option>
          <option value="2" <?= (int)($room['plants'] ?? 2) === 2 ? 'selected' : '' ?>>2 plantes 🪴🪴</option>
          <option value="3" <?= (int)($room['plants'] ?? 2) === 3 ? 'selected' : '' ?>>3 plantes 🪴🪴🪴</option>
        </select>
      </div>
      <div>
        <label for="room_light" style="display:block;font-size:12.5px;font-weight:700;color:var(--ml-forest);margin-bottom:5px;">Lumière</label>
        <select id="room_light" name="room_light" style="width:100%;padding:8px 10px;border:1px solid var(--ml-border);border-radius:8px;font:inherit;font-size:13px;">
          <option value="douce" <?= ($room['light'] ?? 'douce') === 'douce' ? 'selected' : '' ?>>Lampe chaude</option>
          <option value="tamisee" <?= ($room['light'] ?? 'douce') === 'tamisee' ? 'selected' : '' ?>>Tamisée (bougie)</option>
          <option value="jour" <?= ($room['light'] ?? 'douce') === 'jour' ? 'selected' : '' ?>>Lumière du jour</option>
        </select>
      </div>
    </div>
    <button type="submit" class="module-btn">Enregistrer ma pièce</button>
  </form>
</section>

<script>
(function () {
  // 1. Respiration guidée 4-4-6
  const circle = document.getElementById('breathCircle');
  const phaseEl = document.getElementById('breathPhase');
  const breathBtn = document.getElementById('breathToggleBtn');
  let breathRunning = false;
  let breathTimer = null;

  function runBreathCycle() {
    if (!breathRunning) return;
    phaseEl.textContent = 'Inspirez (4s)';
    circle.className = 'breath-circle inhale';
    breathTimer = setTimeout(() => {
      if (!breathRunning) return;
      phaseEl.textContent = 'Retenez (4s)';
      circle.className = 'breath-circle hold';
      breathTimer = setTimeout(() => {
        if (!breathRunning) return;
        phaseEl.textContent = 'Expirez (6s)';
        circle.className = 'breath-circle exhale';
        breathTimer = setTimeout(runBreathCycle, 6000);
      }, 4000);
    }, 4000);
  }

  breathBtn.addEventListener('click', () => {
    breathRunning = !breathRunning;
    if (breathRunning) {
      breathBtn.textContent = 'Arrêter';
      runBreathCycle();
    } else {
      clearTimeout(breathTimer);
      breathBtn.textContent = 'Démarrer la respiration';
      phaseEl.textContent = 'Prêt';
      circle.className = 'breath-circle';
    }
  });

  // 2. Relaxation 2 minutes
  const relaxDisplay = document.getElementById('relaxTimer');
  const relaxCue = document.getElementById('relaxCue');
  const relaxStart = document.getElementById('relaxStartBtn');
  const relaxReset = document.getElementById('relaxResetBtn');
  let relaxSec = 120;
  let relaxInterval = null;

  function fmt(s) {
    const m = String(Math.floor(s / 60)).padStart(2, '0');
    const r = String(s % 60).padStart(2, '0');
    return m + ':' + r;
  }

  relaxStart.addEventListener('click', () => {
    if (relaxInterval) {
      clearInterval(relaxInterval);
      relaxInterval = null;
      relaxStart.textContent = 'Reprendre';
      return;
    }
    relaxStart.textContent = 'Pause';
    relaxInterval = setInterval(() => {
      if (relaxSec <= 0) {
        clearInterval(relaxInterval);
        relaxInterval = null;
        relaxCue.textContent = 'Bravo ! Votre pause de 2 minutes est terminée.';
        relaxStart.textContent = 'Terminé';
        return;
      }
      relaxSec--;
      relaxDisplay.textContent = fmt(relaxSec);
      if (relaxSec > 80) relaxCue.textContent = 'Relâchez doucement vos épaules vers le bas.';
      else if (relaxSec > 40) relaxCue.textContent = 'Desserrez la mâchoire et laissez vos mains se détendre.';
      else relaxCue.textContent = 'Respirez calmement, sentez le calme s’installer.';
    }, 1000);
  });

  relaxReset.addEventListener('click', () => {
    clearInterval(relaxInterval);
    relaxInterval = null;
    relaxSec = 120;
    relaxDisplay.textContent = '02:00';
    relaxCue.textContent = 'Installez-vous confortablement et cliquez sur Démarrer.';
    relaxStart.textContent = 'Démarrer';
  });

  // 3. Méditation 3 minutes
  const medDisplay = document.getElementById('meditationTimer');
  const medCue = document.getElementById('meditationCue');
  const medStart = document.getElementById('meditationStartBtn');
  let medSec = 180;
  let medInterval = null;

  medStart.addEventListener('click', () => {
    if (medInterval) {
      clearInterval(medInterval);
      medInterval = null;
      medStart.textContent = 'Reprendre';
      return;
    }
    medStart.textContent = 'Pause';
    medInterval = setInterval(() => {
      if (medSec <= 0) {
        clearInterval(medInterval);
        medInterval = null;
        medCue.textContent = 'Séance terminée ! Cliquez sur « Séance terminée ✓ » pour enregistrer.';
        medStart.textContent = 'Terminé';
        return;
      }
      medSec--;
      medDisplay.textContent = fmt(medSec);
    }, 1000);
  });

  // 4. Coin détente : synthèse Web Audio API (pluie, océan, forêt)
  let audioCtx = null;
  let activeNode = null;
  let activeBtn = null;

  function stopNatureSound() {
    if (activeNode) {
      try { activeNode.stop(); } catch (e) {}
      try { activeNode.disconnect(); } catch (e) {}
      activeNode = null;
    }
    if (activeBtn) {
      activeBtn.textContent = 'Écouter';
      activeBtn.classList.remove('active-sound');
      activeBtn = null;
    }
  }

  function startNatureSound(type, btn) {
    stopNatureSound();
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return;
    if (!audioCtx) audioCtx = new Ctx();
    if (audioCtx.state === 'suspended') audioCtx.resume();

    const bufferSize = audioCtx.sampleRate * 2;
    const buffer = audioCtx.createBuffer(1, bufferSize, audioCtx.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) {
      data[i] = Math.random() * 2 - 1;
    }

    const noise = audioCtx.createBufferSource();
    noise.buffer = buffer;
    noise.loop = true;

    const filter = audioCtx.createBiquadFilter();
    const gain = audioCtx.createGain();

    if (type === 'rain') {
      filter.type = 'bandpass';
      filter.frequency.value = 1100;
      gain.gain.value = 0.08;
    } else if (type === 'ocean') {
      filter.type = 'lowpass';
      filter.frequency.value = 420;
      gain.gain.value = 0.14;
    } else {
      filter.type = 'bandpass';
      filter.frequency.value = 600;
      gain.gain.value = 0.07;
    }

    noise.connect(filter);
    filter.connect(gain);
    gain.connect(audioCtx.destination);
    noise.start();

    activeNode = noise;
    activeBtn = btn;
    btn.textContent = 'Arrêter';
    btn.classList.add('active-sound');
  }

  document.querySelectorAll('.sound-toggle-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (activeBtn === btn) {
        stopNatureSound();
      } else {
        startNatureSound(btn.getAttribute('data-sound'), btn);
      }
    });
  });

  // 5. Ma pièce de calme : musique douce
  const roomMusicBtn = document.getElementById('roomMusicBtn');
  if (roomMusicBtn) {
    roomMusicBtn.addEventListener('click', () => {
      if (activeBtn === roomMusicBtn) {
        stopNatureSound();
        roomMusicBtn.textContent = '🎵 Musique douce';
      } else {
        startNatureSound('ocean', roomMusicBtn);
        roomMusicBtn.textContent = '⏸️ Couper la musique';
      }
    });
  }
})();
</script>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
