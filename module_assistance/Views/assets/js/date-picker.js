(function () {
  const dateInputs = Array.from(document.querySelectorAll('input[type="date"]'));
  if (!dateInputs.length) return;

  const lang = (document.documentElement.lang || 'fr').slice(0, 2);
  const I18N = {
    fr: {
      title: 'Choisir une date',
      confirm: 'Confirmer',
      months: ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'],
      days: ['DIM', 'LUN', 'MAR', 'MER', 'JEU', 'VEN', 'SAM']
    },
    en: {
      title: 'Select Date',
      confirm: 'Confirm',
      months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
      days: ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT']
    },
    ar: {
      title: 'اختر التاريخ',
      confirm: 'تأكيد',
      months: ['جانفي', 'فيفري', 'مارس', 'أفريل', 'ماي', 'جوان', 'جويلية', 'أوت', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
      days: ['أحد', 'إثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت']
    }
  };
  const T = I18N[lang] || I18N.fr;

  const style = document.createElement('style');
  style.textContent = `
    .ml-dp-backdrop {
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
    .ml-dp-backdrop.is-open { display: flex; }
    .ml-dp-card {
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
    .ml-dp-top {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 14px;
    }
    .ml-dp-title {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 23px;
      font-weight: 800;
      color: #173B3F;
      margin: 0 0 12px;
      line-height: 1.15;
    }
    .ml-dp-selects {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }
    .ml-dp-select {
      appearance: none;
      -webkit-appearance: none;
      border: 1px solid rgba(23, 59, 63, 0.11);
      background: #F5F1E9;
      color: #173B3F;
      border-radius: 10px;
      padding: 7px 26px 7px 12px;
      font-family: inherit;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      background-image: linear-gradient(45deg, transparent 50%, #173B3F 50%), linear-gradient(135deg, #173B3F 50%, transparent 50%);
      background-position: calc(100% - 14px) 50%, calc(100% - 9px) 50%;
      background-size: 5px 5px, 5px 5px;
      background-repeat: no-repeat;
    }
    .ml-dp-badge {
      position: relative;
      width: 56px;
      height: 54px;
      background: #C58B65;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #FFFFFF;
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 24px;
      font-weight: 800;
      box-shadow: 0 8px 18px rgba(255, 90, 78, 0.3);
      flex-shrink: 0;
      margin-top: 4px;
    }
    .ml-dp-badge::before,
    .ml-dp-badge::after {
      content: '';
      position: absolute;
      top: -5px;
      width: 7px;
      height: 10px;
      border-radius: 4px;
      background: #B07550;
    }
    .ml-dp-badge::before { left: 12px; }
    .ml-dp-badge::after { right: 12px; }
    .ml-dp-weekdays,
    .ml-dp-grid {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      text-align: center;
      gap: 4px;
    }
    .ml-dp-weekdays {
      margin: 14px 0 8px;
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.04em;
    }
    .ml-dp-weekdays span:first-child { color: #C58B65; }
    .ml-dp-day {
      height: 36px;
      border: none;
      background: transparent;
      border-radius: 10px;
      font-family: inherit;
      font-size: 13px;
      font-weight: 700;
      color: #173B3F;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      position: relative;
      transition: background-color 0.15s ease, color 0.15s ease;
    }
    .ml-dp-day.is-sun { color: #C58B65; }
    .ml-dp-day.is-muted { color: #C2C8D4; font-weight: 600; }
    .ml-dp-day:hover:not(.is-muted) { background: rgba(197, 139, 101, 0.14); color: #C58B65; }
    .ml-dp-day.is-selected {
      color: #C58B65;
      background: rgba(197, 139, 101, 0.14);
      text-decoration: underline;
      text-underline-offset: 4px;
      text-decoration-thickness: 2px;
    }
    .ml-dp-footer {
      margin-top: 18px;
      display: flex;
      justify-content: center;
    }
    .ml-dp-confirm {
      min-width: 148px;
      padding: 11px 28px;
      border: none;
      border-radius: 12px;
      background: #C58B65;
      color: #FFFFFF;
      font-family: inherit;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 8px 20px rgba(255, 90, 78, 0.32);
      transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .ml-dp-confirm:hover { background: #B07550; transform: translateY(-1px); }
    .ml-dp-input-trigger { cursor: pointer; }
  `;
  document.head.appendChild(style);

  const backdrop = document.createElement('div');
  backdrop.className = 'ml-dp-backdrop';
  backdrop.innerHTML = `
    <div class="ml-dp-card" role="dialog" aria-modal="true" aria-label="${T.title}">
      <div class="ml-dp-top">
        <div>
          <h3 class="ml-dp-title">${T.title}</h3>
          <div class="ml-dp-selects">
            <select class="ml-dp-select" id="mlDpMonth" aria-label="Month"></select>
            <select class="ml-dp-select" id="mlDpYear" aria-label="Year"></select>
          </div>
        </div>
        <div class="ml-dp-badge" id="mlDpBadge">01</div>
      </div>
      <div class="ml-dp-weekdays">${T.days.map((d) => `<span>${d}</span>`).join('')}</div>
      <div class="ml-dp-grid" id="mlDpGrid"></div>
      <div class="ml-dp-footer">
        <button type="button" class="ml-dp-confirm" id="mlDpConfirm">${T.confirm}</button>
      </div>
    </div>
  `;
  document.body.appendChild(backdrop);

  const monthSel = backdrop.querySelector('#mlDpMonth');
  const yearSel = backdrop.querySelector('#mlDpYear');
  const badgeEl = backdrop.querySelector('#mlDpBadge');
  const gridEl = backdrop.querySelector('#mlDpGrid');
  const confirmBtn = backdrop.querySelector('#mlDpConfirm');

  monthSel.innerHTML = T.months.map((m, i) => `<option value="${i}">${m}</option>`).join('');
  const curY = new Date().getFullYear();
  let yearsHtml = '';
  for (let y = curY + 5; y >= 1920; y--) {
    yearsHtml += `<option value="${y}">${y}</option>`;
  }
  yearSel.innerHTML = yearsHtml;

  let activeInput = null;
  let viewYear = curY;
  let viewMonth = new Date().getMonth();
  let selYear = curY;
  let selMonth = viewMonth;
  let selDay = new Date().getDate();

  function pad2(n) { return String(n).padStart(2, '0'); }

  function renderGrid() {
    monthSel.value = String(viewMonth);
    yearSel.value = String(viewYear);
    badgeEl.textContent = pad2(selDay);

    const firstDow = new Date(viewYear, viewMonth, 1).getDay();
    const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
    const prevMonthDays = new Date(viewYear, viewMonth, 0).getDate();

    let html = '';
    for (let i = firstDow - 1; i >= 0; i--) {
      html += `<button type="button" class="ml-dp-day is-muted" disabled>${pad2(prevMonthDays - i)}</button>`;
    }
    for (let d = 1; d <= daysInMonth; d++) {
      const dow = new Date(viewYear, viewMonth, d).getDay();
      const isSel = (viewYear === selYear && viewMonth === selMonth && d === selDay);
      const cls = ['ml-dp-day', dow === 0 ? 'is-sun' : '', isSel ? 'is-selected' : ''].filter(Boolean).join(' ');
      html += `<button type="button" class="${cls}" data-day="${d}">${pad2(d)}</button>`;
    }
    const totalCells = firstDow + daysInMonth;
    const rem = (7 - (totalCells % 7)) % 7;
    for (let i = 1; i <= rem; i++) {
      html += `<button type="button" class="ml-dp-day is-muted" disabled>${pad2(i)}</button>`;
    }
    gridEl.innerHTML = html;

    gridEl.querySelectorAll('.ml-dp-day[data-day]').forEach((btn) => {
      btn.addEventListener('click', () => {
        selYear = viewYear;
        selMonth = viewMonth;
        selDay = parseInt(btn.getAttribute('data-day'), 10);
        renderGrid();
      });
    });
  }

  function openFor(input) {
    activeInput = input;
    const val = (input.value || '').trim();
    const m = val.match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (m) {
      selYear = parseInt(m[1], 10);
      selMonth = parseInt(m[2], 10) - 1;
      selDay = parseInt(m[3], 10);
    } else {
      const now = new Date();
      selYear = now.getFullYear();
      selMonth = now.getMonth();
      selDay = now.getDate();
    }
    viewYear = selYear;
    viewMonth = selMonth;
    renderGrid();
    backdrop.classList.add('is-open');
  }

  monthSel.addEventListener('change', () => {
    viewMonth = parseInt(monthSel.value, 10);
    renderGrid();
  });
  yearSel.addEventListener('change', () => {
    viewYear = parseInt(yearSel.value, 10);
    renderGrid();
  });
  confirmBtn.addEventListener('click', () => {
    if (activeInput) {
      activeInput.value = `${selYear}-${pad2(selMonth + 1)}-${pad2(selDay)}`;
      activeInput.dispatchEvent(new Event('change', { bubbles: true }));
    }
    backdrop.classList.remove('is-open');
  });
  backdrop.addEventListener('click', (e) => {
    if (e.target === backdrop) backdrop.classList.remove('is-open');
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') backdrop.classList.remove('is-open');
  });

  dateInputs.forEach((inp) => {
    inp.classList.add('ml-dp-input-trigger');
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
