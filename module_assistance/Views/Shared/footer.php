
<?php
$assistanceUrl = BASE_URL . '/views/FrontOffice/assistance.php';
$assetsUrl = BASE_URL . '/module_assistance/Views/assets';
?>

<?php if (empty($isAdmin)): ?>

      </main>

      <?php require_once dirname(__DIR__, 3) . '/views/shared/chrome.php'; mlc_footer(); ?>

    </div>
  </div>

  <!-- Défilement fluide, comme dans les modules Nutrition et Dons -->
  <style>
    html { scroll-behavior: smooth; }
    /* Les flous d'arrière-plan sur de grands blocs saccadent le défilement. */
    #contenu * { backdrop-filter: none !important; -webkit-backdrop-filter: none !important; }
    .ml-reveal-js { opacity: 0; transform: translateY(44px); transition: opacity .9s ease, transform .9s cubic-bezier(.2,.7,.2,1); }
    .ml-reveal-js.is-in { opacity: 1; transform: none; }
    @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } .ml-reveal-js { opacity: 1; transform: none; transition: none; } }
  </style>
  <script>
  (function () {
    if (!('IntersectionObserver' in window)) return;
    var selector = 'section, article, .module-title, .module-panel';
    var blocks = Array.prototype.filter.call(document.querySelectorAll('#contenu ' + selector.split(', ').join(', #contenu ')), function (el) {
      var parent = el.parentElement.closest(selector);
      return !parent || !document.getElementById('contenu').contains(parent);
    });
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-in');
        observer.unobserve(entry.target);
      });
    });
    blocks.forEach(function (el) { el.classList.add('ml-reveal-js'); observer.observe(el); });
  })();
  </script>

  <?php require __DIR__ . '/chatbot.php'; ?>

  <div id="fo-notif-toast" class="fo-notif-toast" hidden></div>

  <script>
  (function () {
    const badge = document.getElementById('fo-notif-badge');
    const toast = document.getElementById('fo-notif-toast');

    if (!badge || !toast) return;

    const pollUrl = <?= json_encode($assistanceUrl . '?entity=notification&action=poll') ?>;
    const notifUrl = <?= json_encode($assistanceUrl . '?entity=notification') ?>;

    let lastShownId = Number(sessionStorage.getItem('medlink_last_notif_id') || 0);

    async function checkNotifs() {
      try {
        const res = await fetch(pollUrl, { cache: 'no-store' });

        if (!res.ok) return;

        const data = await res.json();
        const unread = Number(data.unread || 0);

        badge.textContent = unread;
        badge.hidden = unread <= 0;

        if (Array.isArray(data.latest) && data.latest.length > 0) {
          const newest = data.latest[0];
          const nid = Number(newest.idnotification || 0);

          if (nid > lastShownId) {
            lastShownId = nid;

            sessionStorage.setItem('medlink_last_notif_id', String(nid));

            toast.innerHTML = '';

            const strong = document.createElement('strong');
            strong.textContent = newest.titre || 'Notification';

            const p = document.createElement('p');
            p.textContent = newest.message || '';

            const a = document.createElement('a');
            a.href = notifUrl;
            a.textContent = 'Voir l\'historique';

            toast.appendChild(strong);
            toast.appendChild(p);
            toast.appendChild(a);

            toast.hidden = false;

            setTimeout(() => {
              toast.hidden = true;
            }, 6500);
          }
        }

      } catch (e) {
        console.error('Erreur de récupération des notifications:', e);
      }
    }

    checkNotifs();
    setInterval(checkNotifs, 15000);

  })();
  </script>

  <script src="<?= $assetsUrl ?>/js/fo-ui.js?v=<?= @filemtime(__DIR__ . '/../assets/js/fo-ui.js') ?: 1 ?>" defer></script>

<?php else: ?>

      </section>
    </main>
  </div>

<?php endif; ?>

<script src="<?= $assetsUrl ?>/js/date-picker.js?v=<?= @filemtime(__DIR__ . '/../assets/js/date-picker.js') ?: 1 ?>" defer></script>

<script src="<?= $assetsUrl ?>/js/time-picker.js?v=<?= @filemtime(__DIR__ . '/../assets/js/time-picker.js') ?: 1 ?>" defer></script>

</body>
</html>
