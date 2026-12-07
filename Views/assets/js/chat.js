/* Assistant nutrition — widget de discussion du Front Office.
   Toutes les réponses sont insérées avec textContent (jamais innerHTML). */
(function () {
  'use strict';

  var root = document.getElementById('fo-chat');
  if (!root || !window.fetch) return;

  var endpoint = root.getAttribute('data-endpoint');
  var addEndpoint = root.getAttribute('data-add-endpoint');
  var launcher = document.getElementById('fo-chat-launcher');
  var panel = document.getElementById('fo-chat-panel');
  var log = document.getElementById('fo-chat-log');
  var chipsBox = document.getElementById('fo-chat-chips');
  var form = document.getElementById('fo-chat-form');
  var input = document.getElementById('fo-chat-input');
  var closeBtn = document.getElementById('fo-chat-close');
  var resetBtn = document.getElementById('fo-chat-reset');

  var STORE = 'nutrition_chat_v1';
  var SCROLL_KEY = 'nutrition_front_office_scroll_y';
  var MAX_ITEMS = 40;

  var state = { open: false, items: [], chips: [] }; // items : {role:'user', text} | {role:'bot', blocks}
  var busy = false;

  // ---------- Persistance (visite en cours uniquement) ----------
  function save() {
    try { sessionStorage.setItem(STORE, JSON.stringify(state)); } catch (e) {}
  }
  function load() {
    try {
      var raw = sessionStorage.getItem(STORE);
      if (!raw) return;
      var s = JSON.parse(raw);
      if (s && Array.isArray(s.items)) {
        state.open = !!s.open;
        state.items = s.items.slice(-MAX_ITEMS);
        state.chips = Array.isArray(s.chips) ? s.chips : [];
      }
    } catch (e) {}
  }

  // ---------- Construction du DOM ----------
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }
  function safeImage(url) {
    return typeof url === 'string' && /^(https?:\/\/|\/)/.test(url) ? url : '';
  }

  function renderBlock(block) {
    if (block.type === 'advice') {
      var card = el('article', 'fo-chat-advice');
      var src = safeImage(block.image);
      if (src) {
        var img = el('img');
        img.src = src;
        img.alt = '';
        img.loading = 'lazy';
        card.appendChild(img);
      }
      var body = el('div', 'fo-chat-advice-body');
      body.appendChild(el('span', 'fo-chat-advice-tag', block.state || ''));
      body.appendChild(el('h3', null, block.title || ''));
      body.appendChild(el('p', null, block.text || ''));
      if (block.precaution) {
        var note = el('p', 'fo-chat-advice-note');
        note.appendChild(el('strong', null, 'Précaution : '));
        note.appendChild(document.createTextNode(block.precaution));
        body.appendChild(note);
      }
      card.appendChild(body);
      return card;
    }
    return el('div', 'fo-chat-bubble fo-chat-bot', block.text || '');
  }

  function renderItem(item) {
    if (item.role === 'user') {
      var row = el('div', 'fo-chat-row fo-chat-row-user');
      row.appendChild(el('div', 'fo-chat-bubble fo-chat-me', item.text));
      return row;
    }
    var wrap = el('div', 'fo-chat-row fo-chat-row-bot');
    (item.blocks || []).forEach(function (b) { wrap.appendChild(renderBlock(b)); });
    return wrap;
  }

  function scrollDown() { log.scrollTop = log.scrollHeight; }

  function appendItem(item) {
    state.items.push(item);
    if (state.items.length > MAX_ITEMS) state.items.shift();
    log.appendChild(renderItem(item));
    scrollDown();
  }

  function renderChips(chips) {
    state.chips = chips || [];
    chipsBox.textContent = '';
    state.chips.forEach(function (chip) {
      var b = el('button', 'fo-chat-chip' + (chip.action === 'add' ? ' is-primary' : ''), chip.label || '');
      b.type = 'button';
      b.addEventListener('click', function () { onChip(chip); });
      chipsBox.appendChild(b);
    });
  }

  function renderAll() {
    log.textContent = '';
    state.items.forEach(function (it) { log.appendChild(renderItem(it)); });
    renderChips(state.chips);
    scrollDown();
  }

  // ---------- Indicateur de saisie ----------
  var typingNode = null;
  function showTyping() {
    typingNode = el('div', 'fo-chat-row fo-chat-row-bot');
    var b = el('div', 'fo-chat-bubble fo-chat-bot fo-chat-typing');
    b.setAttribute('aria-label', "L'assistant écrit");
    b.appendChild(el('span')); b.appendChild(el('span')); b.appendChild(el('span'));
    typingNode.appendChild(b);
    log.appendChild(typingNode);
    scrollDown();
  }
  function hideTyping() {
    if (typingNode && typingNode.parentNode) typingNode.parentNode.removeChild(typingNode);
    typingNode = null;
  }

  function setBusy(v) {
    busy = v;
    input.disabled = v;
    form.querySelector('button').disabled = v;
    chipsBox.classList.toggle('is-busy', v);
  }

  // ---------- Échanges avec le serveur ----------
  function call(payload) {
    return fetch(endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(payload)
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) {
        if (!res.ok) {
          var msg = data && data.error ? data.error : 'Une erreur est survenue. Veuillez réessayer.';
          throw new Error(msg);
        }
        return data;
      });
    });
  }

  function botError(message) {
    appendItem({ role: 'bot', blocks: [{ type: 'text', text: message }] });
  }

  function request(payload, echo) {
    if (busy) return;
    if (echo) appendItem({ role: 'user', text: echo });
    renderChips([]);
    setBusy(true);
    showTyping();
    call(payload).then(function (data) {
      hideTyping();
      appendItem({ role: 'bot', blocks: data.blocks || [] });
      renderChips(data.chips || []);
    }).catch(function (err) {
      hideTyping();
      var offline = err instanceof TypeError;
      botError(offline ? 'Connexion impossible. Vérifiez votre réseau puis réessayez.' : err.message);
    }).then(function () {
      setBusy(false);
      save();
      if (state.open && !isNarrow()) input.focus();
    });
  }

  function send(text) {
    text = (text || '').trim();
    if (!text) return;
    request({ message: text }, text);
  }

  function isNarrow() { return window.matchMedia('(max-width: 640px)').matches; }

  // ---------- Actions des boutons rapides ----------
  function onChip(chip) {
    if (busy) return;
    if (chip.action === 'add') return addState(chip);
    if (chip.action === 'goto') return goTo(chip.href);
    send(chip.send || chip.label);
  }

  function addState(chip) {
    var id = parseInt(chip.id, 10);
    if (!id) return;
    appendItem({ role: 'user', text: chip.label });
    renderChips([]);
    setBusy(true);
    var body = new URLSearchParams();
    body.set('id_etat_sante', String(id));
    fetch(addEndpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString()
    }).then(function (res) {
      if (!res.ok) throw new Error('add');
      appendItem({ role: 'bot', blocks: [{ type: 'text', text: 'C\'est fait : « ' + String(chip.label).replace(/^Ajouter /, '') + ' » est ajouté. La page se met à jour…' }] });
      save();
      try { sessionStorage.setItem(SCROLL_KEY, String(window.scrollY)); } catch (e) {}
      window.location.reload();
    }).catch(function () {
      botError("Je n'ai pas pu ajouter cet état. Utilisez les boutons de la section « Quel est votre état de santé ? ».");
      setBusy(false);
      save();
    });
  }

  function goTo(href) {
    if (typeof href !== 'string' || href.charAt(0) !== '#') return;
    var tab = document.querySelector('.fo-tab[data-tab="' + href.slice(1).replace(/[^\w-]/g, '') + '"]');
    if (tab) tab.click();   // ouvre l'onglet de l'état avant de défiler
    var target = document.getElementById(href.slice(1));
    if (!target) return;
    if (isNarrow()) setOpen(false);
    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  // ---------- Ouverture / fermeture ----------
  function setOpen(open, focusLauncher) {
    state.open = open;
    panel.hidden = !open;
    launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
    root.classList.toggle('is-open', open);
    document.documentElement.classList.toggle('fo-chat-lock', open && isNarrow());
    if (open) {
      if (!state.items.length) request({ init: true });
      else scrollDown();
      if (!isNarrow()) input.focus();
    } else if (focusLauncher) {
      launcher.focus();
    }
    save();
  }

  launcher.addEventListener('click', function () { setOpen(!state.open); });
  closeBtn.addEventListener('click', function () { setOpen(false, true); });
  resetBtn.addEventListener('click', function () {
    if (busy) return;
    state.items = [];
    state.chips = [];
    renderAll();
    request({ init: true });
  });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var text = input.value;
    if (!text.trim()) return;
    input.value = '';
    send(text);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && state.open) setOpen(false, true);
  });
  window.addEventListener('resize', function () {
    document.documentElement.classList.toggle('fo-chat-lock', state.open && isNarrow());
  });

  // Question posée depuis le formulaire de la page d'accueil : ouvre l'assistant et l'envoie.
  document.addEventListener('fo-chat-ask', function (e) {
    var text = e && e.detail && typeof e.detail.text === 'string' ? e.detail.text.trim() : '';
    if (!text) return;
    if (!state.open) {
      state.open = true;
      panel.hidden = false;
      launcher.setAttribute('aria-expanded', 'true');
      root.classList.add('is-open');
      document.documentElement.classList.toggle('fo-chat-lock', isNarrow());
      scrollDown();
    }
    send(text);
  });

  // ---------- Démarrage ----------
  load();
  root.hidden = false;
  renderAll();
  if (state.open) {
    panel.hidden = false;
    launcher.setAttribute('aria-expanded', 'true');
    root.classList.add('is-open');
    document.documentElement.classList.toggle('fo-chat-lock', isNarrow());
    if (!state.items.length) request({ init: true });
  }
})();
