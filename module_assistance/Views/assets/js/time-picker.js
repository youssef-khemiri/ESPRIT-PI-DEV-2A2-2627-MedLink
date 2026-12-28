(function () {
  const timeInputs = Array.from(document.querySelectorAll('input[type="time"]'));
  if (!timeInputs.length) return;

  const style = document.createElement('style');
  style.textContent = `
    .ml-tp-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(20, 27, 45, 0.42);
      backdrop-filter: blur(3px);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      padding: 16px;
    }
    .ml-tp-backdrop.is-open { display: flex; }
    .ml-tp-card {
      width: 100%;
      max-width: 350px;
      background: #FFFFFF;
      border: 1px solid rgba(23, 59, 63, 0.11);
      border-radius: 24px;
      padding: 24px 22px 22px;
      box-shadow: 0 24px 60px rgba(20, 27, 45, 0.22);
      font-family: 'Inter', system-ui, sans-serif;
      color: #173B3F;
    }
    .ml-tp-top {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 14px;
    }
    .ml-tp-title {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 22px;
      font-weight: 800;
      color: #173B3F;
      margin: 0;
      line-height: 1.15;
    }
    .ml-tp-badge {
      position: relative;
      width: 52px;
      height: 50px;
      background: #C58B65;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #FFFFFF;
      font-size: 20px;
      box-shadow: 0 8px 18px rgba(197, 139, 101, 0.35);
      flex-shrink: 0;
    }
    .ml-tp-badge::before, .ml-tp-badge::after {
      content: '';
      position: absolute;
      top: -5px;
      width: 7px;
      height: 10px;
      border-radius: 4px;
      background: #B07550;
    }
    .ml-tp-badge::before { left: 11px; }
    .ml-tp-badge::after { right: 11px; }
    .ml-tp-face {
      position: relative;
      width: 214px;
      height: 214px;
      margin: 10px auto 14px;
      border-radius: 50%;
      background: #F5F1E9;
      border: 1px solid rgba(23, 59, 63, 0.11);
    }
    .ml-tp-ticks {
      position: absolute;
      inset: 5px;
      border-radius: 50%;
      border: 2px dashed rgba(23, 59, 63, 0.16);
      pointer-events: none;
    }
    .ml-tp-dot {
      position: absolute;
      left: 50%;
      top: 50%;
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #C58B65;
      transform: translate(-50%, -50%);
      z-index: 4;
    }
    .ml-tp-hand-h {
      position: absolute;
      left: 50%;
      top: 50%;
      width: 3px;
      height: 62px;
      background: #C58B65;
      border-radius: 999px;
      transform-origin: 50% 100%;
      transform: translate(-50%, -100%) rotate(0deg);
      z-index: 2;
      transition: transform .2s ease;
    }
    .ml-tp-hand-m {
      position: absolute;
      left: 50%;
      top: 50%;
      width: 2px;
      height: 78px;
      background: rgba(197, 139, 101, 0.45);
      border-radius: 999px;
      transform-origin: 50% 100%;
      transform: translate(-50%, -100%) rotate(0deg);
      z-index: 1;
      transition: transform .2s ease;
    }
    .ml-tp-num {
      position: absolute;
      left: 50%;
      top: 50%;
      width: 30px;
      height: 30px;
      margin: -15px 0 0 -15px;
      border-radius: 50%;
      border: none;
      background: transparent;
      font-size: 13px;
      font-weight: 700;
      color: #173B3F;
      cursor: pointer;
      z-index: 3;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: inherit;
    }
    .ml-tp-num:hover { background: rgba(197, 139, 101, 0.18); }
    .ml-tp-num.is-active { background: #C58B65; color: #FFFFFF; }
    .ml-tp-sub {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 14px;
      flex-wrap: wrap;
    }
    .ml-tp-group { display: flex; gap: 4px; }
    .ml-tp-pill {
      padding: 6px 10px;
      border-radius: 10px;
      border: 1px solid rgba(23, 59, 63, 0.12);
      background: #F5F1E9;
      font-size: 12px;
      font-weight: 700;
      color: #173B3F;
      cursor: pointer;
      font-family: inherit;
    }
    .ml-tp-pill.is-active { background: #C58B65; border-color: #C58B65; color: #FFFFFF; }
    .ml-tp-confirm {
      width: 100%;
      padding: 12px 16px;
      border: none;
      border-radius: 14px;
      background: #C58B65;
      color: #FFFFFF;
      font-weight: 700;
      font-size: 14.5px;
      cursor: pointer;
      font-family: inherit;
      box-shadow: 0 8px 18px rgba(197, 139, 101, 0.3);
    }
    .ml-tp-confirm:hover { background: #B07550; }
  `;
  document.head.appendChild(style);

  const backdrop = document.createElement('div');
  backdrop.className = 'ml-tp-backdrop';
  backdrop.innerHTML = `
    <div class="ml-tp-card" role="dialog" aria-modal="true" aria-label="Choisir un horaire">
      <div class="ml-tp-top">
        <h3 class="ml-tp-title">Choisir un horaire</h3>
        <div class="ml-tp-badge" aria-hidden="true">🕒</div>
      </div>
      <div class="ml-tp-face">
        <div class="ml-tp-ticks"></div>
        <div class="ml-tp-hand-m"></div>
        <div class="ml-tp-hand-h"></div>
        <div class="ml-tp-dot"></div>
        ${Array.from({ length: 12 }, (_, i) => `<button type="button" class="ml-tp-num" data-hour="${i + 1}">${i + 1}</button>`).join('')}
      </div>
      <div class="ml-tp-sub">
        <div class="ml-tp-group">
          ${[0, 15, 30, 45].map((m) => `<button type="button" class="ml-tp-pill ml-tp-min" data-min="${m}">${String(m).padStart(2, '0')}</button>`).join('')}
        </div>
        <div class="ml-tp-group">
          <button type="button" class="ml-tp-pill ml-tp-ampm" data-ampm="am">AM</button>
          <button type="button" class="ml-tp-pill ml-tp-ampm" data-ampm="pm">PM</button>
        </div>
      </div>
      <button type="button" class="ml-tp-confirm">Confirmer</button>
    </div>
  `;
  document.body.appendChild(backdrop);

  const handH = backdrop.querySelector('.ml-tp-hand-h');
  const handM = backdrop.querySelector('.ml-tp-hand-m');
  const numBtns = backdrop.querySelectorAll('.ml-tp-num');
  const minBtns = backdrop.querySelectorAll('.ml-tp-min');
  const ampmBtns = backdrop.querySelectorAll('.ml-tp-ampm');
  const confirmBtn = backdrop.querySelector('.ml-tp-confirm');

  const radius = 82;
  numBtns.forEach((btn) => {
    const hVal = parseInt(btn.getAttribute('data-hour'), 10);
    const angleRad = ((hVal * 30) - 90) * (Math.PI / 180);
    btn.style.transform = `translate(${(Math.cos(angleRad) * radius).toFixed(1)}px, ${(Math.sin(angleRad) * radius).toFixed(1)}px)`;
  });

  let activeInput = null;
  let hour = 9;
  let minute = 0;
  let ampm = 'am';

  function render() {
    handH.style.transform = `translate(-50%, -100%) rotate(${(hour % 12) * 30}deg)`;
    handM.style.transform = `translate(-50%, -100%) rotate(${minute * 6}deg)`;
    numBtns.forEach((b) => b.classList.toggle('is-active', parseInt(b.getAttribute('data-hour'), 10) === hour));
    minBtns.forEach((b) => b.classList.toggle('is-active', parseInt(b.getAttribute('data-min'), 10) === minute));
    ampmBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-ampm') === ampm));
  }

  function openFor(input) {
    activeInput = input;
    const val = (input.value || '').trim();
    if (/^\d{1,2}:\d{2}$/.test(val)) {
      const [hStr, mStr] = val.split(':');
      const h24 = parseInt(hStr, 10);
      minute = Math.round(parseInt(mStr, 10) / 15) * 15;
      if (minute >= 60) minute = 45;
      ampm = h24 >= 12 ? 'pm' : 'am';
      hour = h24 % 12;
      if (hour === 0) hour = 12;
    } else {
      hour = 9;
      minute = 0;
      ampm = 'am';
    }
    render();
    backdrop.classList.add('is-open');
  }

  numBtns.forEach((b) => b.addEventListener('click', () => {
    hour = parseInt(b.getAttribute('data-hour'), 10);
    render();
  }));
  minBtns.forEach((b) => b.addEventListener('click', () => {
    minute = parseInt(b.getAttribute('data-min'), 10);
    render();
  }));
  ampmBtns.forEach((b) => b.addEventListener('click', () => {
    ampm = b.getAttribute('data-ampm') || 'am';
    render();
  }));

  confirmBtn.addEventListener('click', () => {
    if (activeInput) {
      let h24 = hour % 12;
      if (ampm === 'pm') h24 += 12;
      activeInput.value = String(h24).padStart(2, '0') + ':' + String(minute).padStart(2, '0');
      activeInput.dispatchEvent(new Event('change', { bubbles: true }));
    }
    backdrop.classList.remove('is-open');
  });

  backdrop.addEventListener('click', (e) => {
    if (e.target === backdrop) backdrop.classList.remove('is-open');
  });

  timeInputs.forEach((inp) => {
    inp.readOnly = true;
    inp.style.cursor = 'pointer';
    inp.addEventListener('click', (e) => {
      e.preventDefault();
      openFor(inp);
    });
    inp.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openFor(inp);
      }
    });
  });
})();
