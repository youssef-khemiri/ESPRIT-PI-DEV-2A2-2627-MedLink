<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Shared footer for every Marketplace view.
 *
 * Closes the shell opened by header.php and wires navigation, topbar controls,
 * product media script, and the front-office chatbot widget.
 */

$isBackOffice = defined('MARKETPLACE_OFFICE') && MARKETPLACE_OFFICE === 'back';
?>
<?php if ($isBackOffice): ?>
    </main>

    <footer class="bo-footer">
        <div class="bo-footer-inner">
            <span>MedLink Back Office</span>
            <span>© <?php echo date('Y'); ?> MedLink Marketplace — Administration</span>
        </div>
    </footer>
</div><!-- /.bo-shell -->

<script>
(function () {
    'use strict';

    var toggle = document.getElementById('boNavToggle');
    var nav = document.getElementById('boNav');

    if (!toggle || !nav) {
        return;
    }

    function isOpen() {
        return nav.classList.contains('is-open');
    }

    function setState(open) {
        nav.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Fermer la navigation' : 'Ouvrir la navigation');
    }

    toggle.addEventListener('click', function () {
        setState(!isOpen());
    });

    nav.addEventListener('click', function (event) {
        if (event.target.closest('.bo-nav-link')) {
            setState(false);
        }
    });

    document.addEventListener('click', function (event) {
        if (isOpen() && !nav.contains(event.target) && !toggle.contains(event.target)) {
            setState(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if ((event.key === 'Escape' || event.key === 'Esc') && isOpen()) {
            setState(false);
            toggle.focus({ preventScroll: true });
        }
    });

    var desktop = window.matchMedia('(min-width: 1181px)');
    desktop.addEventListener('change', function (event) {
        if (event.matches) {
            setState(false);
        }
    });
})();
</script>
<?php else: ?>
        </main>

        <footer class="app-footer">
            <div class="app-footer-inner">
                <img src="Views/assets/img/logo.png" alt="" class="app-footer-logo" width="59" height="46">
                <p>Health Platform — matériel médical pour tous.</p>
                <p>© <?php echo date('Y'); ?> MedLink Marketplace</p>
            </div>
        </footer>
    </div><!-- /.app-column -->
</div><!-- /.app-shell -->

<script>
(function () {
    'use strict';

    // 1. Mobile/tablet sidebar drawer (< 900px)
    var toggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');

    if (toggle && sidebar && overlay) {
        var drawer = window.matchMedia('(max-width: 900px)');

        function isOpen() {
            return sidebar.classList.contains('is-open');
        }

        function setState(open, restoreFocus) {
            sidebar.classList.toggle('is-open', open);
            overlay.classList.toggle('is-open', open);
            document.body.classList.toggle('no-scroll', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');

            if (open) {
                var first = sidebar.querySelector('a');
                if (first) {
                    first.focus({ preventScroll: true });
                }
            } else if (restoreFocus) {
                toggle.focus({ preventScroll: true });
            }
        }

        toggle.addEventListener('click', function () {
            setState(!isOpen(), false);
        });

        overlay.addEventListener('click', function () {
            setState(false, true);
        });

        document.addEventListener('keydown', function (event) {
            if ((event.key === 'Escape' || event.key === 'Esc') && isOpen()) {
                setState(false, true);
            }
        });

        sidebar.addEventListener('click', function (event) {
            if (event.target.closest('a') && drawer.matches) {
                setState(false, false);
            }
        });

        drawer.addEventListener('change', function (event) {
            if (!event.matches) {
                setState(false, false);
            }
        });
    }

    // 2. Topbar controls: FR/AR/EN switch, Senior mode, Notifications popover
    var langButtons = document.querySelectorAll('.lang-pill[data-lang]');
    try {
        var savedLang = window.localStorage.getItem('medlink.lang');
        if (savedLang) {
            langButtons.forEach(function (btn) {
                var active = btn.getAttribute('data-lang') === savedLang;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        }
    } catch (e) {}

    langButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var lang = btn.getAttribute('data-lang') || 'fr';
            langButtons.forEach(function (other) {
                var active = other === btn;
                other.classList.toggle('is-active', active);
                other.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            try {
                window.localStorage.setItem('medlink.lang', lang);
            } catch (e) {}
        });
    });

    var seniorBtn = document.getElementById('seniorModeBtn');
    if (seniorBtn) {
        function applySenior(enabled) {
            document.body.classList.toggle('is-senior-mode', enabled);
            seniorBtn.classList.toggle('is-active', enabled);
            seniorBtn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
        }

        try {
            if (window.localStorage.getItem('medlink.seniorMode') === '1') {
                applySenior(true);
            }
        } catch (e) {}

        seniorBtn.addEventListener('click', function () {
            var next = !document.body.classList.contains('is-senior-mode');
            applySenior(next);
            try {
                window.localStorage.setItem('medlink.seniorMode', next ? '1' : '0');
            } catch (e) {}
        });
    }

    var notifBtn = document.getElementById('notifBtn');
    var notifPopover = document.getElementById('notifPopover');
    if (notifBtn && notifPopover) {
        notifBtn.addEventListener('click', function (event) {
            event.stopPropagation();
            var nextOpen = notifPopover.hidden;
            notifPopover.hidden = !nextOpen;
            notifBtn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function (event) {
            if (!notifPopover.hidden && !notifPopover.contains(event.target) && !notifBtn.contains(event.target)) {
                notifPopover.hidden = true;
                notifBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-open-chatbot]');
        if (!trigger) {
            return;
        }
        var chatToggle = document.getElementById('chatbotToggle');
        if (chatToggle) {
            if (chatToggle.getAttribute('aria-expanded') !== 'true') {
                chatToggle.click();
            } else {
                var chatInput = document.getElementById('chatbotInput');
                if (chatInput) {
                    chatInput.focus();
                }
            }
        }
    });
})();
</script>
<?php endif; ?>

<script>
(function () {
    'use strict';

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.getAttribute) {
            return;
        }
        var msg = form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            event.preventDefault();
        }
    });
})();
</script>
<script src="Views/assets/js/produit-media.js" defer></script>
<?php if (!$isBackOffice): ?>
    <?php require __DIR__ . '/chatbot.php'; ?>
    <script src="Views/assets/js/chatbot.js" defer></script>
<?php endif; ?>
<?php
if (isset($extraScripts) && is_array($extraScripts)) {
    foreach ($extraScripts as $scriptPath) {
        if (is_string($scriptPath) && $scriptPath !== '') {
            echo '<script src="' . e($scriptPath) . '" defer></script>' . "\n";
        }
    }
}
?>
</body>
</html>
