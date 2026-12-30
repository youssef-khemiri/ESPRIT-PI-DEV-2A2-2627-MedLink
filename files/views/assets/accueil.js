// MEDLINK — Accueil : un cœur humain qui bat, dessiné en points.
// La forme est décrite par des fonctions de distance (aucun modèle 3D à télécharger).
import * as THREE from 'three';

const page = document.querySelector('.nx');
const stage = page.querySelector('.nx-stage');
const count = page.querySelector('.nx-loader b');
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

// Anneau de chargement : 96 points qui s'allument.
const ring = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
ring.setAttribute('viewBox', '-110 -110 220 220');
ring.setAttribute('class', 'nx-ring');
for (let i = 0; i < 96; i++) {
  const a = i / 96 * Math.PI * 2 - Math.PI / 2;
  const c = document.createElementNS(ring.namespaceURI, 'circle');
  c.setAttribute('cx', 92 * Math.cos(a)); c.setAttribute('cy', 92 * Math.sin(a)); c.setAttribute('r', 1.8);
  ring.appendChild(c);
}
page.querySelector('.nx-loader').appendChild(ring);
const setProgress = (f) => {
  count.textContent = String(Math.round(f * 100)).padStart(3, '0');
  [...ring.children].forEach((c, i) => c.classList.toggle('on', i / 96 < f));
};

/* ---------- Forme ---------- */
const { abs, max, min, sqrt, hypot, sin, cos, PI } = Math;
const clamp = (v, a, b) => max(a, min(b, v));
const ell = (x, y, z, cx, cy, cz, rx, ry, rz) => {
  const a = (x - cx) / rx, b = (y - cy) / ry, c = (z - cz) / rz;
  const k0 = sqrt(a * a + b * b + c * c), k1 = hypot(a / rx, b / ry, c / rz);
  return k1 > 0 ? k0 * (k0 - 1) / k1 : -min(rx, ry, rz);
};
const cap = (x, y, z, ax, ay, az, bx, by, bz, ra, rb) => {
  const dx = bx - ax, dy = by - ay, dz = bz - az;
  const t = clamp(((x - ax) * dx + (y - ay) * dy + (z - az) * dz) / (dx * dx + dy * dy + dz * dz), 0, 1);
  return hypot(x - ax - dx * t, y - ay - dy * t, z - az - dz * t) - ra - (rb - ra) * t;
};
const smin = (a, b, k) => { const h = clamp(.5 + .5 * (b - a) / k, 0, 1); return b + (a - b) * h - k * h * (1 - h); };
const smax = (a, b, k) => -smin(-a, -b, k);

/* Vaisseaux : suites de capsules [x, y, z, rayon]. */
const VESSELS = {
  aorta: [[-.02, -.15, .05, .34], [-.2, .45, .12, .3], [-.14, .95, .02, .28], [.2, 1.12, -.18, .26], [.55, .92, -.38, .23], [.66, .35, -.5, .2], [.66, -.45, -.55, .18]],
  branch1: [[-.12, 1.05, .0, .13], [-.28, 1.72, .02, .09]],
  branch2: [[.14, 1.15, -.12, .11], [.14, 1.78, -.1, .08]],
  branch3: [[.4, 1.08, -.26, .11], [.62, 1.66, -.26, .08]],
  trunk: [[.0, -.22, .48, .31], [.2, .34, .46, .27], [.46, .62, .24, .23]],
  pulmLeft: [[.46, .62, .24, .19], [.92, .78, .0, .14], [1.22, .8, -.14, .12]],
  pulmRight: [[.3, .6, .1, .17], [-.2, .62, -.38, .14], [-1.12, .56, -.45, .12]],
  cavaTop: [[-.74, .25, -.04, .23], [-.76, .9, -.08, .21], [-.74, 1.58, -.1, .19]],
  cavaLow: [[-.82, -.3, -.2, .2], [-.9, -.95, -.3, .17]],
  vein1: [[.7, .22, -.3, .14], [1.34, .34, -.4, .1]],
  vein2: [[.72, -.06, -.3, .13], [1.3, -.14, -.42, .1]],
};
// Les points de contrôle sont lissés : les vaisseaux se courbent au lieu de former des tuyaux droits.
const SMOOTH = {};
for (const k in VESSELS) {
  const v = VESSELS[k];
  const curve = new THREE.CatmullRomCurve3(v.map((p) => new THREE.Vector3(p[0], p[1], p[2])));
  SMOOTH[k] = Array.from({ length: 9 }, (_, i) => {
    const t = i / 8, p = curve.getPoint(t), f = t * (v.length - 1), j = min(v.length - 2, Math.floor(f));
    return [p.x, p.y, p.z, v[j][3] + (v[j + 1][3] - v[j][3]) * (f - j)];
  });
}
function vessel(x, y, z, p) {
  let d = 9;
  for (let i = 1; i < p.length; i++) {
    const a = p[i - 1], b = p[i];
    d = min(d, cap(x, y, z, a[0], a[1], a[2], b[0], b[1], b[2], a[3], b[3]));
  }
  return d;
}
// Sphère englobante de chaque vaisseau : évite de calculer ceux qui sont loin (chargement bien plus rapide).
const BOUNDS = Object.values(SMOOTH).map((p) => {
  const c = [0, 1, 2].map((k) => p.reduce((s, q) => s + q[k], 0) / p.length);
  return { p, c, r: max(...p.map((q) => hypot(q[0] - c[0], q[1] - c[1], q[2] - c[2]) + q[3])) };
});
function vessels(x, y, z) {
  let d = 9;
  for (const { p, c, r } of BOUNDS) {
    const far = hypot(x - c[0], y - c[1], z - c[2]) - r;
    if (far < min(d, .5) + .05) d = smin(d, vessel(x, y, z, p), .05);
    else d = min(d, far);
  }
  return d;
}

// Distance (vue de face) à une ligne brisée : sert aux sillons entre les cavités.
function near(x, y, line) {
  let d = 9;
  for (let i = 1; i < line.length; i++) {
    const [ax, ay] = line[i - 1], [bx, by] = line[i];
    const t = clamp(((x - ax) * (bx - ax) + (y - ay) * (by - ay)) / ((bx - ax) ** 2 + (by - ay) ** 2), 0, 1);
    d = min(d, hypot(x - ax - (bx - ax) * t, y - ay - (by - ay) * t));
  }
  return d;
}
// Artères coronaires, sur la face avant.
const LAD = [[.1, -.06], [.18, -.42], [.34, -.78], [.34, -1.12], [.5, -1.45], [.56, -1.78], [.64, -1.98]];
const RCA = [[-.2, -.04], [-.44, -.26], [-.6, -.55], [-.62, -.88], [-.44, -1.16], [-.12, -1.38], [.16, -1.6]];
const BRANCHES = [
  [[.2, -.46], [.5, -.62], [.7, -.92], [.8, -1.22]], [[.34, -.82], [.6, -1.05], [.68, -1.36]], [[.34, -1.12], [.14, -1.3], [.1, -1.48]],
  [[.12, -.08], [.42, -.2], [.72, -.3], [.92, -.52]], [[.72, -.3], [.86, -.72]],
  [[-.6, -.55], [-.3, -.72], [-.1, -.98]], [[-.62, -.88], [-.28, -1.1]], [[-.44, -.26], [-.16, -.44], [.0, -.7]],
];
const SULCI = [LAD, RCA, BRANCHES[3]];
const groove = (x, y) => min(near(x, y, LAD), near(x, y, RCA), near(x, y, BRANCHES[3]));
// Petit bruit : un organe n'est jamais parfaitement lisse.
const noise = (x, y, z) => (sin(x * 7.1 + sin(y * 5.3)) * sin(y * 6.7 + sin(z * 6.1)) + sin(z * 8.3 + x * 4.7) * sin((x - y) * 9.7)) * .5;

function muscle(x, y, z) {
  let d = cap(x, y, z, .16, -.52, -.04, .62, -1.98, .12, .76, .13);               // ventricule gauche, jusqu'à la pointe
  d = smin(d, cap(x, y, z, -.34, -.54, .2, .34, -1.72, .26, .6, .2), .16);         // ventricule droit, bombé devant
  d = smin(d, ell(x, y, z, -.72, -.08, .02, .46, .6, .46), .14);                    // oreillette droite
  d = smin(d, ell(x, y, z, .56, .02, -.14, .46, .38, .42), .14);                    // oreillette gauche
  // Auricules, au bord festonné.
  const ears = smin(ell(x, y, z, .6, -.02, .34, .3, .17, .2), ell(x, y, z, -.44, .14, .4, .3, .2, .2), .02)
    + .022 * sin(x * 27 + sin(y * 19)) * sin(y * 29);
  d = smin(d, ears, .045);
  if (d > .15 || d < -.15) return d;                                               // loin de la surface : inutile de détailler
  if (z > 0 && d < .2) d += .045 * Math.exp(-((groove(x, y) / .085) ** 2));         // sillons coronaires
  return d + noise(x, y, z) * .016 + noise(x * 3, y * 3, z * 3) * .005;
}
const solid = (x, y, z) => smin(muscle(x, y, z), vessels(x, y, z), .07);

/* ---------- Points ---------- */
const pos = [], nor = [], part = [], rnd = [], shade = [], col = [];
let paint = () => [.6, .15, .13];
function add(p, n, kind, ridge = 0, thin = 0) {
  pos.push(p[0], p[1], p[2]); nor.push(n[0], n[1], n[2]);
  part.push(kind); rnd.push(Math.random()); shade.push(ridge, thin);
  col.push(...paint(p[0], p[1], p[2], kind, ridge));
}
function normal(f, x, y, z) {
  const e = .004;
  const nx = f(x + e, y, z) - f(x - e, y, z), ny = f(x, y + e, z) - f(x, y - e, z), nz = f(x, y, z + e) - f(x, y, z - e);
  const l = hypot(nx, ny, nz) || 1;
  return [nx / l, ny / l, nz / l];
}
const rand = (a, b) => a + Math.random() * (b - a);
const breathe = () => new Promise((r) => setTimeout(r));

// Sème des points sur la surface d'une partie, en cachant ce qui est à l'intérieur des autres.
async function sow(f, box, total, kind, progress, tone, depth = 1) {
  let made = 0, tries = 0;
  while (made < total && tries < total * 90) {
    tries++;
    if (tries % 12000 === 0) { progress(made / total); await breathe(); }
    let x = rand(box[0], box[1]), y = rand(box[2], box[3]), z = rand(box[4], box[5]);
    let d = f(x, y, z);
    if (abs(d) > .09) continue;
    let n;
    for (let s = 0; s < 2; s++) { n = normal(f, x, y, z); x -= n[0] * d; y -= n[1] * d; z -= n[2] * d; d = f(x, y, z); }
    if (abs(d) > .006 || n[2] < -.35 || solid(x, y, z) < -.012) continue;
    const open = clamp(solid(x + n[0] * .11, y + n[1] * .11, z + n[2] * .11) / .11, 0, 1);  // creux = ombre
    add([x, y, z], n, kind, clamp(clamp((open - .82) * 2.6, -1, .2) * depth + (tone ? tone(x, y, z) : 0), -1, 1));
    made++;
  }
}

// Couleurs anatomiques : muscle rouge, graisse jaune le long des sillons, veines bleutées.
const mix3 = (a, b, t) => a.map((v, i) => v + (b[i] - v) * t);
const step3 = (a, b, v) => { const t = clamp((v - a) / (b - a), 0, 1); return t * t * (3 - 2 * t); };
const TINT = {
  muscle: [.56, .13, .11], dark: [.30, .05, .07], atrium: [.46, .13, .17], fat: [.86, .63, .32],
  aorta: [.74, .24, .2], pulmonary: [.33, .36, .62], vein: [.2, .27, .55], redVein: [.66, .2, .2],
};
const KIND = {
  aorta: 'aorta', branch1: 'aorta', branch2: 'aorta', branch3: 'aorta', trunk: 'pulmonary', pulmLeft: 'pulmonary', pulmRight: 'pulmonary',
  cavaTop: 'vein', cavaLow: 'vein', vein1: 'redVein', vein2: 'redVein',
};
function tissue(x, y, z) {
  let near1 = 9, name = 'aorta';
  for (const k in SMOOTH) { const d = vessel(x, y, z, SMOOTH[k]); if (d < near1) { near1 = d; name = k; } }
  const body = muscle(x, y, z), grain = noise(x * 4, y * 4, z * 4);
  const fiber = sin((x * .8 + y * .6) * 34 + sin(x * 3 - y * 2) * 2.6 + grain);
  let c = mix3(TINT.muscle, TINT.dark, step3(-.2, 1, fiber) * .5 + step3(.1, .8, noise(x * 1.7, y * 1.7, z * 1.7)) * .4);
  c = mix3(c, TINT.atrium, step3(-.35, .15, y));
  if (z > 0) {
    const g = groove(x, y) + grain * .06;
    c = mix3(c, TINT.fat, (1 - step3(.04, .17, g)) * .85);
    c = mix3(c, TINT.fat, step3(.35, .8, noise(x * 2.6, y * 2.6, z)) * step3(-.7, -.2, y) * (1 - step3(0, .2, y)) * .6);
  }
  c = mix3(c, TINT[KIND[name]], 1 - step3(-.03, .09, near1 - body));
  return c.map((v) => v * (1 + grain * .14));
}
// Bord lumineux à l'ouverture d'un vaisseau.
function opening(line, total) {
  const a = new THREE.Vector3(...line[line.length - 2].slice(0, 3)), b = new THREE.Vector3(...line[line.length - 1].slice(0, 3));
  const r = line[line.length - 1][3], dir = b.clone().sub(a).normalize();
  const side = new THREE.Vector3().crossVectors(dir, new THREE.Vector3(0, 0, 1)).normalize(), other = new THREE.Vector3().crossVectors(side, dir).normalize();
  const tone = paint;
  for (let i = 0; i < total * 5; i++) {
    const wall = i % 5 < 2, t = rand(0, PI * 2), q = r * (wall ? rand(.8, 1.02) : sqrt(Math.random()) * .8);
    const p = b.clone().addScaledVector(dir, r * (wall ? .84 : .7)).addScaledVector(side, cos(t) * q).addScaledVector(other, sin(t) * q);
    paint = () => (wall ? mix3(tone(p.x, p.y, p.z), [.93, .7, .6], .3) : [.14, .02, .04]);
    add([p.x, p.y, p.z], [dir.x, dir.y, dir.z], 1);
  }
  paint = tone;
}
function place(x, y, lift, kind, bright) {
  let z = 1.4;
  for (let s = 0; s < 80; s++) { const d = solid(x, y, z); if (d < .003) break; z -= max(d * .7, .003); }
  if (z < -.6) return;
  add([x, y, z + lift], normal(solid, x, y, z), kind, bright);
}
// Trait fin : paupières, lèvres, col de la blouse.
function stroke(points, total, width, lift, kind, bright) {
  const curve = new THREE.CatmullRomCurve3(points.map((p) => new THREE.Vector3(p[0], p[1], 0)));
  for (let i = 0; i < total; i++) {
    const t = Math.random(), c = curve.getPoint(t), w = width * (.35 + .65 * sin(t * PI));   // effilé aux extrémités
    place(c.x + rand(-w, w), c.y + rand(-w, w), lift, kind, bright);
  }
}
function artery(line, width, total, lift = .03, shift = 0) {
  const curve = new THREE.CatmullRomCurve3(line.map((p) => new THREE.Vector3(p[0], p[1], 0)));
  for (let i = 0; i < total; i++) {
    const t = Math.random(), c = curve.getPoint(t), w = width * (1 - t * .65), across = rand(-1, 1);
    const wriggle = sin(t * 34) * .012;
    place(c.x + across * w + shift + wriggle, c.y + rand(-w, w), lift + sqrt(1 - across * across) * w * .8, 3, 0);
  }
}

async function build(progress) {
  paint = tissue;
  await sow(muscle, [-1.3, 1.25, -2.3, .75, -.9, 1], 66000, 1, (f) => progress(f * .65), null);
  await sow(vessels, [-1.35, 1.5, -1.2, 2, -.9, .9], 28000, 1, (f) => progress(.65 + f * .3), null);
  for (const k in SMOOTH) if (k !== 'aorta' && k !== 'trunk') opening(SMOOTH[k], k.startsWith('cava') ? 420 : 260);
  paint = () => mix3([.68, .07, .07], [.82, .2, .14], Math.random());
  artery(LAD, .036, 3600);
  artery(RCA, .036, 3200);
  for (const line of BRANCHES) artery(line, .018, 700);
  paint = () => mix3([.17, .2, .45], [.3, .33, .6], Math.random());
  artery(LAD, .022, 1800, .022, .075);
  artery(BRANCHES[3], .018, 500, .02, .03);
  progress(1);

  const g = new THREE.BufferGeometry();
  const set = (name, data, size) => g.setAttribute(name, new THREE.Float32BufferAttribute(data, size));
  set('position', pos, 3); set('aNormal', nor, 3); set('aPart', part, 1); set('aRand', rnd, 1); set('aShade', shade, 2); set('aColor', col, 3);
  return { geometry: g };
}

/* ---------- Rendu ---------- */
const VERT = `
  attribute vec3 aNormal, aColor; attribute float aPart, aRand; attribute vec2 aShade;
  uniform float uTime, uAssemble, uSize, uShine, uBeat, uRingRadius;
  uniform vec2 uHead; uniform vec3 uLight, uRingCenter;
  uniform vec2 uMouse; uniform float uHover, uAspect;
  varying vec3 vColor; varying float vAlpha;
  mat3 rotY(float a){ float c=cos(a), s=sin(a); return mat3(c,0.,-s, 0.,1.,0., s,0.,c); }
  mat3 rotX(float a){ float c=cos(a), s=sin(a); return mat3(1.,0.,0., 0.,c,s, 0.,-s,c); }
  float hash(float n){ return fract(sin(n)*43758.5453); }
  void main(){
    vec3 home = position, n = aNormal;
    float steth = step(2.5, aPart);   // artères coronaires
    mat3 turn = rotY(uHead.x*1.5) * rotX(uHead.y*.9);
    vec3 pivot = vec3(0., -.45, 0.);
    // Le cœur se contracte à chaque battement.
    home = turn*(home-pivot)*(1. + uBeat*.055)+pivot; n = turn*n;
    home += n*sin(uTime*1.4 + aRand*60.)*.0015;

    float r2 = hash(aRand*91.7);
    float t = clamp((uAssemble - aRand*.45)/.55, 0., 1.);
    float e = t < .5 ? 4.*t*t*t : 1. - pow(-2.*t+2., 3.)/2.;
    float ang = aRand*6.2831853;
    vec3 start = uRingCenter + vec3(cos(ang), sin(ang), 0.)*uRingRadius*(1.+(r2-.5)*.06);
    vec3 p = mix(start, home, e) + vec3(sin(aRand*40.+uTime*.3), cos(aRand*31.), .9+r2*1.4)*sin(e*3.1415926)*.45;

    vec4 world = modelMatrix*vec4(p,1.), mv = viewMatrix*world;
    gl_Position = projectionMatrix*mv;
    // Survol : les points sous le curseur s'écartent en nuage, puis reviennent à leur place.
    vec2 away = (gl_Position.xy/gl_Position.w - uMouse) * vec2(uAspect, 1.);
    float near = exp(-dot(away,away)/(.19*.19)) * uHover;
    float spin = hash(aRand*47.3)*6.2831853 + uTime*(.6 + r2), reach = hash(aRand*13.1);
    vec2 wild = vec2(cos(spin), sin(spin));
    vec2 dir = normalize(away + wild*.07 + 1e-4);
    vec2 scatter = dir*(.01 + .2*reach*reach) + wild*(.02 + .1*r2);
    gl_Position.xy += scatter*near / vec2(uAspect, 1.) * gl_Position.w;
    vec3 wn = normalize(mat3(modelMatrix)*n), toLight = normalize(uLight - world.xyz), view = normalize(cameraPosition - world.xyz);
    float facing = max(dot(wn, view), 0.);
    float key = clamp(dot(wn, normalize(vec3(-.55,.55,.62)))*.8 + .2, 0., 1.);
    float lamp = max(dot(wn, toLight), 0.);
    vec3 c = aColor * (.2 + key*.95 + lamp*.45) * (1. + aShade.x*.5) * (.9 + r2*.2);
    // Reflets humides du tissu et liseré froid sur les bords.
    float gloss = pow(max(dot(wn, normalize(toLight + view)), 0.), 38.)*.55 + pow(max(dot(wn, normalize(normalize(vec3(-.55,.55,.62)) + view)), 0.), 22.)*.22;
    c += vec3(1., .86, .8) * gloss * (.5 + r2);
    c += vec3(.25, .42, .4) * pow(1. - facing, 3.) * .5;
    float band = home.y - home.x*.5 - uShine;
    c += vec3(.35, .22, .18) * exp(-band*band*4.);
    vColor = c * (1. + uBeat*.16);
    vAlpha = smoothstep(0., .3, e) * mix(.7, 1., e);
    gl_PointSize = uSize*(.92 + r2*.4)*(1. + near*.1) / -mv.z;
  }`;
const FRAG = `
  varying vec3 vColor; varying float vAlpha;
  void main(){
    float r = length(gl_PointCoord - .5);
    if (r > .5) discard;
    gl_FragColor = vec4(vColor * (1. - r*r*.9), vAlpha * smoothstep(.5, .3, r));
  }`;

function start({ geometry }) {
  const renderer = new THREE.WebGLRenderer({ antialias: false, powerPreference: 'high-performance' });
  const dpr = min(devicePixelRatio, 2);
  renderer.setPixelRatio(dpr);
  renderer.setClearColor('#0f110d');
  stage.appendChild(renderer.domElement);
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(30, 1, .1, 100);
  const U = {
    uTime: { value: 0 }, uAssemble: { value: reduced ? 1 : 0 }, uSize: { value: 24 }, uShine: { value: 99 }, uBeat: { value: 0 },
    uHead: { value: new THREE.Vector2() }, uLight: { value: new THREE.Vector3(-1.4, 1.2, 1.6) },
    uRingCenter: { value: new THREE.Vector3(0, -.4, 0) }, uRingRadius: { value: 1 },
    uMouse: { value: new THREE.Vector2(9, 9) }, uHover: { value: 0 }, uAspect: { value: 1 },
    uInk: { value: new THREE.Color('#c9d4b8') }, uBlue: { value: new THREE.Color('#9fd0ca') },
    uCream: { value: new THREE.Color('#f0e5c8') }, uHeart: { value: new THREE.Color('#ff5a6e') },
  };
  const points = new THREE.Points(geometry, new THREE.ShaderMaterial({ vertexShader: VERT, fragmentShader: FRAG, uniforms: U, transparent: true, depthWrite: true, blending: THREE.NormalBlending }));
  points.frustumCulled = false;
  scene.add(points);

  const pointer = new THREE.Vector2(), head = new THREE.Vector2(), tmp = new THREE.Vector2();
  const want = new THREE.Vector3(-1.4, 1.2, 2.4), ray = new THREE.Raycaster(), plane = new THREE.Plane(new THREE.Vector3(0, 0, 1), -2.2);
  let lastMove = -1, touch = false;
  const move = (ev) => {
    const r = stage.getBoundingClientRect();
    pointer.set((ev.clientX - r.left) / r.width * 2 - 1, 1 - (ev.clientY - r.top) / r.height * 2);
    touch = ev.pointerType === 'touch';
    lastMove = performance.now();
  };
  page.addEventListener('pointermove', move);
  page.addEventListener('pointerdown', move);
  page.addEventListener('pointerleave', () => { lastMove = -1; });

  const t0 = performance.now();
  let prev = t0;
  const frame = (now) => {
    const dt = min(.05, max(0, now - prev) / 1000); prev = now;
    const t = max(0, now - t0) / 1000;
    const ease = (k) => 1 - Math.exp(-dt * k);
    U.uTime.value = reduced ? 0 : t;
    if (!reduced) U.uAssemble.value = min(1, t / 2.6);
    if (U.uAssemble.value > .55) page.dataset.phase = 'ready';
    if (lastMove < 0 || (touch && now - lastMove > 1500)) {
      want.set(1.9 * sin(.45 * t), .5 + .8 * cos(.33 * t), 2.4);
      head.lerp(tmp.set(.22 * sin(.45 * t), .06 * cos(.33 * t)), ease(1.5));
    } else {
      ray.setFromCamera(pointer, camera);
      ray.ray.intersectPlane(plane, want);
      head.lerp(tmp.set(.34 * pointer.x, .11 * pointer.y), ease(3));
    }
    if (reduced) head.set(0, 0);
    const hovering = !reduced && lastMove >= 0 && !(touch && now - lastMove > 1500);
    if (hovering) {
      if (U.uHover.value < .02) U.uMouse.value.copy(pointer);
      else U.uMouse.value.lerp(pointer, ease(14));
    }
    U.uHover.value += ((hovering ? 1 : 0) - U.uHover.value) * ease(hovering ? 9 : 4);
    U.uLight.value.lerp(want, reduced ? 1 : ease(5));
    U.uHead.value.set(head.x, -head.y);
    // battement : « boum-boum » toutes les 1,1 s sur le pavillon
    const beat = t % 1.1;
    U.uBeat.value = reduced || t < 2.6 ? 0 : Math.exp(-((beat - .1) ** 2) * 700) + .6 * Math.exp(-((beat - .32) ** 2) * 700);
    const s = (t - 2.4) % 7 / 2.2;
    U.uShine.value = reduced || t < 2.4 || s > 1 ? 99 : 2.6 - (1 - (1 - s) ** 2) * 7;
    renderer.render(scene, camera);
  };

  new ResizeObserver(() => {
    const w = stage.clientWidth, h = stage.clientHeight;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    U.uAspect.value = w / h;
    const tn = Math.tan(THREE.MathUtils.degToRad(15));
    const dist = max(2.5 / tn, 1.55 / (tn * camera.aspect));
    camera.position.set(0, -.5, dist);
    camera.lookAt(0, -.5, 0);
    camera.updateProjectionMatrix();
    U.uSize.value = 24 * dpr * clamp(h / 800, .55, 1.3);
    U.uRingRadius.value = 92 * 2 * dist * tn / h;
    if (reduced) frame(performance.now());
  }).observe(stage);

  new IntersectionObserver(([entry]) => {
    prev = performance.now();
    if (!reduced) renderer.setAnimationLoop(entry.isIntersecting ? frame : null);
  }).observe(page);
}

// L'écran remplit exactement la hauteur restante sous l'en-tête, quelle que soit sa taille.
const fit = () => { page.style.height = max(520, innerHeight - (page.getBoundingClientRect().top + scrollY)) + 'px'; };
addEventListener('resize', fit);
new ResizeObserver(fit).observe(document.querySelector('.ml-header, header') || document.body);
fit();

(async () => {
  try {
    const shape = await build(setProgress);
    start(shape);
  } catch (error) {
    console.error(error);
    count.textContent = '3D indisponible';
    page.dataset.phase = 'error';
  }
})();
