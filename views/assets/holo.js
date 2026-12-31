// L'ordinateur de l'accueil en hologramme : des particules prélevées sur la photo, qui s'écartent sous le curseur.
// Coordonnées des particules : celles de la photo (2400 × 1355).
const TAU = Math.PI * 2, CX = 1848, CY = 520;
const SCREEN_OUT = [[1457, 212], [2241, 183], [2235, 777], [1455, 752]];
const SCREEN_IN = [[1473, 231], [2222, 206], [2213, 670], [1471, 656]];
const STAND = [[1792, 767], [1997, 771], [2002, 824], [1954, 861], [1691, 846], [1787, 812]];
const inside = (p, x, y) => p.reduce((odd, a, i) => { const b = p[(i + p.length - 1) % p.length]; return ((a[1] > y) !== (b[1] > y) && x < (b[0] - a[0]) * (y - a[1]) / (b[1] - a[1]) + a[0]) ? !odd : odd; }, false);
// Couleurs du sombre au très lumineux, puis le métal du boîtier.
const COLORS = ['rgba(52,120,130,.55)', 'rgba(72,160,165,.6)', 'rgba(105,200,200,.65)', 'rgba(150,230,228,.72)', 'rgba(198,248,244,.82)', 'rgba(240,255,252,.92)', 'rgba(159,208,202,.5)', 'rgba(240,229,200,.85)'];

export function hologram(canvas, image, view, reduced) {
  const g = canvas.getContext('2d');
  let P = null, ghost = null, pointer = null, yaw = 0, pitch = 0, raf = 0;

  function build() {
    const c = document.createElement('canvas'); c.width = 2400; c.height = 1355;
    const x = c.getContext('2d', { willReadFrequently: true }); x.drawImage(image, 0, 0, 2400, 1355);
    const data = x.getImageData(0, 0, 2400, 1355).data;
    const list = [];
    let seed = 7; const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
    const add = (px, py, pz, color, size) => list.push({ x: px, y: py, z: pz, c: color, s: size, dx: 0, dy: 0, vx: 0, vy: 0, f: rnd() * TAU });
    // La radio : plus c'est clair sur la photo, plus il y a de particules (et plus elles avancent).
    const lum = (px, py) => { const i = ((py | 0) * 2400 + (px | 0)) * 4; return (data[i] * .3 + data[i + 1] * .59 + data[i + 2] * .11) / 255; };
    for (let py = 208; py < 672; py += 3.1) for (let px = 1474; px < 2222; px += 3.1) {
      const jx = px + (rnd() - .5) * 2.6, jy = py + (rnd() - .5) * 2.6;
      if (!inside(SCREEN_IN, jx, jy)) continue;
      const raw = lum(jx, jy), around = (lum(jx - 9, jy) + lum(jx + 9, jy) + lum(jx, jy - 9) + lum(jx, jy + 9)) / 4;
      const l = Math.max(0, Math.min(1, raw + (raw - around) * 2.6));
      if (rnd() < Math.pow(l, 2.1) * 1.05) add(jx, jy, (l - .35) * 110, Math.min(5, l * 6 | 0), 1.9 + l * 1.1);
      else if (rnd() < .012) add(jx, jy, -30, 0, 1.6);
    }
    // Contours du boîtier, de la dalle et du pied
    const edge = (poly, step, color, size) => poly.forEach((a, i) => {
      const b = poly[(i + 1) % poly.length], n = Math.hypot(b[0] - a[0], b[1] - a[1]) / step;
      for (let k = 0; k < n; k++) add(a[0] + (b[0] - a[0]) * k / n + (rnd() - .5) * 2, a[1] + (b[1] - a[1]) * k / n + (rnd() - .5) * 2, 0, color, size);
    });
    edge(SCREEN_OUT, 3.2, 7, 3); edge(SCREEN_IN, 5, 6, 2.4); edge(STAND, 3.6, 7, 2.6);
    edge([[1455, 669], [2235, 686]], 4, 6, 2.4);
    // Menton en aluminium et pied : trame régulière, comme un maillage
    for (let py = 660; py < 862; py += 9) for (let px = 1455; px < 2237; px += 9) {
      if ((inside(SCREEN_OUT, px, py) && !inside(SCREEN_IN, px, py)) || inside(STAND, px, py)) add(px, py, 0, 6, 2.2);
    }
    // Socle de projection
    for (let ring = 0; ring < 3; ring++) for (let k = 0; k < 150 - ring * 30; k++) {
      const a = k / (150 - ring * 30) * TAU, r = 1 - ring * .2;
      add(1848 + Math.cos(a) * 260 * r, 858 + Math.sin(a) * 34 * r, Math.sin(a) * 110 * r, ring ? 1 : 6, 2.4);
    }
    P = list.sort((a, b) => a.c - b.c);
    ghost = document.createElement('canvas'); ghost.width = 750; ghost.height = 464;
    const gx = ghost.getContext('2d');
    gx.drawImage(c, 1473, 206, 750, 464, 0, 0, 750, 464);
    gx.globalCompositeOperation = 'multiply'; gx.fillStyle = '#6fe0d6'; gx.fillRect(0, 0, 750, 464);
  }

  function frame(now) {
    raf = requestAnimationFrame(frame);
    // Rien à dessiner tant que la vidéo d'intro couvre la page.
    if (!P || document.querySelector('#mlk-intro:not(.is-landing)')) return;
    const box = canvas.parentElement, dpr = Math.min(devicePixelRatio, 1.6);
    const W = box.clientWidth, H = box.clientHeight;
    if (canvas.width !== Math.round(W * dpr) || canvas.height !== Math.round(H * dpr)) { canvas.width = Math.round(W * dpr); canvas.height = Math.round(H * dpr); }
    const t = reduced ? 0 : now / 1000, v = view();
    // Placement identique à la photo (object-fit: cover), puis au zoom de la plongée.
    const k = Math.max(W / 2400, H / 1355), ox = (W - 2400 * k) * v.align, oy = (H - 1355 * k) / 2, S = v.s;
    const toX = (bx) => v.ox + (bx - v.ox) * S + v.tx, toY = (by) => v.oy + (by - v.oy) * S + v.ty;
    g.setTransform(dpr, 0, 0, dpr, 0, 0); g.clearRect(0, 0, W, H);

    const rect = canvas.getBoundingClientRect();
    const mx = pointer ? pointer.x - rect.left : -1e5, my = pointer ? pointer.y - rect.top : -1e5;
    const over = pointer && Math.abs(mx - toX(ox + CX * k)) < 480 * k * S && Math.abs(my - toY(oy + CY * k)) < 400 * k * S;
    // Le modèle pivote légèrement vers le curseur ; au repos il oscille doucement.
    const aimYaw = over ? Math.max(-1, Math.min(1, (mx - toX(ox + CX * k)) / (400 * k * S))) * .16 : Math.sin(t * .5) * .06;
    const aimPitch = over ? Math.max(-1, Math.min(1, (my - toY(oy + CY * k)) / (320 * k * S))) * .07 : 0;
    if (!reduced) { yaw += (aimYaw - yaw) * .06; pitch += (aimPitch - pitch) * .06; }
    const cy = Math.cos(yaw), sy = Math.sin(yaw), cp = Math.cos(pitch), sp = Math.sin(pitch);

    // Lueur derrière l'hologramme
    const gx = toX(ox + CX * k), gy = toY(oy + CY * k), glow = g.createRadialGradient(gx, gy, 0, gx, gy, 520 * k * S);
    glow.addColorStop(0, 'rgba(70,190,185,.16)'); glow.addColorStop(1, 'rgba(70,190,185,0)');
    g.fillStyle = glow; g.fillRect(0, 0, W, H);

    g.globalCompositeOperation = 'lighter';
    // Radio en transparence, découpée en bandes pour suivre la rotation du modèle
    const project = (px, py) => {
      const X = px - CX, Y = py - CY, x1 = X * cy, z1 = -X * sy, y1 = Y * cp - z1 * sp, q = 1900 / (1900 - (z1 * cp + Y * sp));
      return [toX(ox + (CX + x1 * q) * k), toY(oy + (CY + y1 * q) * k)];
    };
    g.globalAlpha = .34;
    for (let i = 0; i < 24; i++) {
      const a = 1473 + i * 31.25, [x0, y0] = project(a, 206), [x1] = project(a + 31.25, 206), [, y2] = project(a, 670);
      g.drawImage(ghost, i * 31.25, 0, 31.25, 464, x0, y0, x1 - x0, y2 - y0);
    }
    g.globalAlpha = 1;
    const scan = 180 + (t * 190) % 760, radius = 120, flicker = .94 + .06 * Math.sin(t * 23) * Math.sin(t * 3.1);
    let color = -1;
    for (const p of P) {
      let X = p.x - CX, Y = p.y - CY + Math.sin(t * 1.3 + p.f) * 1.2, Z = p.z;
      const x1 = X * cy + Z * sy, z1 = Z * cy - X * sy, y1 = Y * cp - z1 * sp, z2 = z1 * cp + Y * sp;
      const q = 1900 / (1900 - z2);
      let x = toX(ox + (CX + x1 * q) * k), y = toY(oy + (CY + y1 * q) * k);
      // Le curseur repousse les particules, un ressort les ramène.
      const ax = x + p.dx - mx, ay = y + p.dy - my, d2 = ax * ax + ay * ay;
      if (d2 < radius * radius && !reduced) {
        const d = Math.sqrt(d2) || 1, push = (1 - d / radius) * 1.7;
        p.vx += ax / d * push + Math.sin(t * 9 + p.f) * .35 * push; p.vy += ay / d * push + Math.cos(t * 8 + p.f) * .35 * push;
      }
      p.vx = (p.vx - p.dx * .07) * .84; p.vy = (p.vy - p.dy * .07) * .84; p.dx += p.vx; p.dy += p.vy;
      x += p.dx; y += p.dy;
      if (x < -6 || y < -6 || x > W + 6 || y > H + 6) continue;
      if (p.c !== color) { color = p.c; g.fillStyle = COLORS[color]; }
      const lit = Math.abs(p.y - scan) < 16 ? 1.7 : 1;                       // bande de balayage
      const size = Math.max(.9, p.s * k * S * q * flicker) * lit;
      g.fillRect(x - size / 2, y - size / 2, size, size);
    }
    g.globalCompositeOperation = 'source-over';
  }

  const move = (e) => { pointer = { x: e.clientX, y: e.clientY }; };
  addEventListener('pointermove', move, { passive: true });
  addEventListener('pointerdown', move, { passive: true });
  addEventListener('pointerup', (e) => { if (e.pointerType !== 'mouse') pointer = null; });
  document.documentElement.addEventListener('pointerleave', () => { pointer = null; });

  const start = () => { build(); };
  if (image.complete && image.naturalWidth) start(); else image.addEventListener('load', start);
  new IntersectionObserver(([e]) => {
    cancelAnimationFrame(raf);
    if (e.isIntersecting) raf = requestAnimationFrame(frame);
  }).observe(canvas.parentElement);
}
