(function () {
  const fab = document.getElementById('mlChatFab');
  const box = document.getElementById('mlChatBox');
  const closeBtn = document.getElementById('mlChatClose');
  const form = document.getElementById('mlChatForm');
  const input = document.getElementById('mlChatInput');
  const messages = document.getElementById('mlChatMessages');

  if (!fab || !box || !form || !input || !messages) return;

  const endpoint = form.getAttribute('data-endpoint');

  function appendMsg(text, who) {
    const div = document.createElement('div');
    div.className = 'ml-chat-msg ' + who;
    div.textContent = text;
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
    return div;
  }

  fab.addEventListener('click', () => {
    box.classList.toggle('open');
    if (box.classList.contains('open')) input.focus();
  });

  if (closeBtn) {
    closeBtn.addEventListener('click', () => box.classList.remove('open'));
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text) return;

    appendMsg(text, 'user');
    input.value = '';
    const typing = appendMsg('Réflexion en cours...', 'bot');

    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: text })
      });
      const data = await res.json();
      typing.textContent = data.reply || data.error || 'Désolé, une erreur est survenue.';
    } catch (err) {
      typing.textContent = 'Impossible de joindre l\'assistant pour le moment.';
    }
  });
})();
