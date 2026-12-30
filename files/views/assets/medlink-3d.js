// MEDLINK — animations 3D légères, communes à tout le site.
(() => {
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const CARDS = '.card, .home-cards > *, .vx-card, .adm-card, .bo-kpi-card, .stat-card, .og-card, .med-card, .mod-card, .kpi-card, .stat-item, .fo-pillar-card, .choice-card, .vx-report-card';

  // Les cartes montent en pivotant quand elles arrivent à l'écran, puis suivent la souris.
  const seen = new IntersectionObserver((entries) => entries.filter((e) => e.isIntersecting).forEach((e, i) => {
    seen.unobserve(e.target);
    e.target.style.animationDelay = Math.min(i, 8) * 70 + 'ms';
    e.target.classList.add('mlk-rise');
    e.target.addEventListener('animationend', () => e.target.classList.remove('mlk-rise'), { once: true });
  }), { threshold: .15 });

  const tilt = (card) => {
    // pas d'inclinaison sur les grands blocs : formulaires et tableaux restent stables
    if (card.querySelector('table, form, canvas, input, select, textarea') || card.offsetWidth > 560 || card.offsetHeight > 640) return;
    card.classList.add('mlk-tilt');
    card.addEventListener('pointermove', (ev) => {
      if (ev.pointerType !== 'mouse') return;
      const r = card.getBoundingClientRect();
      const x = (ev.clientX - r.left) / r.width - .5, y = (ev.clientY - r.top) / r.height - .5;
      card.style.transform = `perspective(900px) rotateX(${-y * 8}deg) rotateY(${x * 10}deg) translateY(-4px)`;
    });
    card.addEventListener('pointerleave', () => { card.style.transform = ''; });
  };

  // Double hélice d'ADN en points, dessinée en perspective.
  function helix(host, style) {
    const canvas = document.createElement('canvas');
    canvas.className = 'mlk-helix';
    canvas.setAttribute('aria-hidden', 'true');
    Object.assign(canvas.style, style);
    if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
    host.appendChild(canvas);
    const ctx = canvas.getContext('2d');
    let frame = 0;
    const draw = (now) => {
      const w = canvas.clientWidth, h = canvas.clientHeight;
      if (canvas.width !== w * 2) { canvas.width = w * 2; canvas.height = h * 2; }
      ctx.setTransform(2, 0, 0, 2, 0, 0);
      ctx.clearRect(0, 0, w, h);
      const dot = (x, z, y, size, color) => {
        const k = 1 / (1 - z * .28);
        ctx.globalAlpha = .25 + .55 * (z + 1) / 2;
        ctx.fillStyle = color;
        ctx.beginPath(); ctx.arc(w / 2 + x * w * .34 * k, y, size * k, 0, 6.3); ctx.fill();
      };
      for (let i = 0; i < 34; i++) {
        const a = i * .38 + now * .0009, y = 6 + i * (h - 12) / 33;
        const x = Math.cos(a), z = Math.sin(a);
        dot(x, z, y, 2.6, '#c9d4b8'); dot(-x, -z, y, 2.6, '#7fa8a3');
        if (i % 3 === 0) for (let s = 1; s < 6; s++) { const t = 1 - s / 3; dot(x * t, z * t, y, 1.1, '#f0e5c8'); }
      }
      frame = requestAnimationFrame(draw);
    };
    new IntersectionObserver(([e]) => {
      cancelAnimationFrame(frame);
      if (e.isIntersecting) frame = requestAnimationFrame(draw);
    }).observe(canvas);
  }

  const start = () => {
    document.querySelectorAll(CARDS).forEach((card) => { tilt(card); if (!card.classList.contains('ml-reveal')) seen.observe(card); });
    const footer = document.querySelector('#mlc-footer');
    if (footer && innerWidth > 1340) helix(footer, { top: '20px', bottom: '20px', height: 'calc(100% - 40px)', width: '70px', insetInlineEnd: '18px' });
    if (/login|register|forgot|reset/i.test(location.pathname) && innerWidth > 900) {
      helix(document.body, { position: 'fixed', top: '8vh', left: '5vw', width: '110px', height: '84vh' });
    }
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
