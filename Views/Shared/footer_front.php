<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front Office footer partial.
 *
 * Closes the shell opened by navigation_front.php and wires the header
 * navigation drawer, the utility controls (FR/AR/EN, senior mode,
 * notifications) and the chatbot trigger.
 */
?>
    </main>

    <footer class="app-footer">
        <div class="app-footer-inner">
            <img src="<?php echo e(marketplace_asset_url('Views/assets/img/logo.png')); ?>" alt="" class="app-footer-logo" width="59" height="46">
            <p>Health Platform — matériel médical pour tous.</p>
            <p>© <?php echo date('Y'); ?> MedLink Marketplace</p>
        </div>
    </footer>
</div><!-- /.fo-shell -->

<script>
(function () {
    'use strict';

    // 1. Horizontal header navigation (<= 1160px): the menu folds into a panel.
    var toggle = document.getElementById('foNavToggle');
    var nav = document.getElementById('foNav');

    if (toggle && nav) {
        var compact = window.matchMedia('(max-width: 1160px)');

        function isOpen() {
            return nav.classList.contains('is-open');
        }

        function setState(open, restoreFocus) {
            nav.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Fermer la navigation' : 'Ouvrir la navigation');

            if (restoreFocus) {
                toggle.focus({ preventScroll: true });
            }
        }

        toggle.addEventListener('click', function (event) {
            event.stopPropagation();
            setState(!isOpen(), false);
        });

        nav.addEventListener('click', function (event) {
            if (event.target.closest('a') && compact.matches) {
                setState(false, false);
            }
        });

        document.addEventListener('click', function (event) {
            if (isOpen() && !nav.contains(event.target) && !toggle.contains(event.target)) {
                setState(false, false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if ((event.key === 'Escape' || event.key === 'Esc') && isOpen()) {
                setState(false, true);
            }
        });

        compact.addEventListener('change', function (event) {
            if (!event.matches) {
                setState(false, false);
            }
        });
    }

    // 2. Header controls: FR/AR/EN switch (with RTL), Senior mode, Modules dropdown, Notifications
    var langButtons = document.querySelectorAll('.lang-pill[data-lang]');
    function applyLangDir(lang) {
        document.documentElement.setAttribute('lang', lang);
        document.documentElement.setAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
    }
    try {
        var savedLang = window.localStorage.getItem('medlink.lang');
        if (savedLang) {
            applyLangDir(savedLang);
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
            applyLangDir(lang);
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

    var dropdownBtn = document.getElementById('foDropdownBtn');
    var dropdownMenu = document.getElementById('foDropdownMenu');
    if (dropdownBtn && dropdownMenu) {
        dropdownBtn.addEventListener('click', function (event) {
            event.stopPropagation();
            var isHidden = dropdownMenu.hasAttribute('hidden');
            if (isHidden) {
                dropdownMenu.removeAttribute('hidden');
                dropdownBtn.setAttribute('aria-expanded', 'true');
            } else {
                dropdownMenu.setAttribute('hidden', '');
                dropdownBtn.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('click', function (event) {
            if (!dropdownMenu.hasAttribute('hidden') && !dropdownMenu.contains(event.target) && !dropdownBtn.contains(event.target)) {
                dropdownMenu.setAttribute('hidden', '');
                dropdownBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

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
