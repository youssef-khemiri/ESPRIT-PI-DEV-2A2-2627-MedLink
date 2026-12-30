document.addEventListener('DOMContentLoaded', () => {
  const csrfMeta = document.querySelector('meta[name="apple-csrf"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';

  // 1. Chatbot flottant déplaçable (Espace patient)
  const toggle = document.getElementById('chatToggle');
  const panel = document.getElementById('chatPanel');
  const close = document.getElementById('chatClose');
  const form = document.getElementById('chatForm');
  const input = document.getElementById('chatInput');
  const messages = document.getElementById('chatMessages');
  const widget = document.getElementById('appleChat');
  const drag = document.getElementById('chatDrag');

  if (toggle && panel) {
    toggle.addEventListener('click', () => {
      panel.hidden = !panel.hidden;
      toggle.setAttribute('aria-expanded', String(!panel.hidden));
      if (!panel.hidden) {
        input?.focus();
      }
    });
    close?.addEventListener('click', () => {
      panel.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
    });
  }

  const history = [];
  const addMessage = (text, cls) => {
    if (!messages) return null;
    const p = document.createElement('p');
    p.className = cls;
    p.textContent = text;
    messages.appendChild(p);
    messages.scrollTop = messages.scrollHeight;
    return p;
  };

  input?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      form?.requestSubmit();
    }
  });

  form?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const message = input?.value.trim() || '';
    if (!message) return;

    addMessage(message, 'user-message');
    if (input) input.value = '';
    const wait = addMessage('L’assistant réfléchit…', 'bot-message');

    try {
      const res = await fetch('chat_api.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({ message, history, mode: window.appleChatMode || 'parler' }),
      });
      const data = await res.json();
      if (wait) {
        wait.textContent = data.reply || data.error || 'Je ne peux pas répondre pour le moment.';
      }
      if (data.reply) {
        history.push({ role: 'user', content: message }, { role: 'assistant', content: data.reply });
        if (history.length > 16) {
          history.splice(0, history.length - 16);
        }
      }
    } catch (_) {
      if (wait) {
        wait.textContent = 'Le service IA est indisponible. Réessayez plus tard.';
      }
    }
    if (messages) {
      messages.scrollTop = messages.scrollHeight;
    }
  });

  if (widget && drag) {
    let active = false;
    let sx = 0;
    let sy = 0;
    let left = 0;
    let top = 0;

    drag.addEventListener('pointerdown', (e) => {
      if (e.target.closest('button')) return;
      active = true;
      const r = widget.getBoundingClientRect();
      sx = e.clientX;
      sy = e.clientY;
      left = r.left;
      top = r.top;
      drag.setPointerCapture(e.pointerId);
    });

    drag.addEventListener('pointermove', (e) => {
      if (!active) return;
      const x = Math.max(8, Math.min(window.innerWidth - widget.offsetWidth - 8, left + e.clientX - sx));
      const y = Math.max(8, Math.min(window.innerHeight - widget.offsetHeight - 8, top + e.clientY - sy));
      widget.style.left = x + 'px';
      widget.style.top = y + 'px';
      widget.style.right = 'auto';
      widget.style.bottom = 'auto';
    });

    const stopDrag = () => { active = false; };
    drag.addEventListener('pointerup', stopDrag);
    drag.addEventListener('pointercancel', stopDrag);
  }

  // 2. Aperçu du score en direct sur le questionnaire patient (lecture seule)
  const quizForm = document.getElementById('quizForm');
  const quizPreview = document.getElementById('quizScorePreview');
  if (quizForm && quizPreview) {
    const updateQuizScore = () => {
      const checked = quizForm.querySelectorAll('input[type="radio"]:checked');
      let total = 0;
      checked.forEach((radio) => {
        total += parseInt(radio.value || '0', 10) || 0;
      });
      quizPreview.textContent = total + ' / 18';
    };
    quizForm.addEventListener('change', updateQuizScore);
    updateQuizScore();
  }

  // 3. Aperçu du score calculé dans le formulaire d'administration des bilans
  const testSelect = document.getElementById('test-select');
  const scorePreview = document.getElementById('score-preview');
  if (testSelect && scorePreview) {
    const syncScorePreview = () => {
      const opt = testSelect.options[testSelect.selectedIndex];
      const score = opt ? opt.getAttribute('data-score') : null;
      scorePreview.textContent = score !== null && score !== '' ? score + ' / 18' : '— / 18';
    };
    testSelect.addEventListener('change', syncScorePreview);
    syncScorePreview();
  }

  // 4. Copie contrôlée d'une proposition IA dans le formulaire d'édition (reste en brouillon)
  const applyBtn = document.getElementById('applyAiProposalBtn');
  const proposalBox = document.getElementById('aiProposalBox');
  if (applyBtn && proposalBox) {
    applyBtn.addEventListener('click', () => {
      const stress = document.getElementById('field-niveaustress');
      const etat = document.getElementById('field-etatpsychologique');
      const interp = document.getElementById('field-interpretation');
      const reco = document.getElementById('field-recommandation');
      if (stress) stress.value = proposalBox.dataset.stress || '';
      if (etat) etat.value = proposalBox.dataset.etat || '';
      if (interp) interp.value = proposalBox.dataset.interp || '';
      if (reco) reco.value = proposalBox.dataset.reco || '';
    });
  }

  // 5. Menu mobile de la navbar administration
  const mobileBtn = document.getElementById('vxMobileNavBtn');
  const navLinks = document.getElementById('vxNavLinks');
  if (mobileBtn && navLinks) {
    mobileBtn.addEventListener('click', () => {
      const open = navLinks.classList.toggle('is-open');
      mobileBtn.setAttribute('aria-expanded', String(open));
    });
  }

  // 6. Filtres en direct sur Gestion des tests
  const testsTable = document.getElementById('vxTestsTable');
  const testSearch = document.getElementById('vxTestSearchInput');
  const testDate = document.getElementById('vxTestDateInput');
  const testScoreWrap = document.getElementById('vxTestScoreFilters');
  if (testsTable) {
    let activeScore = 'all';
    const applyTestFilters = () => {
      const q = (testSearch?.value || '').trim().toLowerCase();
      const dt = testDate?.value || '';
      testsTable.querySelectorAll('tbody tr[data-score-level]').forEach((row) => {
        const matchScore =
          activeScore === 'all' ||
          (activeScore === 'pending' && row.dataset.hasBilan === '0') ||
          row.dataset.scoreLevel === activeScore;
        const matchDate = !dt || row.dataset.date === dt;
        const matchText = !q || (row.dataset.search || '').includes(q);
        row.style.display = matchScore && matchDate && matchText ? '' : 'none';
      });
    };
    testScoreWrap?.querySelectorAll('[data-filter-score]').forEach((btn) => {
      btn.addEventListener('click', () => {
        testScoreWrap.querySelectorAll('.vx-filter-btn').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        activeScore = btn.getAttribute('data-filter-score') || 'all';
        applyTestFilters();
      });
    });
    testSearch?.addEventListener('input', applyTestFilters);
    testDate?.addEventListener('change', applyTestFilters);
    applyTestFilters();
  }

  // 7. Filtres en direct sur Gestion des bilans
  const bilansTable = document.getElementById('vxBilansTable');
  const bilanSearch = document.getElementById('vxBilanSearchInput');
  const bilanFilterWrap = document.getElementById('vxBilanFilters');
  if (bilansTable) {
    let activeFilter = 'all';
    const applyBilanFilters = () => {
      const q = (bilanSearch?.value || '').trim().toLowerCase();
      bilansTable.querySelectorAll('tbody tr[data-statut]').forEach((row) => {
        const matchFilter =
          activeFilter === 'all' ||
          row.dataset.statut === activeFilter ||
          row.dataset.origine === activeFilter ||
          (activeFilter === 'review' && row.dataset.review === '1');
        const matchText = !q || (row.dataset.search || '').includes(q);
        row.style.display = matchFilter && matchText ? '' : 'none';
      });
    };
    bilanFilterWrap?.querySelectorAll('[data-filter-bilan]').forEach((btn) => {
      btn.addEventListener('click', () => {
        bilanFilterWrap.querySelectorAll('.vx-filter-btn').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        activeFilter = btn.getAttribute('data-filter-bilan') || 'all';
        applyBilanFilters();
      });
    });
    bilanSearch?.addEventListener('input', applyBilanFilters);
    applyBilanFilters();
  }

  // 8. Recherche navbar en direct si un filtre local est présent
  const navSearch = document.getElementById('vxNavbarSearch');
  const navSearchForm = document.getElementById('vxNavbarSearchForm');
  if (navSearch && navSearchForm) {
    navSearch.addEventListener('input', () => {
      if (testSearch) {
        testSearch.value = navSearch.value;
        testSearch.dispatchEvent(new Event('input'));
      } else if (bilanSearch) {
        bilanSearch.value = navSearch.value;
        bilanSearch.dispatchEvent(new Event('input'));
      }
    });
  }

  // 9. Indicateur de chargement lors d'une génération IA
  const aiBanner = document.getElementById('vxAiLoadingBanner');
  document.querySelectorAll('.vx-ai-form').forEach((aiForm) => {
    aiForm.addEventListener('submit', () => {
      if (aiBanner) {
        aiBanner.classList.add('is-active');
      }
      const btn = aiForm.querySelector('button[type="submit"]');
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Génération en cours…';
      }
    });
  });

  // 10. Menu déroulant des notifications administrateur
  const notifWrap = document.getElementById('vxNotifWrap');
  const notifToggle = document.getElementById('vxNotifToggle');
  const notifMenu = document.getElementById('vxNotifMenu');
  if (notifWrap && notifToggle && notifMenu) {
    notifToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = notifMenu.hidden;
      notifMenu.hidden = !willOpen;
      notifToggle.setAttribute('aria-expanded', String(willOpen));
    });
    document.addEventListener('click', (e) => {
      if (!notifWrap.contains(e.target)) {
        notifMenu.hidden = true;
        notifToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }
});
