(function () {
  // Navbar principale MEDLINK (Photo 5) : menu mobile & dropdown Pages
  const mlMobileToggle = document.getElementById('mlMobileToggle');
  const mlNavCollapse = document.getElementById('mlNavCollapse');
  if (mlMobileToggle && mlNavCollapse) {
    mlMobileToggle.addEventListener('click', function () {
      const open = mlNavCollapse.classList.toggle('open');
      mlMobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  const mlDropdownWrap = document.getElementById('mlModulesDropdown');
  const mlDropdownToggle = document.getElementById('mlModulesToggle');
  if (mlDropdownWrap && mlDropdownToggle) {
    mlDropdownToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = mlDropdownWrap.classList.toggle('open');
      mlDropdownToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!mlDropdownWrap.contains(e.target)) {
        mlDropdownWrap.classList.remove('open');
        mlDropdownToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // Menu mobile (sans sidebar)
  const topNav = document.getElementById('foTopNav');
  const burgerBtns = document.querySelectorAll('[data-topnav-toggle]');

  function setTopNav(open) {
    if (!topNav) return;
    topNav.classList.toggle('is-open', open);
    burgerBtns.forEach((b) => b.setAttribute('aria-expanded', open ? 'true' : 'false'));
  }

  burgerBtns.forEach((btn) => {
    btn.addEventListener('click', () => setTopNav(!(topNav && topNav.classList.contains('is-open'))));
  });

  // Dropdown Modules MEDLINK
  const modDropdown = document.getElementById('fo-modules-dropdown');
  const modToggle = document.getElementById('fo-modules-toggle');
  function setDropdown(open) {
    if (!modDropdown || !modToggle) return;
    modDropdown.classList.toggle('is-open', open);
    modToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  if (modToggle && modDropdown) {
    modToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      setDropdown(!modDropdown.classList.contains('is-open'));
    });
    document.addEventListener('click', (e) => {
      if (!modDropdown.contains(e.target)) setDropdown(false);
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      setDropdown(false);
      setTopNav(false);
    }
  });

  // Carrousel circulaire sur la page d'accueil
  const carousel = document.getElementById('fo-hero-carousel');
  if (!carousel) return;

  let slides = [];
  try {
    slides = JSON.parse(carousel.getAttribute('data-slides') || '[]');
  } catch (e) {
    slides = [];
  }
  if (!slides.length) return;

  const imgEl = document.getElementById('fo-plate-img');
  const capEl = document.getElementById('fo-plate-caption-text');
  const prevBtn = document.getElementById('fo-plate-prev');
  const nextBtn = document.getElementById('fo-plate-next');
  const playBtn = document.getElementById('fo-plate-play');
  const dots = Array.from(document.querySelectorAll('#fo-plate-dots .fo-dot'));

  let idx = 0;
  let playing = true;
  let timer = null;

  function render(i) {
    idx = (i + slides.length) % slides.length;
    const item = slides[idx];
    if (imgEl && item.src) {
      imgEl.src = item.src;
      imgEl.alt = item.label || '';
    }
    if (capEl) capEl.textContent = item.label || '';
    dots.forEach((d, di) => d.classList.toggle('is-active', di === idx));
  }

  function startTimer() {
    stopTimer();
    if (!playing) return;
    timer = setInterval(() => render(idx + 1), 4500);
  }

  function stopTimer() {
    if (timer) {
      clearInterval(timer);
      timer = null;
    }
  }

  if (prevBtn) prevBtn.addEventListener('click', () => { render(idx - 1); startTimer(); });
  if (nextBtn) nextBtn.addEventListener('click', () => { render(idx + 1); startTimer(); });
  dots.forEach((dot, di) => dot.addEventListener('click', () => { render(di); startTimer(); }));

  if (playBtn) {
    playBtn.addEventListener('click', () => {
      playing = !playing;
      playBtn.innerHTML = playing ? '<i class="fas fa-pause" aria-hidden="true"></i>' : '<i class="fas fa-play" aria-hidden="true"></i>';
      playBtn.setAttribute('aria-label', playing ? 'Mettre en pause' : 'Lire');
      if (playing) startTimer(); else stopTimer();
    });
  }

  startTimer();
})();
