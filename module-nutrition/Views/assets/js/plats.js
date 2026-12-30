// Les cinq plats terminés, peints une fois dans un canevas (vus du dessus) : ombres, reflets et textures.
const TAU = Math.PI * 2, S = 640, C = S / 2;
let g, seed = 1;
const rnd = () => { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; };
const between = (a, b) => a + (b - a) * rnd();

function at(x, y, rot, draw) { g.save(); g.translate(x, y); g.rotate(rot); draw(); g.restore(); }
function shadow(on = true, blur = 12) { g.shadowColor = on ? 'rgba(20,12,4,.38)' : 'transparent'; g.shadowBlur = on ? blur : 0; g.shadowOffsetX = on ? 3 : 0; g.shadowOffsetY = on ? 6 : 0; }
function radial(x, y, r, stops) {
  const gr = g.createRadialGradient(x, y, 0, x, y, r);
  stops.forEach(([o, c]) => gr.addColorStop(o, c));
  return gr;
}
// Contour légèrement irrégulier : rien n'est parfaitement rond dans une assiette.
function blob(rx, ry, wobble = .08, n = 11) {
  const p = Array.from({ length: n }, (_, i) => { const a = i * TAU / n, k = 1 + between(-wobble, wobble); return [Math.cos(a) * rx * k, Math.sin(a) * ry * k]; });
  g.beginPath();
  g.moveTo((p[n - 1][0] + p[0][0]) / 2, (p[n - 1][1] + p[0][1]) / 2);
  p.forEach((q, i) => { const r = p[(i + 1) % n]; g.quadraticCurveTo(q[0], q[1], (q[0] + r[0]) / 2, (q[1] + r[1]) / 2); });
  g.closePath();
}
function solid(fill, blur) { shadow(true, blur); g.fillStyle = fill; g.fill(); shadow(false); }
function shine(x, y, rx, ry, a = .55, rot = -.6) { g.fillStyle = `rgba(255,255,255,${a})`; g.beginPath(); g.ellipse(x, y, rx, ry, rot, 0, TAU); g.fill(); }
const dot = (x, y, r, c) => { g.fillStyle = c; g.beginPath(); g.arc(x, y, r, 0, TAU); g.fill(); };
// Points répartis dans un disque (sans paquets ni trous).
const scatter = (n, R, fn, cx = C, cy = C) => { for (let i = 0; i < n; i++) { const a = i * 2.39996 + between(-.3, .3), r = R * Math.sqrt((i + .5) / n); fn(cx + Math.cos(a) * r + between(-8, 8), cy + Math.sin(a) * r + between(-8, 8), i); } };

// ---- Ingrédients ----
const tomato = (x, y, s) => at(x, y, between(0, TAU), () => {
  g.beginPath(); g.moveTo(-s, -s * .35); g.quadraticCurveTo(0, -s * 1.15, s, -s * .35); g.quadraticCurveTo(s * .55, s * .75, 0, s * .8); g.quadraticCurveTo(-s * .55, s * .75, -s, -s * .35); g.closePath();
  solid(radial(-s * .25, -s * .3, s * 1.6, [[0, '#ff8a62'], [.45, '#e8402a'], [1, '#9c1c14']]));
  blob(s * .55, s * .34, .18); g.fillStyle = 'rgba(255,170,120,.55)'; g.fill();
  for (let i = 0; i < 7; i++) at(between(-s * .4, s * .4), between(-s * .22, s * .2), between(0, TAU), () => { g.fillStyle = '#f8dc8c'; g.beginPath(); g.ellipse(0, 0, s * .085, s * .052, 0, 0, TAU); g.fill(); });
  shine(-s * .4, -s * .45, s * .25, s * .1, .45);
});
const cucumber = (x, y, s) => at(x, y, between(0, TAU), () => {
  blob(s, s, .04); solid('#2f6b2c');
  blob(s * .88, s * .88, .04); g.fillStyle = radial(0, 0, s, [[0, '#eaf6cf'], [.6, '#d4eaa6'], [1, '#a9cf6c']]); g.fill();
  for (let k = 0; k < 3; k++) for (let i = 0; i < 4; i++) at(0, 0, k * TAU / 3 + (i - 1.5) * .26, () => { g.fillStyle = '#f7f3c4'; g.beginPath(); g.ellipse(s * .34 + (i % 2) * s * .09, 0, s * .09, s * .045, 0, 0, TAU); g.fill(); });
  shine(-s * .38, -s * .42, s * .3, s * .1, .35);
});
const feta = (x, y, s) => at(x, y, between(0, TAU), () => {
  shadow(); g.fillStyle = '#d8cfb4'; g.beginPath(); g.roundRect(-s * .7, -s * .5, s * 1.4, s * 1.3, s * .16); g.fill(); shadow(false);
  g.fillStyle = radial(-s * .3, -s * .4, s * 1.7, [[0, '#ffffff'], [.6, '#f6f0df'], [1, '#e3dabf']]); g.beginPath(); g.roundRect(-s * .7, -s * .68, s * 1.4, s * 1.22, s * .18); g.fill();
  for (let i = 0; i < 16; i++) dot(between(-s * .55, s * .55), between(-s * .55, s * .4), between(1, 2.6), 'rgba(190,178,145,.5)');
});
const olive = (x, y, s) => at(x, y, between(0, TAU), () => {
  blob(s, s * .74, .03); solid(radial(-s * .3, -s * .3, s * 1.5, [[0, '#8b5a72'], [.5, '#43213a'], [1, '#170a14']]));
  dot(s * .62, 0, s * .13, '#0d050b'); shine(-s * .3, -s * .3, s * .3, s * .12, .6);
});
const leaf = (x, y, s, rot = between(0, TAU), dark = '#1f6b34', light = '#6fbf5a') => at(x, y, rot, () => {
  g.beginPath(); g.moveTo(-s, 0); g.bezierCurveTo(-s * .5, -s * .75, s * .45, -s * .6, s, 0); g.bezierCurveTo(s * .45, s * .6, -s * .5, s * .75, -s, 0); g.closePath();
  const gr = g.createLinearGradient(0, -s * .6, 0, s * .6); gr.addColorStop(0, light); gr.addColorStop(1, dark); solid(gr, 7);
  g.strokeStyle = 'rgba(215,240,180,.6)'; g.lineWidth = s * .05; g.beginPath(); g.moveTo(-s * .9, 0); g.lineTo(s * .85, 0);
  for (let i = -1; i <= 1; i++) { g.moveTo(i * s * .35, 0); g.lineTo(i * s * .35 + s * .25, -s * .28); g.moveTo(i * s * .35, 0); g.lineTo(i * s * .35 + s * .25, s * .28); }
  g.stroke();
});
const banana = (x, y, s) => at(x, y, between(0, TAU), () => {
  blob(s, s * .93, .03); solid(radial(0, 0, s, [[0, '#f7e7a8'], [.7, '#fdf2c4'], [.92, '#f5de93'], [1, '#d9b85c']]), 9);
  for (let k = 0; k < 3; k++) at(0, 0, k * TAU / 3, () => { g.fillStyle = 'rgba(196,150,70,.35)'; g.beginPath(); g.ellipse(s * .2, 0, s * .2, s * .07, 0, 0, TAU); g.fill(); dot(s * .24, 0, s * .035, '#8a6428'); });
});
const kiwi = (x, y, s) => at(x, y, between(0, TAU), () => {
  blob(s, s * .92, .03); solid('#7a5626', 9);
  blob(s * .91, s * .83, .03); g.fillStyle = radial(0, 0, s * .92, [[0, '#f3f6c8'], [.28, '#cfe36a'], [.5, '#8fc331'], [1, '#6fa51f']]); g.fill();
  g.strokeStyle = 'rgba(240,248,200,.55)'; g.lineWidth = 2; for (let i = 0; i < 22; i++) at(0, 0, i * TAU / 22, () => { g.beginPath(); g.moveTo(s * .2, 0); g.lineTo(s * between(.5, .72), 0); g.stroke(); });
  for (let i = 0; i < 26; i++) at(0, 0, i * TAU / 26, () => { g.fillStyle = '#1d150a'; g.beginPath(); g.ellipse(s * between(.36, .46), 0, s * .055, s * .028, 0, 0, TAU); g.fill(); });
  blob(s * .2, s * .17, .1); g.fillStyle = '#f7f4d8'; g.fill();
});
const berry = (x, y, s) => at(x, y, between(0, TAU), () => {
  blob(s, s, .03); solid(radial(-s * .35, -s * .35, s * 1.6, [[0, '#8c9bd6'], [.45, '#3d4d92'], [1, '#161d45']]), 8);
  g.strokeStyle = '#141a3c'; g.lineWidth = s * .12; g.beginPath(); for (let i = 0; i < 6; i++) { g.moveTo(s * .12, -s * .1); g.lineTo(s * .12 + Math.cos(i) * s * .26, -s * .1 + Math.sin(i) * s * .26); } g.stroke();
  shine(-s * .42, -s * .42, s * .24, s * .13, .4);
});
const strawberry = (x, y, s) => at(x, y, between(0, TAU), () => {
  const heart = (k) => { g.beginPath(); g.moveTo(0, s * k); g.bezierCurveTo(-s * 1.2 * k, s * .15 * k, -s * k, -s * k, 0, -s * .55 * k); g.bezierCurveTo(s * k, -s * k, s * 1.2 * k, s * .15 * k, 0, s * k); g.closePath(); };
  heart(1); solid('#c31529');
  heart(.84); g.fillStyle = radial(0, -s * .1, s * .9, [[0, '#fff1ec'], [.25, '#ffb3b0'], [.65, '#f2545e'], [1, '#d81f34']]); g.fill();
  g.strokeStyle = 'rgba(255,235,230,.75)'; g.lineWidth = 2; for (let i = 0; i < 9; i++) { const a = i * TAU / 9; g.beginPath(); g.moveTo(Math.cos(a) * s * .1, Math.sin(a) * s * .18); g.quadraticCurveTo(Math.cos(a + .3) * s * .3, Math.sin(a + .3) * s * .3, Math.cos(a) * s * .52, Math.sin(a) * s * .5); g.stroke(); }
  shine(-s * .35, -s * .35, s * .22, s * .09, .4);
});
const segment = (x, y, s, rot = between(0, TAU), skin = '#f08a12', flesh = ['#ffd27a', '#ffa51f']) => at(x, y, rot, () => {
  g.beginPath(); g.moveTo(-s, -s * .2); g.bezierCurveTo(-s * .7, s * .85, s * .7, s * .85, s, -s * .2); g.quadraticCurveTo(0, s * .12, -s, -s * .2); g.closePath();
  solid(skin);
  g.save(); g.scale(.84, .8); g.translate(0, s * .02); g.fillStyle = radial(0, s * .1, s, [[0, flesh[0]], [1, flesh[1]]]); g.fill(); g.restore();
  g.strokeStyle = 'rgba(255,245,210,.75)'; g.lineWidth = 2.2; for (let i = -2; i <= 2; i++) { g.beginPath(); g.moveTo(i * s * .08, 0); g.lineTo(i * s * .3, s * .46); g.stroke(); }
  shine(-s * .3, s * .12, s * .2, s * .07, .5, .2);
});
const chickpea = (x, y, s) => at(x, y, between(0, TAU), () => {
  blob(s, s * .92, .12, 9); solid(radial(-s * .3, -s * .35, s * 1.6, [[0, '#f8e2a8'], [.55, '#d9ac5c'], [1, '#97692c']]), 6);
  g.strokeStyle = 'rgba(130,90,40,.45)'; g.lineWidth = 1.5; g.beginPath(); g.arc(s * .1, 0, s * .5, -.9, .9); g.stroke();
});
// Éventail de lamelles d'avocat.
const avocado = (x, y, s, rot) => at(x, y, rot, () => {
  for (let i = 0; i < 6; i++) at((i - 2.5) * s * .28, 0, (i - 2.5) * .08, () => {
    g.beginPath(); g.moveTo(-s * .08, -s); g.bezierCurveTo(s * .42, -s * .6, s * .42, s * .6, -s * .08, s); g.bezierCurveTo(s * .06, s * .5, s * .06, -s * .5, -s * .08, -s); g.closePath();
    const gr = g.createLinearGradient(-s * .1, 0, s * .36, 0); gr.addColorStop(0, '#f1f3b0'); gr.addColorStop(.55, '#c3dc68'); gr.addColorStop(.86, '#7ea22f'); gr.addColorStop(1, '#2f4515'); solid(gr, 8);
  });
});
function granola(x, y, R, n) {
  scatter(n, R, (px, py) => at(px, py, between(0, TAU), () => {
    blob(between(8, 14), between(5, 9), .28, 8); solid(['#d9a85c', '#c08a40', '#eac98c', '#a8712f'][Math.floor(rnd() * 4)], 5);
    shine(-3, -2, 3, 1.5, .3);
  }), x, y);
}
function drizzle(points, width, dark, light) {
  const path = () => { g.beginPath(); g.moveTo(...points[0]); for (let i = 1; i < points.length - 1; i++) g.quadraticCurveTo(...points[i], (points[i][0] + points[i + 1][0]) / 2, (points[i][1] + points[i + 1][1]) / 2); g.lineTo(...points.at(-1)); };
  g.lineCap = g.lineJoin = 'round';
  shadow(true, 6); g.strokeStyle = dark; g.lineWidth = width; path(); g.stroke(); shadow(false);
  g.strokeStyle = light; g.lineWidth = width * .32; g.save(); g.translate(-1.5, -2); path(); g.stroke(); g.restore();
}
function cream(base, deep, light) {
  g.fillStyle = radial(C - 50, C - 60, 330, [[0, light], [.6, base], [1, deep]]); dot(C, C, 250, g.fillStyle);
  g.lineCap = 'round';
  for (let i = 0; i < 26; i++) {   // vagues laissées par la cuillère
    const r = between(30, 215), a = between(0, TAU), len = between(.6, 2);
    g.strokeStyle = i % 2 ? 'rgba(255,255,255,.3)' : 'rgba(60,50,20,.09)'; g.lineWidth = between(6, 16);
    g.beginPath(); g.arc(C + between(-20, 20), C + between(-20, 20), r, a, a + len); g.stroke();
  }
}

// ---- Les cinq recettes (même ordre que dans cuisine.js) ----
const DISHES = [
  function greek() {
    dot(C, C, 250, radial(C, C, 250, [[0, '#8a9b4a'], [1, '#41562a']]));
    scatter(34, 222, (x, y, i) => (i % 2 ? cucumber(x, y, between(33, 40)) : tomato(x, y, between(34, 44))));
    scatter(9, 170, (x, y) => tomato(x, y, between(30, 38)));
    scatter(11, 185, (x, y) => feta(x, y, between(26, 33)));
    scatter(13, 205, (x, y) => olive(x + between(-20, 20), y + between(-20, 20), between(17, 21)));
    g.globalAlpha = .55; drizzle([[150, 250], [240, 190], [300, 330], [400, 240], [470, 380]], 7, '#c9a01a', '#fff3a0'); g.globalAlpha = 1;
    for (let i = 0; i < 260; i++) { const a = between(0, TAU), r = 215 * Math.sqrt(rnd()); at(C + Math.cos(a) * r, C + Math.sin(a) * r, between(0, TAU), () => { g.fillStyle = i % 3 ? '#4f6b22' : '#90a84a'; g.beginPath(); g.ellipse(0, 0, between(2, 4.5), 1.6, 0, 0, TAU); g.fill(); }); }
  },
  function breakfast() {
    cream('#f6f1e2', '#d9d0b6', '#ffffff');
    g.save(); g.beginPath(); g.arc(C, C, 244, 0, TAU); g.clip();
    granola(C - 125, C - 30, 95, 62);
    for (let i = 0; i < 9; i++) banana(C + 20 + Math.cos(-1.9 + i * .34) * 150, C + 20 + Math.sin(-1.9 + i * .34) * 150, 37);
    scatter(30, 86, (x, y) => berry(x, y, between(16, 21)), C - 10, C + 132);
    g.restore();
    drizzle([[170, 210], [330, 190], [230, 270], [400, 270], [270, 345], [430, 350], [350, 420]], 10, '#c87f0c', '#ffd36a');
    leaf(C + 10, C - 20, 32, -.6); leaf(C + 45, C - 8, 27, .5);
  },
  function smoothie() {
    cream('#7fae3f', '#4f7a26', '#a9d062');
    for (let i = 0; i < 8; i++) kiwi(C - 112 + Math.sin(i * .42) * 20, C - 158 + i * 45, 43);
    for (let i = 0; i < 9; i++) banana(C + 108 - Math.sin(i * .4) * 20, C - 160 + i * 41, 35);
    for (let i = 0; i < 620; i++) { const y = between(C - 175, C + 175); dot(C + between(-24, 24) + Math.sin(y / 55) * 14, y, between(1.8, 3.2), ['#232327', '#55545a', '#b9b5ae'][i % 3]); }
    drizzle([[C - 200, C + 40], [C - 172, C - 20], [C - 200, C - 80], [C - 150, C - 140]], 12, 'rgba(240,238,220,.85)', '#ffffff');
    drizzle([[C + 196, C - 60], [C + 168, C + 10], [C + 190, C + 80], [C + 140, C + 150]], 12, 'rgba(240,238,220,.85)', '#ffffff');
    leaf(C + 6, C + 190, 34, -.3, '#14562a', '#4ea040'); leaf(C + 46, C + 178, 28, .7, '#14562a', '#4ea040');
  },
  function quinoa() {
    dot(C, C, 250, radial(C, C, 250, [[0, '#e9d7a6'], [1, '#b89c5e']]));
    scatter(2600, 243, (x, y, i) => at(x, y, between(0, TAU), () => {
      g.fillStyle = ['#f6e8bd', '#ddc483', '#c2a45f', '#efdca8'][i % 4]; g.beginPath(); g.ellipse(0, 0, 4.4, 3.2, 0, 0, TAU); g.fill();
      if (i % 3 === 0) { g.strokeStyle = 'rgba(255,252,230,.8)'; g.lineWidth = 1; g.beginPath(); g.arc(0, 0, 2.6, 0, 4.4); g.stroke(); }
    }));
    avocado(C - 105, C - 70, 78, -.55);
    scatter(36, 90, (x, y) => chickpea(x, y, between(15, 19)), C + 108, C - 80);
    scatter(12, 82, (x, y) => tomato(x, y, between(30, 37)), C + 40, C + 118);
    segment(C - 135, C + 105, 56, .9, '#e8c112', ['#fff6b8', '#f5d93a']);
    drizzle([[170, 330], [270, 270], [330, 350], [420, 300], [470, 340]], 5, 'rgba(198,160,30,.75)', '#fff1a0');
    leaf(C, C, 30, -.9); leaf(C + 28, C + 14, 24, .4);
  },
  function fruits() {
    dot(C, C, 250, radial(C - 30, C - 40, 280, [[0, '#ffe2a0'], [1, '#e8a23c']]));
    scatter(16, 215, (x, y, i) => [segment, banana, kiwi, strawberry][i % 4](x, y, between(36, 44)));
    scatter(14, 195, (x, y, i) => [strawberry, kiwi, strawberry, segment, banana][i % 5](x, y, between(36, 45)));
    scatter(5, 120, (x, y, i) => (i % 2 ? strawberry(x, y, 42) : kiwi(x, y, 40)));
    for (let i = 0; i < 60; i++) { const a = between(0, TAU), r = 225 * Math.sqrt(rnd()); shine(C + Math.cos(a) * r, C + Math.sin(a) * r, between(2, 5), between(1, 2.5), .55); }
    [[C - 12, C - 8, -2.4], [C + 26, C - 18, -.5], [C + 4, C + 24, 1.5], [C - 150, C + 80, .3], [C + 140, C - 110, 2.2]].forEach(([x, y, r], i) => leaf(x, y, i < 3 ? 34 : 24, r, '#12603a', '#5cc47e'));
  },
];

const cache = [];
/** Plat terminé n° n : image carrée, contenu rond (rayon 250) centré. */
export function dishImage(n) {
  if (cache[n]) return cache[n];
  const canvas = document.createElement('canvas');
  canvas.width = canvas.height = S;
  g = canvas.getContext('2d'); seed = 97 + n * 1013;
  g.save(); g.beginPath(); g.arc(C, C, 250, 0, TAU); g.clip();
  DISHES[n]();
  // Ombre du rebord sur la nourriture : donne la profondeur du bol.
  g.fillStyle = radial(C, C, 250, [[0, 'rgba(0,0,0,0)'], [.72, 'rgba(0,0,0,0)'], [1, 'rgba(25,14,0,.55)']]);
  g.fillRect(0, 0, S, S);
  g.restore();
  return (cache[n] = canvas);
}

/** Bol en céramique avec le plat, centré en (x, y). R = rayon extérieur. */
export function servedBowl(c, n, x, y, R, foodAlpha = 1) {
  c.save();
  c.shadowColor = 'rgba(0,0,0,.6)'; c.shadowBlur = R * .2; c.shadowOffsetY = R * .1; c.shadowOffsetX = R * .04;
  const rim = c.createLinearGradient(x - R, y - R, x + R, y + R);
  rim.addColorStop(0, '#fffdf6'); rim.addColorStop(.55, '#ece3cb'); rim.addColorStop(1, '#bfb293');
  c.fillStyle = rim; c.beginPath(); c.arc(x, y, R, 0, TAU); c.fill();
  c.shadowColor = 'transparent';
  const wall = c.createLinearGradient(x - R, y - R, x + R, y + R);
  wall.addColorStop(0, '#9d9178'); wall.addColorStop(1, '#f6efdc');
  c.fillStyle = wall; c.beginPath(); c.arc(x, y, R * .915, 0, TAU); c.fill();
  const food = R * .875, size = food * S / 250;
  c.globalAlpha = foodAlpha;
  c.drawImage(dishImage(n), x - size / 2, y - size / 2, size, size);
  c.globalAlpha = 1;
  c.strokeStyle = 'rgba(255,255,255,.85)'; c.lineWidth = R * .022; c.lineCap = 'round';
  c.beginPath(); c.arc(x, y, R * .958, 3.5, 4.55); c.stroke();
  c.lineWidth = R * .01; c.beginPath(); c.arc(x, y, R * .958, .5, 1.1); c.stroke();
  c.restore();
}
