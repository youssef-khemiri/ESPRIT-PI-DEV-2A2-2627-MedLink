<?php if ($isAdmin): ?>
  <?php if (!Security::isAdmin() || $currentPage === 'admin.login'): ?>
    </main>
  <?php else: ?>
      </main>
      <footer class="vx-footer">
        <span>MEDLINK · Santé mentale</span>
        <span>Espace d'administration médicale sécurisé</span>
      </footer>
    </div>
  <?php endif; ?>
<?php else: ?>
    </main>
    <?php require_once dirname(__DIR__, 3) . '/views/shared/chrome.php'; mlc_footer(); ?>
  </div>
</div>

<?php
  $compActivities = is_array($_SESSION['apple_weekly_activities'] ?? null) ? count($_SESSION['apple_weekly_activities']) : 0;
  $compJournal = is_array($_SESSION['apple_private_journal'] ?? null) ? count($_SESSION['apple_private_journal']) : 0;
  $compEmotions = is_array($_SESSION['apple_emotions'] ?? null) ? count($_SESSION['apple_emotions']) : 0;
  $compMemories = is_array($_SESSION['apple_memories_museum'] ?? null) ? count($_SESSION['apple_memories_museum']) : 0;
  $compTotal = $compActivities + $compJournal + $compEmotions + $compMemories;

  if ($compTotal >= 5) {
      $compOutfit = '✨';
      $compEnv = '🌙 Ciel apaisant';
      $compStage = 'Tenue Étoile';
  } elseif ($compTotal >= 2) {
      $compOutfit = '🧣';
      $compEnv = '🌸 Jardin fleuri';
      $compStage = 'Tenue Sérénité';
  } else {
      $compOutfit = '🎒';
      $compEnv = '🌿 Prairie calme';
      $compStage = 'Tenue Exploration';
  }

  $compEmoKey = $_SESSION['apple_avatar']['emotion'] ?? 'calme';
  $compEmoMap = ['heureux' => '😊', 'calme' => '😌', 'fatigue' => '😴', 'stresse' => '😰', 'triste' => '😔'];
  $compFace = $compEmoMap[$compEmoKey] ?? '😌';
?>
<?php
  $compColor = (string)($_SESSION['apple_avatar']['color'] ?? '');
  $compColor = preg_match('/^#[0-9a-fA-F]{6}$/', $compColor) ? $compColor : '#233327';
  $compName = (string)($_SESSION['apple_avatar']['name'] ?? 'Mon avatar');
?>
<?php if ($currentPage !== 'front.avatar'): ?>
<div class="apple-companion" id="appleCompanion" aria-label="Compagnon virtuel évolutif">
  <div class="companion-bubble" id="companionBubble">
    <small><?= e($compName) ?> · <?= e($compStage) ?> · <?= e($compEnv) ?></small>
    <p id="companionText">Je marche à vos côtés, à votre rythme. ✨</p>
  </div>
  <button type="button" class="companion-body" id="companionBtn" title="Envoyer une onde positive" style="background:<?= e($compColor) ?> !important;">
    <span class="companion-wave"></span>
    <span class="companion-face"><?= $compFace ?></span>
    <span class="companion-outfit"><?= $compOutfit ?></span>
  </button>
</div>
<?php endif; ?>

<div class="apple-chat" id="appleChat" aria-label="Assistant de soutien IA">
  <button class="apple-chat-launch" id="chatToggle" type="button" aria-expanded="false">
    <span>✦</span> Parler à l'assistant
  </button>
  <section class="apple-chat-panel" id="chatPanel" hidden>
    <header id="chatDrag">
      <div>
        <strong>Assistant IA</strong>
        <small>Un espace d'écoute, sans jugement</small>
      </div>
      <button id="chatClose" type="button" aria-label="Fermer">×</button>
    </header>
    <div class="chat-notice">
      Je peux vous écouter et partager des informations générales en français. Je ne pose pas de diagnostic et ne remplace pas un professionnel de santé. En cas de danger immédiat : 15, 112 ou 3114.
    </div>
    <div class="chat-modes" id="chatModes" role="group" aria-label="Mode d'accompagnement">
      <button type="button" class="chat-mode-btn active" data-mode="parler">Je veux parler</button>
      <button type="button" class="chat-mode-btn" data-mode="detendre">Je veux me détendre</button>
      <button type="button" class="chat-mode-btn" data-mode="conseil">Je cherche un conseil</button>
      <button type="button" class="chat-mode-btn" data-mode="bilan">Je veux comprendre mon bilan</button>
    </div>
    <div class="chat-messages" id="chatMessages">
      <p class="bot-message">Bonjour, je suis votre assistant. Comment vous sentez-vous aujourd'hui ?</p>
    </div>
    <form id="chatForm">
      <textarea id="chatInput" rows="2" placeholder="Écrivez votre message…" required></textarea>
      <button type="submit">Envoyer</button>
    </form>
  </section>
</div>
<?php endif; ?>
<script>
// Fermer un rappel de souvenir : il reste fermé pour la journée.
document.querySelectorAll('.memory-recall[data-recall]').forEach(function (card) {
  const key = 'apple_recall_' + card.dataset.recall;
  try { card.hidden = localStorage.getItem(key) === '1'; } catch (e) {}
  card.querySelector('button').addEventListener('click', function () {
    card.hidden = true;
    try { localStorage.setItem(key, '1'); } catch (e) {}
  });
});
(function () {
  const comp = document.getElementById('appleCompanion');
  const btn = document.getElementById('companionBtn');
  const textEl = document.getElementById('companionText');
  if (!comp || !btn || !textEl) return;

  const encouragements = [
    'Je marche à vos côtés, sans jugement. ✨',
    'Chaque émotion a sa place. Vous faites de votre mieux. 🌿',
    'Prenez une douce respiration, je vous envoie une onde positive. 💫',
    'Votre rythme est précieux. Un petit pas suffit aujourd’hui. 🌸',
    'Vous n’êtes pas seul(e) dans votre parcours. Prenez soin de vous. 💛'
  ];
  let idx = 0;

  let isDragging = false;
  let hasMoved = false;
  let startX = 0, startY = 0, origLeft = 0, origTop = 0;

  try {
    const savedPos = JSON.parse(localStorage.getItem('apple_companion_pos_v2') || 'null');
    if (savedPos && typeof savedPos.left === 'number' && typeof savedPos.top === 'number') {
      comp.style.left = Math.max(8, Math.min(window.innerWidth - 80, savedPos.left)) + 'px';
      comp.style.top = Math.max(8, Math.min(window.innerHeight - 80, savedPos.top)) + 'px';
      comp.style.bottom = 'auto';
      comp.style.transform = 'none';
      comp.dataset.dragged = '1';
    }
  } catch (e) {}

  comp.addEventListener('pointerdown', function (e) {
    isDragging = true;
    hasMoved = false;
    const rect = comp.getBoundingClientRect();
    startX = e.clientX;
    startY = e.clientY;
    origLeft = rect.left;
    origTop = rect.top;
    comp.style.left = origLeft + 'px';
    comp.style.top = origTop + 'px';
    comp.style.bottom = 'auto';
    comp.style.transform = 'none';
    comp.classList.add('is-dragging');
  });

  comp.addEventListener('pointermove', function (e) {
    if (!isDragging) return;
    const dx = e.clientX - startX;
    const dy = e.clientY - startY;
    if (!hasMoved && (Math.abs(dx) > 4 || Math.abs(dy) > 4)) {
      hasMoved = true;
      comp.dataset.dragged = '1';
      try { comp.setPointerCapture(e.pointerId); } catch (err) {}
    }
    const maxX = window.innerWidth - comp.offsetWidth;
    const maxY = window.innerHeight - comp.offsetHeight;
    const nextX = Math.max(8, Math.min(maxX - 8, origLeft + dx));
    const nextY = Math.max(8, Math.min(maxY - 8, origTop + dy));
    comp.style.left = nextX + 'px';
    comp.style.top = nextY + 'px';
  });

  comp.addEventListener('pointerup', function (e) {
    if (!isDragging) return;
    isDragging = false;
    comp.classList.remove('is-dragging');
    try { comp.releasePointerCapture(e.pointerId); } catch (err) {}
    if (hasMoved) {
      try {
        localStorage.setItem('apple_companion_pos_v2', JSON.stringify({
          left: parseInt(comp.style.left, 10) || 0,
          top: parseInt(comp.style.top, 10) || 0
        }));
      } catch (err) {}
    }
  });

  comp.addEventListener('click', function () {
    if (hasMoved) return;
    idx = (idx + 1) % encouragements.length;
    textEl.textContent = encouragements[idx];
    comp.classList.remove('pulse-wave');
    void comp.offsetWidth;
    comp.classList.add('pulse-wave');
  });

  // Conserver la position de défilement après soumission de formulaire
  document.addEventListener('submit', function () {
    try { sessionStorage.setItem('apple_scroll_y', String(window.scrollY)); } catch (e) {}
  });
  try {
    const savedY = sessionStorage.getItem('apple_scroll_y');
    if (savedY !== null) {
      sessionStorage.removeItem('apple_scroll_y');
      window.scrollTo(0, parseInt(savedY, 10) || 0);
    }
  } catch (e) {}
})();
</script>
<?php
$jsPath = __DIR__ . '/../assets/js/app.js';
$jsVer = is_file($jsPath) ? (string)filemtime($jsPath) : '1';
?>
<script src="<?= e($assetRoot) ?>js/app.js?v=<?= e($jsVer) ?>"></script>
<script>
(function () {
  const modesWrap = document.getElementById('chatModes');
  const messages = document.getElementById('chatMessages');
  if (!modesWrap) return;
  const introByMode = {
    parler: 'Mode « Je veux parler » activé. Je suis là pour vous écouter, sans jugement.',
    detendre: 'Mode « Je veux me détendre » activé. Nous pouvons faire un court exercice de respiration ou d’ancrage.',
    conseil: 'Mode « Je cherche un conseil » activé. Dites-moi ce que vous aimeriez améliorer aujourd’hui.',
    bilan: 'Mode « Je veux comprendre mon bilan » activé. Posez-moi vos questions sur les termes de votre bilan (sans diagnostic).'
  };
  window.appleChatMode = 'parler';
  modesWrap.addEventListener('click', function (e) {
    const btn = e.target.closest('.chat-mode-btn');
    if (!btn) return;
    modesWrap.querySelectorAll('.chat-mode-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const mode = btn.getAttribute('data-mode') || 'parler';
    window.appleChatMode = mode;
    if (messages && introByMode[mode]) {
      const p = document.createElement('p');
      p.className = 'bot-message';
      p.textContent = introByMode[mode];
      messages.appendChild(p);
      messages.scrollTop = messages.scrollHeight;
    }
  });
})();
</script>
</body>
</html>
