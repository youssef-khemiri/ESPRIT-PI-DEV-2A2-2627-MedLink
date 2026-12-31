// Cuisine en réalité augmentée : la main filmée est reproduite en hologramme ; on pince, on verse, on mélange.
import { servedBowl } from './plats.js?v=1';
import { createMeal, drawSpoon, BITES } from './repas.js?v=3';

const root = document.getElementById('cuisine');
const $ = (s) => root.querySelector(s);
const canvas = $('.cz-canvas'), g = canvas.getContext('2d'), video = $('video');
const menu = $('.cz-menu'), game = $('.cz-game'), win = $('.cz-win'), status = $('.cz-status');
const camBtn = $('[data-act="cam"]'), bar = $('.cz-bar i');
const W = canvas.width, H = canvas.height, TAU = Math.PI * 2;
const BOWL = { x: 480, y: 435, r: 196 };
const CDN = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14';
const FACE_MODEL = 'https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task';
const MODEL = 'https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task';

// nom, portion, kcal (valeurs indicatives), forme, couleurs
const I = {
  tomate: ['Tomate', '80 g', 14, 'slice', '#d8432f', '#f4917a'], concombre: ['Concombre', '80 g', 12, 'slice', '#4e8a3f', '#d7ecb4'],
  feta: ['Feta', '30 g', 80, 'cube', '#f4efe0', '#cfc7ae'], olives: ['Olives', '30 g', 45, 'olive', '#46422a', '#9a9058'],
  huile: ["Huile d'olive", '10 ml', 88, 'liquid', '#d9b22c', '#f6dd7c'], origan: ['Origan', '1 pincée', 2, 'leaf', '#6f8a3a', '#a9c064'],
  yaourt: ['Yaourt nature', '125 g', 75, 'liquid', '#ece7d8', '#ffffff'], avoine: ["Flocons d'avoine", '30 g', 112, 'grain', '#cfa968', '#f0dcae'],
  banane: ['Banane', '½ (60 g)', 53, 'slice', '#e3c85c', '#fcf0b8'], myrtilles: ['Myrtilles', '50 g', 29, 'berry', '#3c4a8c', '#7f8ed6'],
  miel: ['Miel', '10 g', 30, 'liquid', '#d48a12', '#f7bc46'], epinards: ['Épinards', '30 g', 7, 'leaf', '#2f6b32', '#67a455'],
  kiwi: ['Kiwi', '1 (75 g)', 46, 'slice', '#7c5a32', '#a8d452'], chia: ['Graines de chia', '10 g', 49, 'grain', '#4a4a4e', '#a6a29c'],
  quinoa: ['Quinoa cuit', '80 g', 96, 'grain', '#c7b078', '#f2e6c0'], avocat: ['Avocat', '½ (70 g)', 112, 'wedge', '#54702c', '#cfe085'],
  pois: ['Pois chiches', '60 g', 98, 'berry', '#c29a52', '#eed394'], citron: ['Jus de citron', '10 ml', 3, 'wedge', '#e0b915', '#fff3a6'],
  fraise: ['Fraises', '80 g', 26, 'berry', '#c92a3c', '#f4767b'], orange: ['Orange', '½ (75 g)', 35, 'wedge', '#e07c14', '#ffc86a'],
  menthe: ['Menthe', '1 pincée', 1, 'leaf', '#278a55', '#7ed09b'], bonbons: ['Bonbons', '30 g', 115, 'candy', '#e8508f', '#59c4ee'],
  sel: ['Sel', '2 g', 0, 'grain', '#cfd4d6', '#ffffff'],
};
const add = (ing, n = 1) => ({ ing, n }), mix = (turns) => ({ mix: turns });
const RECIPES = [
  { name: 'Salade grecque', info: 'Fraîche, riche en légumes et en bonnes graisses.', steps: [add('tomate', 2), add('concombre', 2), add('feta'), add('olives'), add('huile'), mix(3), add('origan'), mix(1)] },
  { name: 'Bol petit-déjeuner', info: 'Protéines et fibres pour bien commencer la journée.', steps: [add('yaourt', 2), add('avoine'), mix(2), add('banane'), add('myrtilles'), add('miel'), mix(1)] },
  { name: 'Smoothie bowl vert', info: 'Vitamines et fer dans un bol crémeux.', steps: [add('epinards', 2), add('yaourt'), add('banane'), mix(4), add('kiwi'), add('chia'), mix(1)] },
  { name: 'Salade quinoa-avocat', info: 'Un repas complet et rassasiant.', steps: [add('quinoa', 2), add('pois'), add('tomate'), mix(2), add('avocat'), add('citron'), add('huile'), mix(2)] },
  { name: 'Salade de fruits', info: 'Un dessert léger, riche en vitamine C.', steps: [add('fraise', 2), add('kiwi'), add('orange'), add('banane'), add('citron'), mix(3), add('menthe')] },
];
const SLOTS = [[100, 84], [290, 84], [480, 84], [670, 84], [860, 84], [90, 262], [870, 262], [90, 424], [870, 424], [90, 586], [870, 586]];

let recipe, step, count, turned, errors, kcal, bowl, shelf, held = null, running = false;
let cursor = null, pinching = false, lastAngle = null, hand = null, flash = null, confetti = [], spin = 0;
let finishedAt = 0, served = 0, meal = null, faceLandmarker = null, handSeenAt = 0;
let stream = null, landmarker = null, lastTime = -1, audio = null;

// Aléatoire reproductible : les ingrédients d'un ramequin ne « tremblent » pas d'une image à l'autre.
const rnd = (seed) => { const v = Math.sin(seed * 127.1 + 311.7) * 43758.5453; return v - Math.floor(v); };
const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);

function beep(freq, time = .12, type = 'sine', delay = 0) {
  if (!audio) return;
  const t = audio.currentTime + delay, o = audio.createOscillator(), v = audio.createGain();
  o.type = type; o.frequency.value = freq;
  v.gain.setValueAtTime(.18, t); v.gain.exponentialRampToValueAtTime(.001, t + time);
  o.connect(v).connect(audio.destination); o.start(t); o.stop(t + time);
}
function unlockAudio() {
  if (!audio) audio = new (window.AudioContext || window.webkitAudioContext)();
  if (audio.state === 'suspended') audio.resume();
}

// ---- Dessin d'un morceau d'ingrédient (centré en 0,0) ----
function piece(c, id, s, seed) {
  const [, , , shape, dark, light] = I[id];
  c.lineWidth = Math.max(1, s * .12);
  c.fillStyle = dark; c.strokeStyle = light;
  c.beginPath();
  if (shape === 'slice') {
    c.arc(0, 0, s, 0, TAU); c.fill();
    c.fillStyle = light; c.beginPath(); c.arc(0, 0, s * .74, 0, TAU); c.fill();
    c.fillStyle = dark; for (let i = 0; i < 6; i++) { c.beginPath(); c.arc(Math.cos(i * TAU / 6) * s * .36, Math.sin(i * TAU / 6) * s * .36, s * .09, 0, TAU); c.fill(); }
  } else if (shape === 'cube') {
    c.roundRect(-s * .72, -s * .72, s * 1.44, s * 1.44, s * .2); c.fill(); c.stroke();
  } else if (shape === 'olive') {
    c.ellipse(0, 0, s * .8, s * .62, 0, 0, TAU); c.fill(); c.stroke();
    c.fillStyle = '#c0533a'; c.beginPath(); c.arc(s * .12, 0, s * .2, 0, TAU); c.fill();
  } else if (shape === 'berry') {
    c.arc(0, 0, s * .68, 0, TAU); c.fill();
    c.fillStyle = light; c.beginPath(); c.arc(-s * .22, -s * .24, s * .18, 0, TAU); c.fill();
  } else if (shape === 'leaf') {
    c.moveTo(-s, 0); c.quadraticCurveTo(0, -s * .85, s, 0); c.quadraticCurveTo(0, s * .85, -s, 0); c.fill();
    c.beginPath(); c.moveTo(-s * .8, 0); c.lineTo(s * .7, 0); c.stroke();
  } else if (shape === 'grain') {
    for (let i = 0; i < 7; i++) {
      c.fillStyle = i % 2 ? light : dark; c.beginPath();
      c.ellipse((rnd(seed + i) - .5) * s * 1.7, (rnd(seed + i + 9) - .5) * s * 1.7, s * .26, s * .17, rnd(seed + i + 3) * 3, 0, TAU); c.fill();
    }
  } else if (shape === 'wedge') {
    c.arc(0, -s * .3, s, .15, Math.PI - .15); c.closePath(); c.fill();
    c.fillStyle = light; c.beginPath(); c.arc(0, -s * .3, s * .74, .2, Math.PI - .2); c.closePath(); c.fill();
  } else if (shape === 'candy') {
    c.fillStyle = seed % 2 < 1 ? dark : light; c.arc(0, 0, s * .55, 0, TAU); c.fill();
    c.beginPath(); c.moveTo(-s * .5, 0); c.lineTo(-s, -s * .4); c.lineTo(-s, s * .4); c.closePath(); c.moveTo(s * .5, 0); c.lineTo(s, -s * .4); c.lineTo(s, s * .4); c.closePath(); c.fill();
  } else { // liquide : une goutte brillante
    c.ellipse(0, 0, s, s * .82, rnd(seed) * 3, 0, TAU); c.fill();
    c.fillStyle = light; c.beginPath(); c.ellipse(-s * .25, -s * .22, s * .42, s * .24, -.5, 0, TAU); c.fill();
  }
}
function cluster(c, id, x, y, radius, size, seed, n) {
  if (I[id][3] === 'liquid') { c.save(); c.translate(x, y); piece(c, id, radius * .92, seed); c.restore(); return; }
  for (let i = 0; i < n; i++) {
    const a = i * 2.4 + rnd(seed) * 6, r = radius * .72 * Math.sqrt((i + .4) / n);
    c.save(); c.translate(x + Math.cos(a) * r, y + Math.sin(a) * r); c.rotate(rnd(seed + i) * TAU); piece(c, id, size, seed + i); c.restore();
  }
}

// ---- Menu des recettes ----
RECIPES.forEach((r, n) => {
  const ings = [...new Set(r.steps.filter((s) => s.ing).map((s) => s.ing))];
  const total = r.steps.reduce((t, s) => t + (s.ing ? I[s.ing][2] * s.n : 0), 0);
  const card = document.createElement('button');
  card.type = 'button'; card.className = 'cz-card';
  card.innerHTML = `<canvas width="240" height="180"></canvas><strong>${r.name}</strong><span>${r.info}</span><em>${ings.length} ingrédients · environ ${total} kcal</em>`;
  servedBowl(card.querySelector('canvas').getContext('2d'), n, 120, 90, 84);
  card.addEventListener('click', () => { unlockAudio(); start(n); });
  menu.appendChild(card);
});

function start(n) {
  recipe = RECIPES[n];
  step = 0; count = 0; turned = 0; errors = 0; kcal = 0; bowl = []; held = null; confetti = []; spin = 0; lastAngle = null; flash = null; finishedAt = 0; meal = null;
  const needed = [...new Set(recipe.steps.filter((s) => s.ing).map((s) => s.ing))];
  // Des intrus (dont deux pièges) complètent les étagères jusqu'à 11 ramequins.
  const extra = ['bonbons', 'sel', ...Object.keys(I).filter((k) => !needed.includes(k) && k !== 'bonbons' && k !== 'sel').sort((a, b) => rnd(a.length + n + a.charCodeAt(0)) - rnd(b.length + n + b.charCodeAt(0)))];
  const list = [...needed, ...extra].slice(0, SLOTS.length).sort((a, b) => rnd(a.charCodeAt(1) * (n + 2) + a.length) - rnd(b.charCodeAt(1) * (n + 2) + b.length));
  shelf = list.map((id, i) => ({ id, x: SLOTS[i][0], y: SLOTS[i][1] }));
  menu.hidden = true; game.hidden = false; win.hidden = true;
  $('h3').textContent = recipe.name;
  refresh();
  if (!running) { running = true; requestAnimationFrame(draw); }
  root.scrollIntoView({ block: 'start', behavior: 'smooth' });
}

const current = () => recipe.steps[step];
function label(s) { return s.ing ? `${s.n} × ${I[s.ing][0]} · ${I[s.ing][1]}` : `Mélanger ${s.mix} tour${s.mix > 1 ? 's' : ''}`; }
function refresh() {
  const s = current();
  $('.cz-steps').innerHTML = recipe.steps.map((x, i) => `<li class="${i < step ? 'is-done' : i === step ? 'is-now' : ''}">${label(x)}</li>`).join('');
  $('.cz-now strong').textContent = !s ? 'Recette terminée !' : s.ing ? `Ajoutez ${I[s.ing][0]} · ${I[s.ing][1]} — ${count}/${s.n}` : `Mélangez avec l'index : ${Math.floor(turned / TAU)}/${s.mix} tours`;
  bar.style.width = (!s ? 100 : s.ing ? 100 * count / s.n : Math.min(100, 100 * turned / (s.mix * TAU))) + '%';
}
function advance() {
  step++; count = 0; turned = 0; lastAngle = null;
  beep(660); beep(880, .16, 'sine', .1);
  refresh();
  if (!current()) finish();
}
function finish() {
  [523, 659, 784, 1047].forEach((f, i) => beep(f, .3, 'triangle', i * .12));
  served = RECIPES.indexOf(recipe); finishedAt = performance.now(); held = null; flash = null;
  confetti = [];
  setTimeout(() => { if (finishedAt) confetti = Array.from({ length: 90 }, (_, i) => ({ x: BOWL.x, y: 300, vx: (Math.random() - .5) * 15, vy: -Math.random() * 14 - 3, c: ['#f0e5c8', '#7fa8a3', '#d9b36a', '#e8724f', '#9ccc4a'][i % 5], a: Math.random() * TAU })); }, REDUCED ? 0 : 1150);
  const token = finishedAt;
  setTimeout(() => { if (finishedAt === token) startMeal(); }, REDUCED ? 200 : 2600);
}
function startMeal() {
  meal = createMeal(served, {
    onText: (text, bites) => { $('.cz-now strong').textContent = text; bar.style.width = 100 * bites / BITES + '%'; },
    onBite: (kind, count) => { if (kind === 'scoop') beep(240, .14, 'triangle'); else { beep(520, .09); beep(390, .12, 'sine', .11); } },
    onDone: finishMeal,
  });
  meal.setCamera(!!stream);
}
function finishMeal() {
  const token = finishedAt, stars = errors === 0 ? 3 : errors <= 2 ? 2 : 1;
  [523, 659, 784, 1047].forEach((f, i) => beep(f, .3, 'triangle', .3 + i * .12));
  confetti = Array.from({ length: 140 }, (_, i) => ({ x: 480, y: 300, vx: (Math.random() - .5) * 17, vy: -Math.random() * 15 - 3, c: ['#f0e5c8', '#7fa8a3', '#d9b36a', '#e8724f', '#9ccc4a'][i % 5], a: Math.random() * TAU }));
  win.innerHTML = `<div class="cz-stars">${'★'.repeat(stars)}${'☆'.repeat(3 - stars)}</div><h4>Bravo, vous mangez sainement !</h4>
    <p><b>${recipe.name}</b> · environ ${kcal} kcal savourées · ${errors} erreur${errors > 1 ? 's' : ''}</p>
    <button type="button" class="cz-btn is-main" data-act="restart">Rejouer</button> <button type="button" class="cz-btn" data-act="menu">Autre recette</button>`;
  setTimeout(() => { if (finishedAt === token) { win.hidden = false; win.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } }, 1600);
}
function say(text, good) { flash = { text, good, until: performance.now() + 1800 }; }

// ---- Actions : prendre, verser, mélanger ----
function pinchStart(p) {
  if (meal) { if (meal.grab(p)) beep(440, .08); return; }
  const s = current();
  if (!s || held) return;
  const slot = shelf.find((it) => dist(p, it) < 70);
  if (!slot) return;
  if (s.ing !== slot.id) {
    errors++; beep(160, .25, 'square');
    say(s.ing ? `Pas maintenant : il faut ${I[s.ing][0]}` : "D'abord, mélangez !", false);
    return;
  }
  held = { id: slot.id, from: slot };
  beep(440, .08);
}
function pinchEnd(p) {
  if (meal) { meal.release(); return; }
  if (!held) return;
  if (p && dist(p, BOWL) < BOWL.r - 10) {
    const s = current(), liquid = I[held.id][3] === 'liquid';
    const base = { x: p.x - BOWL.x, y: p.y - BOWL.y }, r = Math.min(Math.hypot(base.x, base.y), BOWL.r - 62), a = Math.atan2(base.y, base.x);
    const n = liquid ? 1 : 8;
    for (let i = 0; i < n; i++) {
      const sx = Math.cos(a) * r + (liquid ? 0 : (Math.random() - .5) * 100), sy = Math.sin(a) * r + (liquid ? 0 : (Math.random() - .5) * 100);
      bowl.push({ id: held.id, r: Math.min(Math.hypot(sx, sy), BOWL.r - 52), a: Math.atan2(sy, sx), rot: Math.random() * TAU, seed: Math.random() * 100, born: performance.now() });
    }
    kcal += I[held.id][2]; count++;
    beep(300, .12, 'triangle');
    say(`+ ${I[held.id][0]}`, true);
    if (count >= s.n) advance(); else refresh();
  }
  held = null;
}
function moveMix(p) {
  const s = current();
  if (!s || !s.mix || held) { lastAngle = null; return; }
  const radius = dist(p, BOWL);
  if (radius < 28 || radius > BOWL.r + 25) { lastAngle = null; return; }
  const a = Math.atan2(p.y - BOWL.y, p.x - BOWL.x);
  if (lastAngle !== null) {
    let d = a - lastAngle;
    if (d > Math.PI) d -= TAU; if (d < -Math.PI) d += TAU;
    if (Math.abs(d) < 1.3) {
      spin += d;
      // Les morceaux suivent la cuillère imaginaire et se répartissent.
      bowl.forEach((b) => { b.a += d * (.35 + .65 * rnd(b.seed)); b.rot += d * .5; b.r += (30 + rnd(b.seed + 4) * (BOWL.r - 95) - b.r) * Math.min(.05, Math.abs(d) * .05); });
      const before = Math.floor(turned / TAU);
      turned = Math.abs(spin);
      if (Math.floor(turned / TAU) > before) beep(520 + before * 60, .1);
      if (turned >= s.mix * TAU) { spin = 0; advance(); } else refresh();
    }
  } else spin = Math.sign(spin) * turned;
  lastAngle = a;
}

// ---- Main détectée (21 points) ----
const toStage = (p) => ({ x: ((1 - p.x) - .12) / .76 * W, y: (p.y - .12) / .76 * H, z: p.z || 0 });
const onFace = (lm) => { if (lm) meal?.setFace(lm.map(toStage)); };
function onHand(lm) {
  if (!lm) {   // une courte perte de détection (main devant le visage) ne fait rien lâcher
    if (hand && performance.now() - handSeenAt > 500) { hand = null; pinching = false; held = null; cursor = null; lastAngle = null; meal?.release(); }
    return;
  }
  handSeenAt = performance.now();
  // Miroir, avec une marge pour atteindre les bords sans sortir du champ de la caméra.
  const pts = lm.map(toStage);
  hand = hand ? pts.map((p, i) => ({ x: hand[i].x + (p.x - hand[i].x) * .55, y: hand[i].y + (p.y - hand[i].y) * .55, z: p.z })) : pts;
  const ratio = dist(hand[4], hand[8]) / (dist(hand[0], hand[9]) || 1);
  cursor = { x: (hand[4].x + hand[8].x) / 2, y: (hand[4].y + hand[8].y) / 2 };
  if (!pinching && ratio < .3) { pinching = true; pinchStart(cursor); }
  else if (pinching && ratio > .46) { pinching = false; pinchEnd(cursor); }
  if (meal) meal.move(cursor);
  else if (!pinching) moveMix(hand[8]);
}

async function startCamera() {
  unlockAudio(); camBtn.disabled = true; status.textContent = 'Préparation de la détection des mains…';
  try { stream = await navigator.mediaDevices.getUserMedia({ video: { width: 640, height: 480, facingMode: 'user' }, audio: false }); }
  catch (e) { status.textContent = 'Caméra indisponible ou refusée. Jouez à la souris, ou ouvrez la page dans Chrome ou Edge.'; camBtn.disabled = false; return; }
  try {
    if (!landmarker) {
      const { FilesetResolver, HandLandmarker, FaceLandmarker } = await import(CDN + '/vision_bundle.mjs');
      const files = await FilesetResolver.forVisionTasks(CDN + '/wasm');
      faceLandmarker = await FaceLandmarker.createFromOptions(files, { baseOptions: { modelAssetPath: FACE_MODEL }, numFaces: 1, runningMode: 'VIDEO' });
      landmarker = await HandLandmarker.createFromOptions(files, { baseOptions: { modelAssetPath: MODEL }, numHands: 1, runningMode: 'VIDEO' });
    }
    video.srcObject = stream; await video.play();
    $('.cz-cam').classList.add('is-on'); camBtn.textContent = 'Couper la caméra';
    status.textContent = 'Montrez une main à la caméra, paume visible.';
    meal?.setCamera(true);
  } catch (e) { console.error(e); stopCamera(); status.textContent = "La détection n'a pas pu être chargée (connexion internet requise)."; }
  camBtn.disabled = false;
}
function stopCamera() {
  handSeenAt = 0; meal?.setCamera(false);
  if (stream) stream.getTracks().forEach((t) => t.stop());
  stream = null; video.srcObject = null; onHand(null);
  $('.cz-cam').classList.remove('is-on'); camBtn.textContent = 'Activer la caméra';
  status.textContent = 'Sans caméra : cliquez et glissez avec la souris.';
}
function detect(now) {
  if (!stream || !landmarker || !video.videoWidth || video.currentTime === lastTime) return;
  lastTime = video.currentTime;
  const found = landmarker.detectForVideo(video, now).landmarks?.[0] || null;
  onHand(found);
  if (meal && faceLandmarker) onFace(faceLandmarker.detectForVideo(video, now).faceLandmarks?.[0]);
  status.textContent = found ? (pinching ? 'Pincement détecté ✓' : 'Main détectée ✓') : 'Montrez une main à la caméra, paume visible.';
}

// ---- Hologramme de la main : doigts en volume filaire, lumière additive ----
function hologram(now) {
  if (!hand) return;
  const h = hand, size = dist(h[0], h[9]) || 100, hue = pinching ? '255, 214, 140' : '126, 232, 224';
  const ink = (a) => `rgba(${hue}, ${a})`;
  g.save(); g.globalCompositeOperation = 'lighter'; g.lineJoin = 'round'; g.shadowColor = ink(.9); g.shadowBlur = 14;
  const segment = (a, b, wa, wb) => {
    const len = dist(a, b) || 1, nx = -(b.y - a.y) / len, ny = (b.x - a.x) / len, angle = Math.atan2(b.y - a.y, b.x - a.x);
    g.beginPath(); g.moveTo(a.x + nx * wa, a.y + ny * wa); g.lineTo(b.x + nx * wb, b.y + ny * wb); g.lineTo(b.x - nx * wb, b.y - ny * wb); g.lineTo(a.x - nx * wa, a.y - ny * wa); g.closePath();
    g.fillStyle = ink(.13); g.fill(); g.strokeStyle = ink(.55); g.lineWidth = 1.2; g.stroke();
    for (let i = 0; i <= 3; i++) {          // anneaux : donnent le relief du doigt
      const t = i / 3, w = wa + (wb - wa) * t;
      g.beginPath(); g.ellipse(a.x + (b.x - a.x) * t, a.y + (b.y - a.y) * t, Math.max(1, w * .34), w, angle, 0, TAU); g.strokeStyle = ink(.34); g.stroke();
    }
    g.beginPath(); g.moveTo(a.x, a.y); g.lineTo(b.x, b.y); g.strokeStyle = ink(.7); g.stroke();
  };
  // Poignet puis paume
  const wrist = { x: h[0].x + (h[0].x - h[9].x) * .55, y: h[0].y + (h[0].y - h[9].y) * .55 };
  segment(wrist, h[0], size * .3, size * .27);
  g.beginPath(); [0, 1, 2, 5, 9, 13, 17].forEach((i, n) => g[n ? 'lineTo' : 'moveTo'](h[i].x, h[i].y)); g.closePath();
  g.fillStyle = ink(.16); g.fill(); g.strokeStyle = ink(.6); g.stroke();
  [5, 9, 13, 17].forEach((i) => segment(h[0], h[i], size * .11, size * .12));
  [[1, 2, 3, 4], [5, 6, 7, 8], [9, 10, 11, 12], [13, 14, 15, 16], [17, 18, 19, 20]].forEach((f, n) => {
    for (let k = 0; k < 3; k++) {
      const w = size * (n === 0 ? .15 : n === 4 ? .1 : .122), depth = 1 - Math.max(-.2, Math.min(.25, h[f[k]].z * 1.6)) * .6;
      segment(h[f[k]], h[f[k + 1]], w * depth * (1 - k * .13), w * depth * (1 - (k + 1) * .13));
    }
  });
  h.forEach((p, i) => { g.beginPath(); g.arc(p.x, p.y, i % 4 === 0 && i ? 7 : 4.5, 0, TAU); g.fillStyle = ink(.95); g.fill(); });
  // Ligne de balayage
  const ys = h.map((p) => p.y), top = Math.min(...ys), height = Math.max(...ys) - top, y = top + (now / 6 % Math.max(1, height));
  g.fillStyle = ink(.3); g.fillRect(Math.min(...h.map((p) => p.x)), y, Math.max(...h.map((p) => p.x)) - Math.min(...h.map((p) => p.x)), 2);
  g.restore();
}

// ---- Le plat est prêt : tourbillon, éclat de lumière, puis le bol servi ----
const REDUCED = matchMedia('(prefers-reduced-motion: reduce)').matches;
const ease = (t) => { t = Math.max(0, Math.min(1, t)); return t * t * (3 - 2 * t); };
function finale(now) {
  const t = REDUCED ? 1e6 : now - finishedAt;
  const move = ease(t / 900), x = BOWL.x, y = BOWL.y + (360 - BOWL.y) * move, R = BOWL.r + (318 - BOWL.r) * move;
  // Nappe en bois, éclairée en haut à gauche
  g.fillStyle = '#0f110d'; g.fillRect(0, 0, W, H);
  g.save(); g.globalAlpha = ease((t - 700) / 900);
  for (let i = 0; i < 6; i++) {
    g.fillStyle = ['#5a3d26', '#4f3521', '#60422a'][i % 3]; g.fillRect(0, i * 120, W, 119);
    g.strokeStyle = 'rgba(25,14,6,.28)'; g.lineWidth = 2;
    for (let k = 0; k < 5; k++) { g.beginPath(); const yy = i * 120 + 14 + k * 23; g.moveTo(0, yy); g.bezierCurveTo(W * .3, yy + 9 * Math.sin(i + k), W * .65, yy - 9 * Math.cos(k * 2 + i), W, yy + 4); g.stroke(); }
  }
  const light = g.createRadialGradient(280, 120, 40, 480, 360, 660);
  light.addColorStop(0, 'rgba(255,226,170,.28)'); light.addColorStop(.55, 'rgba(255,226,170,0)'); light.addColorStop(1, 'rgba(0,0,0,.6)');
  g.fillStyle = light; g.fillRect(0, 0, W, H);
  // Serviette et cuillère qui glissent à leur place
  const slide = 1 - ease((t - 1300) / 800);
  g.shadowColor = 'rgba(0,0,0,.45)'; g.shadowBlur = 18; g.shadowOffsetY = 8;
  g.save(); g.translate(72 - slide * 240, 520); g.rotate(-.16); g.fillStyle = '#c9d4b8'; g.beginPath(); g.roundRect(-82, -150, 160, 300, 10); g.fill();
  g.shadowColor = 'transparent'; g.strokeStyle = 'rgba(63,102,96,.55)'; g.lineWidth = 5; [-50, -34, 40].forEach((dx) => { g.beginPath(); g.moveTo(dx, -150); g.lineTo(dx, 150); g.stroke(); }); g.restore();
  g.restore();
  if (meal) { meal.draw(g, now); return; }
  drawSpoon(g, 880 + slide * 200, 380, .13);
  // Tourbillon des ingrédients avant de laisser place au plat
  if (t < 1100) {
    g.fillStyle = '#efe6cd'; g.beginPath(); g.arc(x, y, R, 0, TAU); g.fill();
    g.fillStyle = '#26332b'; g.beginPath(); g.arc(x, y, R * .91, 0, TAU); g.fill();
    const turn = (t / 1000) ** 2 * 14, k = R / BOWL.r;
    [.22, .4, 1].forEach((alpha, i) => {   // traînées
      g.globalAlpha = alpha;
      bowl.forEach((b) => { const a = b.a + turn - (2 - i) * .28; g.save(); g.translate(x + Math.cos(a) * b.r * k, y + Math.sin(a) * b.r * k); g.rotate(b.rot + turn);
        piece(g, b.id, I[b.id][3] === 'liquid' ? 34 * k : 19 * k, b.seed); g.restore(); });
    });
    g.globalAlpha = 1;
  }
  // Le bol servi apparaît du centre vers le bord
  const reveal = ease((t - 850) / 750);
  if (reveal > 0) {
    g.save(); g.beginPath(); g.arc(x, y, R * 1.3 * reveal, 0, TAU); g.clip();
    servedBowl(g, served, x, y, R * (1 + .05 * Math.sin(Math.PI * reveal)));
    g.restore();
  }
  // Éclat et étincelles
  const burst = (t - 850) / 800;
  if (burst > 0 && burst < 1) {
    g.save(); g.globalCompositeOperation = 'lighter';
    const glow = g.createRadialGradient(x, y, 0, x, y, R * 1.25);
    glow.addColorStop(0, `rgba(255,244,210,${.85 * (1 - burst)})`); glow.addColorStop(1, 'rgba(255,244,210,0)');
    g.fillStyle = glow; g.fillRect(0, 0, W, H);
    g.strokeStyle = `rgba(255,236,180,${1 - burst})`; g.lineWidth = 8 * (1 - burst) + 1; g.beginPath(); g.arc(x, y, R * (.4 + burst), 0, TAU); g.stroke();
    g.restore();
  }
  if (t > 1500) {
    for (let i = 0; i < 12; i++) {
      const p = (now / 1400 + rnd(i)) % 1, size = 11 * Math.sin(Math.PI * p);
      const a = rnd(i + 20) * TAU, d = R * (.35 + .75 * rnd(i + 40)), sx = x + Math.cos(a) * d, sy = y + Math.sin(a) * d;
      g.fillStyle = 'rgba(255,248,222,.9)'; g.beginPath();
      g.moveTo(sx, sy - size); g.quadraticCurveTo(sx, sy, sx + size, sy); g.quadraticCurveTo(sx, sy, sx, sy + size); g.quadraticCurveTo(sx, sy, sx - size, sy); g.quadraticCurveTo(sx, sy, sx, sy - size); g.fill();
    }
  }
}
function drawConfetti() {
  confetti.forEach((c) => {
    c.x += c.vx; c.y += c.vy; c.vy += .35; c.vx *= .99; c.a += .2;
    g.save(); g.translate(c.x, c.y); g.rotate(c.a); g.fillStyle = c.c; g.fillRect(-6, -3, 12, 6); g.restore();
  });
  confetti = confetti.filter((c) => c.y < H + 20);
}

// ---- Scène ----
function draw(now) {
  if (game.hidden) { running = false; return; }
  detect(now);
  g.clearRect(0, 0, W, H);
  if (finishedAt) { finale(now); hologram(now); if (!hand && cursor) { g.fillStyle = '#f0e5c8'; g.beginPath(); g.arc(cursor.x, cursor.y, 8, 0, TAU); g.fill(); } drawConfetti(); requestAnimationFrame(draw); return; }
  g.fillStyle = '#0f110d'; g.fillRect(0, 0, W, H);
  g.strokeStyle = 'rgba(127,168,163,.09)'; g.lineWidth = 1;
  for (let x = 0; x <= W; x += 48) { g.beginPath(); g.moveTo(x, 0); g.lineTo(x, H); g.stroke(); }
  for (let y = 0; y <= H; y += 48) { g.beginPath(); g.moveTo(0, y); g.lineTo(W, y); g.stroke(); }

  const s = current(), pulse = .5 + .5 * Math.sin(now / 220);
  // Bol vu du dessus
  g.save(); g.shadowColor = 'rgba(0,0,0,.65)'; g.shadowBlur = 40; g.shadowOffsetY = 18;
  g.fillStyle = '#efe6cd'; g.beginPath(); g.arc(BOWL.x, BOWL.y, BOWL.r, 0, TAU); g.fill(); g.restore();
  const inside = g.createRadialGradient(BOWL.x - 40, BOWL.y - 50, 20, BOWL.x, BOWL.y, BOWL.r - 18);
  inside.addColorStop(0, '#3a4b40'); inside.addColorStop(1, '#1b251f');
  g.fillStyle = inside; g.beginPath(); g.arc(BOWL.x, BOWL.y, BOWL.r - 18, 0, TAU); g.fill();
  g.save(); g.beginPath(); g.arc(BOWL.x, BOWL.y, BOWL.r - 20, 0, TAU); g.clip();
  // Les liquides forment des volutes qui s'étirent quand on mélange ; les morceaux restent au-dessus.
  const stirred = Math.min(1, recipe.steps.slice(0, step).reduce((t, x) => t + (x.mix || 0), 0) / 3 + (s && s.mix ? turned / (s.mix * TAU) / 2 : 0));
  bowl.filter((b) => I[b.id][3] === 'liquid').forEach((b) => {
    const [, , , , dark, light] = I[b.id], x = BOWL.x + Math.cos(b.a) * b.r, y = BOWL.y + Math.sin(b.a) * b.r;
    g.globalAlpha = .85; g.fillStyle = dark; g.beginPath(); g.ellipse(x, y, 52 + 60 * stirred, 40 + 36 * stirred, b.a + 1.6, 0, TAU); g.fill();
    g.strokeStyle = light; g.lineCap = 'round'; g.lineWidth = 12;
    g.beginPath(); g.arc(BOWL.x, BOWL.y, Math.max(24, b.r), b.a - .3 - 2.4 * stirred, b.a + .3); g.stroke();
    g.globalAlpha = 1;
  });
  bowl.filter((b) => I[b.id][3] !== 'liquid').forEach((b) => {
    const pop = Math.min(1, (now - b.born) / 260);
    g.save(); g.translate(BOWL.x + Math.cos(b.a) * b.r, BOWL.y + Math.sin(b.a) * b.r); g.rotate(b.rot); g.scale(1.6 - .6 * pop, 1.6 - .6 * pop);
    piece(g, b.id, I[b.id][3] === 'leaf' ? 21 : 18, b.seed); g.restore();
  });
  g.restore();
  if (s && s.mix) {          // guide de mélange
    g.strokeStyle = `rgba(240,229,200,${.35 + .4 * pulse})`; g.lineWidth = 4; g.setLineDash([16, 14]); g.lineDashOffset = -now / 25;
    g.beginPath(); g.arc(BOWL.x, BOWL.y, BOWL.r * .62, 0, TAU); g.stroke(); g.setLineDash([]);
    g.strokeStyle = '#7fa8a3'; g.lineWidth = 10; g.lineCap = 'round';
    g.beginPath(); g.arc(BOWL.x, BOWL.y, BOWL.r + 12, -Math.PI / 2, -Math.PI / 2 + TAU * Math.min(1, turned / (s.mix * TAU)) + .001); g.stroke();
  } else if (held) {
    g.strokeStyle = `rgba(240,229,200,${.4 + .5 * pulse})`; g.lineWidth = 5; g.beginPath(); g.arc(BOWL.x, BOWL.y, BOWL.r + 10, 0, TAU); g.stroke();
  }
  // Ramequins
  shelf.forEach((it, i) => {
    const wanted = s && s.ing === it.id, near = cursor && dist(cursor, it) < 70;
    g.fillStyle = 'rgba(201,212,184,.10)'; g.beginPath(); g.arc(it.x, it.y, near ? 62 : 58, 0, TAU); g.fill();
    g.strokeStyle = wanted ? `rgba(240,229,200,${.55 + .45 * pulse})` : 'rgba(201,212,184,.3)'; g.lineWidth = wanted ? 5 : 2; g.stroke();
    cluster(g, it.id, it.x, it.y - 2, 46, 16, i + 3, 9);
    g.font = '600 17px Geist, sans-serif'; g.textAlign = 'center'; g.fillStyle = wanted ? '#f0e5c8' : '#c9d4b8';
    g.fillText(I[it.id][0], it.x, it.y + 80);
  });
  if (held && cursor) cluster(g, held.id, cursor.x, cursor.y, 36, 15, 7, 7);
  hologram(now);
  if (!hand && cursor) { g.fillStyle = '#f0e5c8'; g.beginPath(); g.arc(cursor.x, cursor.y, 8, 0, TAU); g.fill(); }
  if (flash && now < flash.until) {
    g.font = '600 24px Geist, sans-serif'; g.textAlign = 'center';
    const w = g.measureText(flash.text).width + 36;
    g.fillStyle = flash.good ? 'rgba(63,102,96,.95)' : 'rgba(150,60,45,.95)'; g.beginPath(); g.roundRect(W / 2 - w / 2, 180, w, 42, 21); g.fill();
    g.fillStyle = '#fff6df'; g.fillText(flash.text, W / 2, 209);
  }
  requestAnimationFrame(draw);
}

// ---- Souris / tactile (sans caméra) et boutons ----
const at = (e) => { const r = canvas.getBoundingClientRect(); return { x: (e.clientX - r.left) * W / r.width, y: (e.clientY - r.top) * H / r.height }; };
canvas.addEventListener('pointerdown', (e) => { if (hand) return; unlockAudio(); cursor = at(e); canvas.setPointerCapture?.(e.pointerId); pinchStart(cursor); });
canvas.addEventListener('pointermove', (e) => { if (hand) return; cursor = at(e); if (meal) meal.move(cursor); else moveMix(cursor); });
canvas.addEventListener('pointerup', (e) => { if (!hand) pinchEnd(at(e)); });
canvas.addEventListener('pointerleave', () => { if (!hand && !held) { cursor = null; lastAngle = null; } });
root.addEventListener('click', (e) => {
  const act = e.target.closest('[data-act]')?.dataset.act;
  if (act === 'cam') (stream ? stopCamera() : startCamera());
  else if (act === 'restart') start(RECIPES.indexOf(recipe));
  else if (act === 'menu') { stopCamera(); game.hidden = true; menu.hidden = false; }
});
root.addEventListener('cuisine:hand', (e) => onHand(e.detail));   // pour les essais sans caméra
root.addEventListener('cuisine:face', (e) => onFace(e.detail));
window.addEventListener('pagehide', stopCamera);
