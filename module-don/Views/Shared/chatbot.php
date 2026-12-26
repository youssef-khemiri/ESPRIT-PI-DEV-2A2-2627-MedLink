<?php
$chatZone = $zone ?? 'front';
$chatEndpoint = url($chatZone, 'chatbot', 'ask');
$chatLang = I18n::lang();
$chatWelcome = [
    'role' => 'bot',
    'text' => t('chat_welcome'),
    'items' => [],
    'links' => [],
    'suggestions' => [t('chat_sugg_1'), t('chat_sugg_2'), t('chat_sugg_3'), t('chat_sugg_4')],
];
?>
<div class="chatbot-widget"
     id="medlink-chatbot"
     data-endpoint="<?= e($chatEndpoint) ?>"
     data-lang="<?= e($chatLang) ?>"
     data-err="<?= e(t('chat_err')) ?>">
    <section class="chatbot-panel" id="chatbot-panel" aria-label="<?= e(t('chat_title')) ?>" hidden>
        <header class="chatbot-head">
            <div class="chatbot-head-info">
                <div class="chatbot-avatar"><i class="fas fa-robot" aria-hidden="true"></i></div>
                <div>
                    <h2><?= e(t('chat_title')) ?></h2>
                    <p><span class="chatbot-dot"></span><?= e(t('chat_subtitle')) ?></p>
                </div>
            </div>
            <div class="chatbot-head-actions">
                <button type="button" class="chatbot-icon-btn" id="chatbot-reset" title="Reset" aria-label="Reset">
                    <i class="fas fa-rotate-right" aria-hidden="true"></i>
                </button>
                <button type="button" class="chatbot-icon-btn" id="chatbot-close" title="Close" aria-label="Close">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
        </header>

        <div class="chatbot-messages" id="chatbot-messages" aria-live="polite"></div>

        <div class="chatbot-footer">
            <div class="chatbot-suggestions" id="chatbot-suggestions"></div>

            <form class="chatbot-form" id="chatbot-form" autocomplete="off">
                <input type="text"
                       id="chatbot-input"
                       name="message"
                       maxlength="500"
                       placeholder="<?= e(t('chat_placeholder')) ?>"
                       aria-label="<?= e(t('chat_placeholder')) ?>">
                <button type="submit" id="chatbot-send" aria-label="Send">
                    <i class="fas fa-paper-plane" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </section>

    <button type="button"
            class="chatbot-fab"
            id="chatbot-toggle"
            aria-label="<?= e(t('chat_title')) ?>"
            aria-expanded="false"
            aria-controls="chatbot-panel">
        <i class="fas fa-robot" id="chatbot-fab-icon" aria-hidden="true"></i>
        <span class="chatbot-fab-badge">IA</span>
    </button>
</div>

<script>
(function () {
    var root = document.getElementById('medlink-chatbot');
    if (!root) return;

    var endpoint   = root.getAttribute('data-endpoint');
    var uiLang     = root.getAttribute('data-lang') || 'fr';
    var errText    = root.getAttribute('data-err') || 'Error';
    var toggleBtn  = document.getElementById('chatbot-toggle');
    var fabIcon    = document.getElementById('chatbot-fab-icon');
    var panel      = document.getElementById('chatbot-panel');
    var closeBtn   = document.getElementById('chatbot-close');
    var resetBtn   = document.getElementById('chatbot-reset');
    var messagesEl = document.getElementById('chatbot-messages');
    var suggEl     = document.getElementById('chatbot-suggestions');
    var form       = document.getElementById('chatbot-form');
    var input      = document.getElementById('chatbot-input');
    var sendBtn    = document.getElementById('chatbot-send');

    var STORAGE_KEY = 'medlink_don_chatbot_history_v1';
    var LANG_KEY    = 'medlink_don_chatbot_lang_v1';
    var OPEN_KEY    = 'medlink_don_chatbot_open_v1';
    var isSending   = false;
    var history     = [];

    var WELCOME = <?= json_encode($chatWelcome, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function loadState() {
        try {
            var prevLang = sessionStorage.getItem(LANG_KEY);
            var saved    = sessionStorage.getItem(STORAGE_KEY);
            if (saved) {
                var parsed = JSON.parse(saved);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    history = parsed;
                    if (prevLang && prevLang !== uiLang && history.length === 1 && history[0].role === 'bot') {
                        history = [WELCOME];
                    }
                }
            }
            sessionStorage.setItem(LANG_KEY, uiLang);
        } catch (e) {
            history = [];
        }

        if (history.length === 0) {
            history = [WELCOME];
        }

        renderAll();

        try {
            if (sessionStorage.getItem(OPEN_KEY) === '1') {
                openPanel(false);
            }
        } catch (e) {}
    }

    function saveHistory() {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(history.slice(-30)));
        } catch (e) {}
    }

    function openPanel(focusInput) {
        panel.hidden = false;
        toggleBtn.setAttribute('aria-expanded', 'true');
        toggleBtn.classList.add('is-open');
        if (fabIcon) fabIcon.className = 'fas fa-times';
        try { sessionStorage.setItem(OPEN_KEY, '1'); } catch (e) {}
        scrollToBottom();
        if (focusInput !== false) {
            setTimeout(function () { input.focus(); }, 50);
        }
    }

    function closePanel() {
        panel.hidden = true;
        toggleBtn.setAttribute('aria-expanded', 'false');
        toggleBtn.classList.remove('is-open');
        if (fabIcon) fabIcon.className = 'fas fa-robot';
        try { sessionStorage.setItem(OPEN_KEY, '0'); } catch (e) {}
    }

    function scrollToBottom() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function renderAll() {
        messagesEl.innerHTML = '';
        var lastBotSuggestions = WELCOME.suggestions;

        history.forEach(function (msg) {
            appendMessageNode(msg);
            if (msg.role === 'bot' && Array.isArray(msg.suggestions)) {
                lastBotSuggestions = msg.suggestions;
            }
        });

        renderSuggestions(lastBotSuggestions);
        scrollToBottom();
    }

    function appendMessageNode(msg) {
        var row = document.createElement('div');
        row.className = 'chat-msg ' + (msg.role === 'user' ? 'chat-msg-user' : 'chat-msg-bot');

        var bubble = document.createElement('div');
        bubble.className = 'chat-bubble';
        if (/[\u0600-\u06FF]/.test(String(msg.text || ''))) {
            bubble.setAttribute('dir', 'rtl');
        } else {
            bubble.setAttribute('dir', 'ltr');
        }

        var lines = String(msg.text || '').split('\n');
        lines.forEach(function (line, idx) {
            if (idx > 0) bubble.appendChild(document.createElement('br'));
            bubble.appendChild(document.createTextNode(line));
        });

        if (Array.isArray(msg.items) && msg.items.length > 0) {
            var list = document.createElement('div');
            list.className = 'chat-items';

            msg.items.forEach(function (it) {
                var card = document.createElement('a');
                card.className = 'chat-item-card';
                card.href = it.url || '#';

                var top = document.createElement('div');
                top.className = 'chat-item-top';

                var title = document.createElement('strong');
                title.textContent = it.title || '';
                top.appendChild(title);

                if (it.statusLabel) {
                    var badge = document.createElement('span');
                    badge.className = 'status-pill ' + (it.status ? 'st-' + it.status : 'chat-badge-neutral');
                    badge.textContent = it.statusLabel;
                    top.appendChild(badge);
                }

                card.appendChild(top);

                if (it.meta) {
                    var meta = document.createElement('span');
                    meta.className = 'chat-item-meta';
                    meta.textContent = it.meta;
                    card.appendChild(meta);
                }

                list.appendChild(card);
            });

            bubble.appendChild(list);
        }

        if (Array.isArray(msg.links) && msg.links.length > 0) {
            var linksWrap = document.createElement('div');
            linksWrap.className = 'chat-links';

            msg.links.forEach(function (lnk) {
                var a = document.createElement('a');
                a.className = 'chat-link-btn';
                a.href = lnk.url || '#';
                a.textContent = lnk.label || 'Voir';
                linksWrap.appendChild(a);
            });

            bubble.appendChild(linksWrap);
        }

        row.appendChild(bubble);
        messagesEl.appendChild(row);
    }

    function renderSuggestions(suggestions) {
        suggEl.innerHTML = '';
        if (!Array.isArray(suggestions) || suggestions.length === 0) return;

        suggestions.forEach(function (label) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'chat-chip';
            btn.textContent = label;
            btn.addEventListener('click', function () {
                sendMessage(label);
            });
            suggEl.appendChild(btn);
        });
    }

    function showTyping() {
        var row = document.createElement('div');
        row.className = 'chat-msg chat-msg-bot';
        row.id = 'chatbot-typing-row';

        var bubble = document.createElement('div');
        bubble.className = 'chat-bubble chat-typing';
        for (var i = 0; i < 3; i++) {
            bubble.appendChild(document.createElement('span'));
        }
        row.appendChild(bubble);
        messagesEl.appendChild(row);
        scrollToBottom();
    }

    function removeTyping() {
        var row = document.getElementById('chatbot-typing-row');
        if (row && row.parentNode) row.parentNode.removeChild(row);
    }

    function sendMessage(text) {
        var trimmed = String(text || '').trim();
        if (!trimmed || isSending) return;

        isSending = true;
        sendBtn.disabled = true;
        input.value = '';

        var userMsg = { role: 'user', text: trimmed };
        history.push(userMsg);
        appendMessageNode(userMsg);
        saveHistory();
        showTyping();

        fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ message: trimmed })
        })
        .then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(function (data) {
            removeTyping();
            var botMsg = {
                role: 'bot',
                text: data.reply || errText,
                items: Array.isArray(data.items) ? data.items : [],
                links: Array.isArray(data.links) ? data.links : [],
                suggestions: Array.isArray(data.suggestions) ? data.suggestions : []
            };
            history.push(botMsg);
            appendMessageNode(botMsg);
            renderSuggestions(botMsg.suggestions);
            saveHistory();
            scrollToBottom();
        })
        .catch(function () {
            removeTyping();
            var errMsg = {
                role: 'bot',
                text: errText,
                items: [],
                links: [],
                suggestions: WELCOME.suggestions
            };
            history.push(errMsg);
            appendMessageNode(errMsg);
            renderSuggestions(errMsg.suggestions);
            saveHistory();
            scrollToBottom();
        })
        .finally(function () {
            isSending = false;
            sendBtn.disabled = false;
            input.focus();
        });
    }

    toggleBtn.addEventListener('click', function () {
        if (panel.hidden) openPanel(true);
        else closePanel();
    });

    closeBtn.addEventListener('click', closePanel);

    resetBtn.addEventListener('click', function () {
        history = [WELCOME];
        saveHistory();
        renderAll();
        input.focus();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendMessage(input.value);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.hidden) {
            closePanel();
        }
    });

    loadState();
})();
</script>
