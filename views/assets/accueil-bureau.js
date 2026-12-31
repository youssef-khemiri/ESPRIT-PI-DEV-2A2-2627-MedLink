// MEDLINK — Accueil : bureau médical → plongée dans la radiographie → ordinateur médical 3D.
import * as THREE from 'three';
import { scope } from './xray.js?v=1';
import { hologram } from './holo.js?v=3';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const root = $('.md');
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
history.scrollRestoration = 'manual';
const clamp = (v, a = 0, b = 1) => Math.max(a, Math.min(b, v));
const ease = (x) => x * x * (3 - 2 * x);
const mobile = () => innerWidth <= 990;

/* Dimensions de la photo, et place de l'écran dans celle-ci (pixels d'une largeur de 2400). */
const PHOTO = { w: 2400, h: 1355 };
const SCREEN = { x: 1478, y: 216, w: 730, h: 446 };

const hero = $('.md-hero'), pin = $('.md-pin'), photo = $('.md-photo'), lines = $$('.md-h1 span');
const extras = $$('.md-corner, .md-skip, .md-shade'), enter = $('.md-enter'), hint = $('.md-hint');
const wrap = $('.md-stage-wrap'), how = $('.md-how'), about = $('.md-about'), sceneBox = $('.md-scene');
const panels = $$('.md-panel');

/* Téléphone : l'ordinateur reste en haut, les panneaux glissent de côté dans la moitié basse. */
const track = document.createElement('div'); track.className = 'md-track';
$('.md-stage').append(track);
const narrow = matchMedia('(max-width: 990px)');
function place() {
  const boxes = $$('.md-step');
  panels.forEach((p, i) => { p.style.transform = ''; (narrow.matches ? track : boxes[i]).append(p); });
  track.style.display = narrow.matches ? 'flex' : 'none';
}
narrow.addEventListener('change', () => { place(); measure(); onScroll(); });

/* ---------- Plongée dans l'écran ---------- */
let zoom = { ox: 0, oy: 0, dx: 0, dy: 0, s: 4 };
const view = { tx: 0, ty: 0, s: 1 };   // transformation appliquée à la photo à cet instant
function measure() {
  const vw = pin.clientWidth, vh = innerHeight;
  const k = Math.max(vw / PHOTO.w, vh / PHOTO.h);
  let ox = (vw - PHOTO.w * k) / 2, oy = (vh - PHOTO.h * k) / 2;
  // Sur téléphone, la photo est recadrée pour garder l'ordinateur visible.
  if (vw / vh < 1) ox = clamp(vw / 2 - (SCREEN.x + SCREEN.w / 2) * k, vw - PHOTO.w * k, 0);
  $('img', photo).style.objectPosition = `${PHOTO.w * k > vw ? ox / (vw - PHOTO.w * k) * 100 : 50}% 50%`;
  const cx = ox + (SCREEN.x + SCREEN.w / 2) * k, cy = oy + (SCREEN.y + SCREEN.h / 2) * k;
  zoom = { ox: cx, oy: cy, dx: vw / 2 - cx, dy: vh / 2 - cy, s: Math.max(vw / (SCREEN.w * k), vh / (SCREEN.h * k)) * 1.06 };
  photo.style.transformOrigin = `${cx}px ${cy}px`;
}

/* ---------- Texte qui se décode (français seulement : les traductions restent intactes) ---------- */
function decode(el) {
  if (reduced || el.dataset.done || document.documentElement.lang !== 'fr') return;
  el.dataset.done = '1';
  const node = el.firstChild;
  if (!node || node.nodeType !== 3) return;
  const text = node.nodeValue, t0 = performance.now();
  const step = (now) => {
    const n = Math.floor((now - t0) / 45);
    node.nodeValue = n >= text.length ? text : text.slice(0, n) + text.slice(n).replace(/\S/g, () => (Math.random() < .5 ? '0' : '1'));
    if (n < text.length) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}
const seen = new IntersectionObserver((list) => list.forEach((e) => { if (e.isIntersecting) { decode(e.target); seen.unobserve(e.target); } }), { rootMargin: '0px 0px -10% 0px' });
$$('[data-scramble]').forEach((el) => seen.observe(el));

/* ---------- Défilement ---------- */
let P = -9;
// Le premier panneau reste affiché plus longtemps : les suivants sont décalés d'autant.
let hold = 0;
const current = () => clamp(Math.floor(P - hold - .1), 0, 3);   // panneau actuellement à l'écran
function onScroll() {
  const vh = innerHeight;
  const hr = hero.getBoundingClientRect();
  pin.style.height = reduced ? '' : `${Math.min(vh, vh - Math.max(0, hr.top))}px`;
  const p = reduced ? 0 : clamp(-hr.top / (hr.height - vh));
  if (!reduced) {
    const z = ease(clamp(p / .72));
    view.tx = zoom.dx * z; view.ty = zoom.dy * z; view.s = 1 + (zoom.s - 1) * z * z;
    photo.style.transform = `translate(${zoom.dx * z}px, ${zoom.dy * z}px) scale(${1 + (zoom.s - 1) * z * z})`;
    const out = ease(clamp(p / .35));
    lines[0].style.transform = `translateX(${-110 * out}%)`;
    lines[1].style.transform = `translateX(${110 * out}%)`;
    extras.forEach((el) => { el.style.opacity = 1 - out; });
    const gone = clamp((p - .6) / .25);
    pin.style.opacity = 1 - gone;
    pin.style.visibility = gone >= 1 ? 'hidden' : 'visible';
    enter.style.display = p > .02 ? 'none' : '';
    if (p > .02) hint.classList.remove('is-on');
  }
  P = -how.getBoundingClientRect().top / vh;
  hold = Math.max(0, $('.md-step').offsetHeight / vh - 1.5);
  const q = ease(clamp(P));
  about.style.opacity = 1 - q;
  about.style.transform = `scale(${1 - q * .2})`;
  about.style.filter = q ? `blur(${q * 8}px)` : '';
  sceneBox.style.opacity = q;
  sceneBox.style.transform = mobile() ? `translateY(${(q - 1) * 40}%)` : `translateX(${(q - 1) * 100}%)`;
  if (narrow.matches) {
    const slide = current();
    track.style.transform = `translate(0, ${(1 - q) * 110}%)`;
    panels.forEach((p) => { p.style.transform = `translateX(${-slide * 100}%)`; });
  } else panels[0].style.transform = `translateX(${(1 - q) * 110}%)`;
}
addEventListener('scroll', onScroll, { passive: true });
addEventListener('resize', () => { measure(); onScroll(); });
place(); measure(); onScroll();

const glide = (y) => scrollTo({ top: y, behavior: reduced ? 'auto' : 'smooth' });
const top = (el) => el.getBoundingClientRect().top + scrollY;
const enterPage = () => glide(top(wrap));
enter.addEventListener('click', enterPage);
$('.md-skip').addEventListener('click', () => glide(top(how) + innerHeight));
enter.addEventListener('pointermove', (e) => { if (e.pointerType === 'mouse') { hint.style.transform = `translate(${e.clientX}px, ${e.clientY}px)`; hint.classList.add('is-on'); } });
enter.addEventListener('pointerleave', () => hint.classList.remove('is-on'));
const steps = $$('.md-step');
$$('[data-next]').forEach((b) => b.addEventListener('click', () => {
  const i = +b.dataset.next;
  glide(i < steps.length ? top(steps[i]) + (i ? 0 : innerHeight) : top($('.md-credits')));
}));

/* ---------- Matériel : cartes découpées dans la photo, carrousel en perspective ---------- */
const CROPS = [[935, 880, 480], [1140, 840, 420], [1350, 890, 340], [1500, 1000, 390], [1540, 915, 300], [1730, 960, 310]];
$$('[data-crop]').forEach((el) => {
  const [x, y, w] = CROPS[+el.dataset.crop], h = w * 10 / 16;
  el.style.backgroundSize = `${PHOTO.w / w * 100}% auto`;
  el.style.backgroundPosition = `${x / (PHOTO.w - w) * 100}% ${y / (PHOTO.h - h) * 100}%`;
});
const rail = $('.md-cards'), cards = $$('.md-card');
function tilt() {
  const mid = rail.getBoundingClientRect().left + rail.clientWidth / 2, W = innerWidth;
  cards.forEach((c) => {
    const d = clamp((c.offsetLeft - rail.scrollLeft - rail.offsetLeft + c.offsetWidth / 2 + rail.getBoundingClientRect().left - mid) / W, -1, 1);
    c.style.transform = reduced ? '' : `perspective(${W}px) scale(${1 - Math.abs(d) * .4}) rotateY(${d * 40}deg)`;
  });
}
rail.addEventListener('scroll', tilt, { passive: true });
addEventListener('resize', tilt);
rail.scrollLeft = cards[1].offsetLeft - cards[0].offsetLeft; tilt();
let drag = null;
rail.addEventListener('pointerdown', (e) => { if (e.pointerType === 'mouse') { drag = { x: e.clientX, left: rail.scrollLeft }; rail.classList.add('is-drag'); rail.setPointerCapture(e.pointerId); } });
rail.addEventListener('pointermove', (e) => { if (drag) rail.scrollLeft = drag.left - (e.clientX - drag.x); });
['pointerup', 'pointercancel'].forEach((n) => rail.addEventListener(n, () => { drag = null; rail.classList.remove('is-drag'); }));

/* ====================================================================
   Ordinateur médical 3D
   ==================================================================== */
const canvas = $('canvas', sceneBox);
const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
renderer.toneMapping = THREE.ACESFilmicToneMapping;
const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(28, 1, .1, 30);
scene.add(new THREE.HemisphereLight(0xdfeee8, 0x3a4a33, 2.6));
const key = new THREE.DirectionalLight(0xffe6c8, 3.6); key.position.set(-2, 3, 3); scene.add(key);
const rim = new THREE.DirectionalLight(0x9fd0ca, 2.2); rim.position.set(3, 1.5, -2); scene.add(rim);

const std = (color, roughness = .5, metalness = .1, more = {}) => new THREE.MeshStandardMaterial({ color, roughness, metalness, ...more });
const alu = std(0xc9cdcc, .32, .75), black = std(0x121413, .4, .3), steel = std(0xd7dde0, .2, .9), white = std(0xe9e6dc, .55);
const desk = new THREE.Group(); scene.add(desk);
const add = (geo, mat, x, y, z, parent = desk) => { const m = new THREE.Mesh(geo, mat); m.position.set(x, y, z); parent.add(m); return m; };
function slab(w, h, d, r, mat, x, y, z, parent) {
  const s = new THREE.Shape(), hw = w / 2 - r, hh = h / 2 - r;
  s.absarc(hw, hh, r, 0, Math.PI / 2); s.absarc(-hw, hh, r, Math.PI / 2, Math.PI); s.absarc(-hw, -hh, r, Math.PI, Math.PI * 1.5); s.absarc(hw, -hh, r, Math.PI * 1.5, Math.PI * 2);
  const g = new THREE.ExtrudeGeometry(s, { depth: d, bevelEnabled: true, bevelSize: .008, bevelThickness: .008, bevelSegments: 2, curveSegments: 10 });
  g.translate(0, 0, -d / 2);
  return add(g, mat, x, y, z, parent);
}

/* Écran : dalle noire, menton en aluminium, pied. */
const monitor = new THREE.Group(); monitor.position.set(0, .06, -.15); desk.add(monitor);
slab(1.5, .96, .05, .04, black, 0, .23, 0, monitor);
slab(1.5, .17, .052, .03, alu, 0, -.31, .001, monitor);
add(new THREE.CircleGeometry(.008, 16), std(0x2f4a46, .2, .5), 0, .69, .036, monitor);
const neck = add(new THREE.BoxGeometry(.26, .34, .03), alu, 0, -.52, -.05, monitor); neck.rotation.x = -.14;
slab(.56, .34, .022, .06, alu, 0, -.69, .02, monitor).rotation.x = -Math.PI / 2;

const SC = document.createElement('canvas'); SC.width = 1024; SC.height = 618;
const sx = SC.getContext('2d');
const tex = new THREE.CanvasTexture(SC); tex.colorSpace = THREE.SRGBColorSpace; tex.anisotropy = 4;
const screen = add(new THREE.PlaneGeometry(1.42, .857), new THREE.MeshBasicMaterial({ map: tex, toneMapped: false }), 0, .25, .037, monitor);

/* Clavier et souris. */
const keys = new THREE.Group(); keys.position.set(-.08, -.64, .42); keys.rotation.x = .08; desk.add(keys);
slab(.92, .3, .022, .03, alu, 0, 0, 0, keys).rotation.x = -Math.PI / 2;
const cap = new THREE.BoxGeometry(.052, .014, .045);
for (let r = 0; r < 4; r++) for (let c = 0; c < 14; c++) add(cap, white, -.41 + c * .063, .022, -.095 + r * .063, keys);
const mouse = add(new THREE.SphereGeometry(.07, 32, 16), white, .56, -.63, .44); mouse.scale.set(.75, .35, 1.2);

/* Matériel posé sur le bureau : stéthoscope, flacons, comprimés. */
const tube = (pts, r, mat, parent) => add(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(pts.map((p) => new THREE.Vector3(...p))), 90, r, 10), mat, 0, 0, 0, parent);
tube([[-.72, -.67, .15], [-.98, -.66, .3], [-.95, -.66, .62], [-.62, -.66, .72], [-.42, -.66, .6], [-.55, -.66, .48], [-.76, -.66, .52]], .02, black);
tube([[-.72, -.67, .15], [-.62, -.66, .02], [-.5, -.66, .12]], .012, steel);
tube([[-.72, -.67, .15], [-.84, -.66, 0], [-.7, -.66, -.02]], .012, steel);
add(new THREE.CylinderGeometry(.085, .085, .04, 40), steel, -.76, -.655, .52);
add(new THREE.CylinderGeometry(.062, .062, .046, 40), black, -.76, -.652, .52);
const glass = new THREE.MeshStandardMaterial({ color: 0xbfe6e0, roughness: .08, metalness: .2, transparent: true, opacity: .55 });
[[.72, .2], [.84, .3], [.93, .14]].forEach(([x, z]) => {
  add(new THREE.CylinderGeometry(.045, .045, .15, 24), glass, x, -.605, z);
  add(new THREE.CylinderGeometry(.034, .034, .03, 24), steel, x, -.515, z);
});
const pill = new THREE.Group(); pill.position.set(.82, -.2, .3); desk.add(pill);
const half = (mat, dir) => { add(new THREE.CylinderGeometry(.052, .052, .08, 24), mat, 0, dir * .04, 0, pill); add(new THREE.SphereGeometry(.052, 24, 16), mat, 0, dir * .08, 0, pill); };
half(std(0x7fa8a3, .3), 1); half(white, -1);

/* Ombre douce sous l'ensemble. */
const shadow = document.createElement('canvas'); shadow.width = shadow.height = 128;
const sg = shadow.getContext('2d'), grad = sg.createRadialGradient(64, 64, 4, 64, 64, 64);
grad.addColorStop(0, 'rgba(0,0,0,.6)'); grad.addColorStop(1, 'rgba(0,0,0,0)'); sg.fillStyle = grad; sg.fillRect(0, 0, 128, 128);
add(new THREE.PlaneGeometry(2.8, 1.8), new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(shadow), transparent: true, depthWrite: false }), 0, -.69, .15).rotation.x = -Math.PI / 2;

/* ---------- Contenu de l'écran : radiographie d'abord ---------- */
const photoImg = new Image(); photoImg.src = new URL('accueil/bureau.jpg', import.meta.url).href;

/* L'ordinateur de la photo d'accueil, en hologramme. */
const holo = document.createElement('canvas'); holo.className = 'md-holo'; holo.setAttribute('aria-hidden', 'true');
$('.md-shade', pin).after(holo);
hologram(holo, photoImg, () => ({ ...view, ox: zoom.ox, oy: zoom.oy, align: (parseFloat($('img', photo).style.objectPosition) || 50) / 100 }), reduced);
const W = SC.width, H = SC.height;
const label = (title, sub) => {
  sx.fillStyle = '#f0e5c8'; sx.font = '500 30px "Geist Mono", monospace'; sx.fillText(title, 34, 52);
  sx.fillStyle = '#9fd0ca'; sx.font = '400 20px "Geist Mono", monospace'; sx.fillText(sub, 34, 84);
};
function beat(x) {
  const u = ((x % 1) + 1) % 1;
  return Math.exp(-(((u - .3) / .016) ** 2)) - .28 * Math.exp(-(((u - .34) / .018) ** 2)) + .14 * Math.exp(-(((u - .52) / .05) ** 2)) + .1 * Math.exp(-(((u - .16) / .03) ** 2));
}
function wave(t, y, amp, fn, color) {
  sx.strokeStyle = color; sx.lineWidth = 4; sx.shadowColor = color; sx.shadowBlur = 12; sx.beginPath();
  for (let x = 30; x <= W - 30; x += 3) sx[x === 30 ? 'moveTo' : 'lineTo'](x, y - fn(x / 260 - t) * amp);
  sx.stroke(); sx.shadowBlur = 0;
}
let cropped = null;
function screenPhoto() {
  if (!cropped) {
    cropped = document.createElement('canvas'); cropped.width = W; cropped.height = H;
    const k = photoImg.naturalWidth / PHOTO.w;
    cropped.getContext('2d').drawImage(photoImg, SCREEN.x * k, SCREEN.y * k, SCREEN.w * k, SCREEN.h * k, 0, 0, W, H);
  }
  return cropped;
}
function draw(mode, t) {
  sx.fillStyle = '#07100e'; sx.fillRect(0, 0, W, H);
  if (mode === 0) {
    if (photoImg.complete && photoImg.naturalWidth) {
      const k = photoImg.naturalWidth / PHOTO.w;
      sx.drawImage(photoImg, SCREEN.x * k, SCREEN.y * k, SCREEN.w * k, SCREEN.h * k, 0, 0, W, H);
    }
    if (xray.k > .02 && photoImg.complete && photoImg.naturalWidth) {
      scope(sx, screenPhoto(), xray.y, xray.k, performance.now() / 1000);       // survol : les organes apparaissent
    } else {
      const y = (t * 90) % (H + 60) - 30;                                 // au repos : la barre passe, rien d'autre
      const g = sx.createLinearGradient(0, y - 30, 0, y + 4);
      g.addColorStop(0, 'rgba(159,208,202,0)'); g.addColorStop(1, 'rgba(159,208,202,.55)');
      sx.fillStyle = g; sx.fillRect(0, y - 30, W, 34);
    }
  } else if (mode === 1) {
    label('NUTRITION', 'Repas du jour');
    const parts = [[.45, '#9fd0ca', 'Légumes'], [.3, '#c9d4b8', 'Protéines'], [.25, '#f0e5c8', 'Céréales']];
    let a = -Math.PI / 2;
    parts.forEach(([v, color, name], i) => {
      sx.strokeStyle = color; sx.lineWidth = 58; sx.beginPath(); sx.arc(330, 355, 160, a + .02, a + v * Math.PI * 2); sx.stroke(); a += v * Math.PI * 2;
      sx.fillStyle = color; sx.fillRect(610, 250 + i * 86, 30, 30);
      sx.font = '400 30px "Geist Mono", monospace'; sx.fillStyle = '#f0e5c8'; sx.fillText(name, 660, 275 + i * 86);
    });
  } else if (mode === 2) {
    label('ASSISTANCE', 'Suivi en direct');
    wave(t * .9, 290, 150, beat, '#9fd0ca');
    wave(t * .5, 500, 60, (x) => Math.sin(x * 7) * .5 + .5, '#c9d4b8');
  } else {
    label('BIEN-ÊTRE', 'Respirez lentement');
    const r = 120 + 60 * Math.sin(t * .9);
    [1.5, 1.22, 1].forEach((k, i) => { sx.fillStyle = `rgba(159,208,202,${.12 + i * .16})`; sx.beginPath(); sx.arc(W / 2, H / 2 + 30, r * k, 0, 7); sx.fill(); });
  }
  tex.needsUpdate = true;
}

/* Le curseur pilote la ligne de la radio : on retrouve le point visé sur la dalle 3D. */
const ray = new THREE.Raycaster(), ndc = new THREE.Vector2();
const xray = { point: null, on: false, k: 0, y: 0 };
const track2 = (e) => { xray.point = { x: e.clientX, y: e.clientY }; };
addEventListener('pointermove', track2, { passive: true });
addEventListener('pointerdown', track2, { passive: true });
addEventListener('pointerup', (e) => { if (e.pointerType !== 'mouse') xray.point = null; });
document.documentElement.addEventListener('pointerleave', () => { xray.point = null; });
function aim(dt) {
  let over = false;
  if (xray.point && current() === 0 && Number(sceneBox.style.opacity) > .6) {
    const r = canvas.getBoundingClientRect();
    ndc.set((xray.point.x - r.left) / r.width * 2 - 1, -(xray.point.y - r.top) / r.height * 2 + 1);
    ray.setFromCamera(ndc, camera);
    const hit = ray.intersectObject(screen)[0];
    if (hit) {
      const y = (1 - hit.uv.y) * SC.height;
      xray.y = xray.on ? xray.y + (y - xray.y) * Math.min(1, dt * 18) : y;
      over = true;
    }
  }
  if (over !== xray.on) canvas.ownerDocument.documentElement.style.cursor = over ? 'crosshair' : '';
  xray.on = over;
  xray.k += ((over ? 1 : 0) - xray.k) * Math.min(1, dt * 8);
}

/* Poses de l'ensemble selon le panneau affiché. */
const POSES = [[-.5, .02], [-.3, .08], [.38, .0], [-.12, .22], [.2, .05]];
const cur = { ry: POSES[0][0], rx: POSES[0][1] };
function resize() {
  const w = sceneBox.clientWidth, h = sceneBox.clientHeight;
  renderer.setSize(w, h, false);
  camera.aspect = w / h;
  const dist = Math.max(3.5, 2.35 / (2 * Math.tan(THREE.MathUtils.degToRad(14)) * camera.aspect));
  camera.position.set(0, dist * .2, dist); camera.lookAt(0, -.04, 0);
  camera.updateProjectionMatrix();
}
new ResizeObserver(resize).observe(sceneBox);

let shown = true, last = 0, prev = performance.now();
new IntersectionObserver(([e]) => { shown = e.isIntersecting; }).observe(wrap);
renderer.setAnimationLoop((now) => {
  const dt = Math.min(.05, (now - prev) / 1000); prev = now;
  if (!shown || document.querySelector('#mlk-intro:not(.is-landing)')) return;
  const t = reduced ? 0 : now / 1000;
  const at = clamp(P - hold - .5, 0, 3.99), i = Math.floor(at), f = ease(at - i), k = 1 - Math.exp(-dt * 5);
  cur.ry += (POSES[i][0] + (POSES[i + 1][0] - POSES[i][0]) * f - cur.ry) * k;
  cur.rx += (POSES[i][1] + (POSES[i + 1][1] - POSES[i][1]) * f - cur.rx) * k;
  desk.rotation.set(cur.rx, cur.ry, 0);
  desk.position.y = Math.sin(t * 1.3) * .012;
  pill.position.y = -.18 + Math.sin(t * 1.8) * .05; pill.rotation.set(.3, t * .8, .9);
  const mode = current();
  aim(dt);
  if (now - last > (xray.k > .02 ? 16 : 40)) { draw(mode, t); last = now; }
  renderer.render(scene, camera);
});
