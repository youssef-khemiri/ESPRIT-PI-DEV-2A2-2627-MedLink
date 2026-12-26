<?php if ($isBackOffice): ?>
    </main>
  </div>
</div><!-- /adm-page -->
<footer class="adm-footer"><div class="adm-footer-inner"><span><strong>MEDLINK</strong> — Module Nutrition &amp; Diététique</span><span>Back Office</span></div></footer>

<script>
(function () {
  // Conserver la position de défilement pendant les actions du Back Office
  // (ajout, modification et suppression), puis la restaurer après le rechargement.
  const storageKey = 'nutrition_back_office_scroll_y';

  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function () {
      try {
        sessionStorage.setItem(storageKey, String(window.scrollY));
      } catch (e) {}
    });
  });

  let savedPosition = null;
  try {
    savedPosition = sessionStorage.getItem(storageKey);
    sessionStorage.removeItem(storageKey);
  } catch (e) {}

  if (savedPosition !== null && savedPosition !== '') {
    const y = Number(savedPosition);
    if (Number.isFinite(y)) {
      window.addEventListener('load', function () {
        requestAnimationFrame(function () {
          window.scrollTo(0, y);
        });
      });
    }
  }
})();

// Cloche des points d'attention.
(function () {

  const bell = document.querySelector('[data-adm-bell]');
  const panel = document.querySelector('.adm-bell-panel');
  function setBell(open) {
    if (!bell || !panel) return;
    panel.hidden = !open;
    bell.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (bell) bell.addEventListener('click', function (e) { e.stopPropagation(); setBell(panel.hidden); });
  document.addEventListener('click', function (e) { if (panel && !panel.hidden && !panel.contains(e.target)) setBell(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setBell(false); });
})();
</script>
<?php else: ?>
    </main>
    <footer class="fo-footer">
      <div class="fo-footer-grid">
        <div>
          <h3>MEDLINK</h3>
          <p>Module Nutrition &amp; Diététique : des repères alimentaires adaptés à votre état de santé.</p>
        </div>
        <div>
          <h3>Naviguer</h3>
          <ul>
            <li><a href="<?= $anchor ?>#accueil">Accueil</a></li>
            <li><a href="<?= $anchor ?>#etat-sante">Mon état de santé</a></li>
            <li><a href="<?= $anchor ?>#conseils">Mes conseils</a></li>
            <li><a href="<?= BASE_URL ?>/objectif">Mon objectif poids</a></li>
            <li><a href="<?= $anchor ?>#assistant">Assistant IA</a></li>
          </ul>
        </div>
        <div>
          <h3>À savoir</h3>
          <ul>
            <li><a href="<?= $anchor ?>#information">Information importante</a></li>
            <li>En cas d'urgence : 112</li>
          </ul>
        </div>
      </div>
      <p class="fo-footer-note">Informations générales, non substitutives à un avis médical.</p>
    </footer>
  </div>
</div>
<script src="<?= BASE_URL ?>/Views/assets/js/front.js?v=<?= asset_version('js/front.js') ?>"></script>
<?php foreach ($extraJs as $js): ?><script src="<?= BASE_URL ?>/Views/assets/js/<?= e($js) ?>?v=<?= asset_version('js/' . $js) ?>"></script>
<?php endforeach; ?>
<?php require __DIR__ . '/../FrontOffice/chat/widget.php'; ?>
<script src="<?= BASE_URL ?>/Views/assets/js/chat.js?v=<?= asset_version('js/chat.js') ?>"></script>
<?php endif; ?>
</body>
</html>
