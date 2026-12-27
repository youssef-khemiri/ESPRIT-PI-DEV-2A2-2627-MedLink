
(function () {
  const root = document.getElementById('medicare-chatbot');
  if (!root) return;

  const endpoint = root.getAttribute('data-endpoint');
  const toggleBtn = document.getElementById('medicare-chat-toggle');
  const topbarBtn = document.getElementById('medicare-topbar-chat-btn');
  const closeBtn = document.getElementById('medicare-chat-close');
  const clearBtn = document.getElementById('medicare-chat-clear');
  const panel = document.getElementById('medicare-chat-panel');
  const hint = document.getElementById('medicare-chat-hint');
  const messagesEl = document.getElementById('medicare-chat-messages');
  const suggestionsEl = document.getElementById('medicare-chat-suggestions');
  const form = document.getElementById('medicare-chat-form');
  const input = document.getElementById('medicare-chat-input');
  const sendBtn = document.getElementById('medicare-chat-send');

  const STORAGE_KEY = 'medicare_chat_history_v1';
  const OPEN_KEY = 'medicare_chat_open_v1';

  const DEFAULT_SUGGESTIONS = [
    'Aide à créer ma demande',
    'Quel type d\'assistance choisir ?',
    'Ajouter un patient',
    'C\'est une urgence'
  ];

  const WELCOME_MSG = {
    role: 'bot',
    text: "Bonjour ! Je suis l'assistant IA MEDLINK.\nPosez-moi vos questions sur tout le portail : patients, demandes d'assistance, carte GPS, notifications, mode senior, langues ou modules.",
    links: [],
    urgent: false
  };

  let history = loadHistory();
  let isSending = false;

  function loadHistory() {
    try {
      const raw = sessionStorage.getItem(STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed) && parsed.length > 0) {
          return parsed.slice(-30);
        }
      }
    } catch (e) {}

    return [WELCOME_MSG];
  }

  function saveHistory() {
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify(history.slice(-30)));
    } catch (e) {}
  }

  function setOpen(open) {
    if (open) {
      panel.hidden = false;
      root.classList.add('is-open');
      toggleBtn.setAttribute('aria-expanded', 'true');

      if (hint) hint.style.display = 'none';

      try {
        sessionStorage.setItem(OPEN_KEY, '1');
      } catch (e) {}

      scrollToBottom();
      setTimeout(() => input.focus(), 60);

    } else {
      panel.hidden = true;
      root.classList.remove('is-open');
      toggleBtn.setAttribute('aria-expanded', 'false');

      try {
        sessionStorage.setItem(OPEN_KEY, '0');
      } catch (e) {}
    }
  }

  function scrollToBottom() {
    messagesEl.scrollTop = messagesEl.scrollHeight;
  }

  function renderTextWithLineBreaks(container, text) {
    const lines = String(text || '').split('\n');

    lines.forEach((line, idx) => {
      if (idx > 0) {
        container.appendChild(document.createElement('br'));
      }

      container.appendChild(document.createTextNode(line));
    });
  }

  function renderMessages() {
    messagesEl.innerHTML = '';

    history.forEach((item) => {
      const row = document.createElement('div');

      row.className =
        'mc-msg ' +
        (item.role === 'user' ? 'mc-msg-user' : 'mc-msg-bot') +
        (item.urgent ? ' mc-msg-urgent' : '');

      const bubble = document.createElement('div');
      bubble.className = 'mc-msg-bubble';

      renderTextWithLineBreaks(bubble, item.text);

      if (Array.isArray(item.links) && item.links.length > 0) {
        const linksWrap = document.createElement('div');
        linksWrap.className = 'mc-msg-links';

        item.links.forEach((lnk) => {
          if (!lnk || !lnk.url || !lnk.label) return;

          const a = document.createElement('a');
          a.className = 'mc-chat-link';
          a.href = lnk.url;
          a.textContent = lnk.label;

          linksWrap.appendChild(a);
        });

        bubble.appendChild(linksWrap);
      }

      row.appendChild(bubble);
      messagesEl.appendChild(row);
    });

    scrollToBottom();
  }

  function renderSuggestions(list) {
    suggestionsEl.innerHTML = '';

    const items =
      Array.isArray(list) && list.length > 0
        ? list
        : DEFAULT_SUGGESTIONS;

    items.slice(0, 4).forEach((label) => {
      const btn = document.createElement('button');

      btn.type = 'button';
      btn.className = 'mc-chip';
      btn.textContent = label;

      btn.addEventListener('click', () => {
        if (!isSending) sendMessage(label);
      });

      suggestionsEl.appendChild(btn);
    });
  }

  function showTyping() {
    const row = document.createElement('div');
    row.className = 'mc-msg mc-msg-bot mc-typing-row';
    row.id = 'medicare-typing';

    const bubble = document.createElement('div');
    bubble.className = 'mc-msg-bubble mc-typing';
    bubble.innerHTML = '<span></span><span></span><span></span>';

    row.appendChild(bubble);
    messagesEl.appendChild(row);

    scrollToBottom();
  }

  function hideTyping() {
    const el = document.getElementById('medicare-typing');
    if (el) el.remove();
  }

  async function sendMessage(text) {
    const clean = String(text || '').trim();

    if (!clean || isSending) return;

    isSending = true;
    input.value = '';
    sendBtn.disabled = true;

    const userMsg = {
      role: 'user',
      text: clean
    };

    history.push(userMsg);
    saveHistory();
    renderMessages();
    showTyping();

    try {
      const apiHistory = history.slice(-8, -1).map((m) => ({
        role: m.role === 'user' ? 'user' : 'bot',
        text: m.text
      }));

      const res = await fetch(endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          message: clean,
          history: apiHistory
        })
      });

      if (!res.ok) {
        throw new Error('HTTP ' + res.status);
      }

      const data = await res.json();

      hideTyping();

      const botMsg = {
        role: 'bot',
        text: data.reply || "Désolé, je n'ai pas pu formuler de réponse.",
        links: Array.isArray(data.links) ? data.links : [],
        urgent: Boolean(data.urgent)
      };

      history.push(botMsg);
      saveHistory();
      renderMessages();
      renderSuggestions(data.suggestions);

    } catch (err) {
      hideTyping();

      history.push({
        role: 'bot',
        text: "Le service de chat est momentanément indisponible. Vérifiez que le serveur XAMPP (Apache/MySQL) est démarré.",
        links: [],
        urgent: false
      });

      saveHistory();
      renderMessages();

    } finally {
      isSending = false;
      sendBtn.disabled = false;
      input.focus();
    }
  }

  toggleBtn.addEventListener('click', () => {
    setOpen(panel.hidden);
  });

  if (topbarBtn) {
    topbarBtn.addEventListener('click', () => {
      setOpen(true);
    });
  }

  closeBtn.addEventListener('click', () => {
    setOpen(false);
  });

  clearBtn.addEventListener('click', () => {
    history = [WELCOME_MSG];
    saveHistory();
    renderMessages();
    renderSuggestions(DEFAULT_SUGGESTIONS);
    input.focus();
  });

  if (hint) {
    hint.addEventListener('click', () => setOpen(true));
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    sendMessage(input.value);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !panel.hidden) {
      setOpen(false);
    }
  });

  renderMessages();
  renderSuggestions(DEFAULT_SUGGESTIONS);

  try {
    if (sessionStorage.getItem(OPEN_KEY) === '1') {
      setOpen(true);
    }
  } catch (e) {}

})();
