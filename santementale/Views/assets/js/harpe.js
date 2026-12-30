// Harpe virtuelle : MediaPipe suit les mains, le bout de l'index pince les cordes (son : Web Audio).
const root = document.getElementById('harpe');
const T = JSON.parse(root.dataset.t);
const canvas = root.querySelector('canvas'), g = canvas.getContext('2d');
const video = root.querySelector('video');
const status = root.querySelector('.harpe-status');
const camBtn = root.querySelector('[data-act="cam"]');
const W = canvas.width, H = canvas.height, N = 13;
const CDN = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14';
const MODEL = 'https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task';
const BONES = [[0,1],[1,2],[2,3],[3,4],[0,5],[5,6],[6,7],[7,8],[5,9],[9,10],[10,11],[11,12],[9,13],[13,14],[14,15],[15,16],[13,17],[17,18],[18,19],[19,20],[0,17]];
const SCALES = { minor: [0,2,3,5,7,8,10], hijaz: [0,1,4,5,7,8,10], major: [0,2,4,5,7,9,11] };

// Cordes : espacées régulièrement, longues à gauche (graves), courtes à droite (aigus).
const strings = Array.from({ length: N }, (_, i) => {
  const u = i / (N - 1);
  return { x: W * (.08 + .84 * u), top: H * (.1 + .3 * u + .05 * Math.sin(u * Math.PI * 2)), bottom: H * .88, hit: -1e4, amp: 0 };
});

let scale = 'hijaz', audio, master, buffers = {}, hands = [], landmarker, stream, last = 0;
const trails = new Map();          // dernière position de chaque pointeur
let beat = null, loop = null;      // loop = { rec, start, notes, length, timers }

function ensureAudio() {
  if (!audio) {
    audio = new (window.AudioContext || window.webkitAudioContext)();
    master = audio.createDynamicsCompressor();
    master.connect(audio.destination);
  }
  if (audio.state === 'suspended') audio.resume();
}
// Corde pincée (Karplus-Strong), calculée une fois par note.
function pluckBuffer(freq) {
  if (buffers[freq]) return buffers[freq];
  const rate = audio.sampleRate, len = Math.floor(rate * 2.2), buf = audio.createBuffer(1, len, rate), d = buf.getChannelData(0);
  const period = Math.round(rate / freq);
  for (let i = 0; i < period; i++) d[i] = Math.random() * 2 - 1;
  for (let i = period; i < len; i++) d[i] = .498 * (d[i - period] + d[i - period + 1]);
  return (buffers[freq] = buf);
}
function freqOf(i) {
  const steps = SCALES[scale];
  return Math.round(196 * Math.pow(2, (steps[i % 7] + 12 * Math.floor(i / 7)) / 12) * 100) / 100;
}
function play(i, bright) {
  ensureAudio();
  const src = audio.createBufferSource(), filter = audio.createBiquadFilter(), gain = audio.createGain();
  src.buffer = pluckBuffer(freqOf(i));
  filter.type = 'lowpass'; filter.frequency.value = 900 + 7000 * bright;
  gain.gain.value = .5;
  src.connect(filter).connect(gain).connect(master);
  src.start();
  strings[i].hit = performance.now();
}
function pluck(i, y) {
  const bright = Math.max(0, Math.min(1, 1 - y / H));
  play(i, bright);
  if (loop && loop.rec) loop.notes.push({ i, bright, at: performance.now() - loop.start });
}
// Une corde sonne quand le pointeur la traverse entre deux images.
function sweep(id, p) {
  const q = trails.get(id);
  trails.set(id, p);
  if (!q) return;
  strings.forEach((s, i) => {
    if ((q.x - s.x) * (p.x - s.x) > 0 || q.x === p.x) return;
    const y = q.y + (p.y - q.y) * (s.x - q.x) / (p.x - q.x);
    if (y > s.top && y < s.bottom && performance.now() - s.hit > 90) pluck(i, y);
  });
}

// ---- Rythme et boucle ----
function tick(kind) {
  const t = audio.currentTime, o = audio.createOscillator(), v = audio.createGain();
  o.type = kind ? 'sine' : 'triangle';
  o.frequency.setValueAtTime(kind ? 120 : 420, t);
  o.frequency.exponentialRampToValueAtTime(kind ? 45 : 200, t + .12);
  v.gain.setValueAtTime(kind ? .7 : .18, t);
  v.gain.exponentialRampToValueAtTime(.001, t + .18);
  o.connect(v).connect(master); o.start(t); o.stop(t + .2);
}
function toggleBeat(btn) {
  ensureAudio();
  if (beat) { clearInterval(beat); beat = null; }
  else { let n = 0; beat = setInterval(() => tick(n++ % 4 === 0), 450); }
  btn.setAttribute('aria-pressed', String(!!beat));
}
function replay() {
  loop.timers = loop.notes.map((n) => setTimeout(() => play(n.i, n.bright), n.at));
  loop.timers.push(setTimeout(replay, loop.length));
}
function toggleLoop(btn) {
  ensureAudio();
  if (!loop) { loop = { rec: true, start: performance.now(), notes: [], timers: [] }; btn.textContent = T.recstop; }
  else if (loop.rec && loop.notes.length) { loop.rec = false; loop.length = Math.max(1000, performance.now() - loop.start); btn.textContent = T.clear; replay(); }
  else { loop.timers.forEach(clearTimeout); loop = null; btn.textContent = T.rec; }
  btn.setAttribute('aria-pressed', String(!!loop));
}

// ---- Caméra et détection des mains ----
async function startCamera() {
  ensureAudio();
  camBtn.disabled = true;
  status.textContent = T.loading;
  try {
    stream = await navigator.mediaDevices.getUserMedia({ video: { width: 960, height: 720, facingMode: 'user' }, audio: false });
  } catch (e) { status.textContent = T.nocam; camBtn.disabled = false; return; }
  try {
    if (!landmarker) {
      const { FilesetResolver, HandLandmarker } = await import(CDN + '/vision_bundle.mjs');
      const files = await FilesetResolver.forVisionTasks(CDN + '/wasm');
      landmarker = await HandLandmarker.createFromOptions(files, { baseOptions: { modelAssetPath: MODEL }, numHands: 2, runningMode: 'VIDEO' });
    }
    video.srcObject = stream;
    await video.play();
    status.textContent = T.ready;
    camBtn.textContent = T.stop;
  } catch (e) { console.error(e); stopCamera(); status.textContent = T.nolib; }
  camBtn.disabled = false;
}
function stopCamera() {
  if (stream) stream.getTracks().forEach((t) => t.stop());
  stream = null; video.srcObject = null; hands = []; trails.clear();
  camBtn.textContent = T.start;
  status.textContent = T.idle;
}
// La vidéo remplit la scène (recadrée) et s'affiche en miroir.
function fit() {
  const k = Math.max(W / video.videoWidth, H / video.videoHeight), w = video.videoWidth * k, h = video.videoHeight * k;
  return { w, h, x: (W - w) / 2, y: (H - h) / 2 };
}
function detect(now) {
  if (!stream || !landmarker || !video.videoWidth || video.currentTime === last) return;
  last = video.currentTime;
  const f = fit();
  hands = (landmarker.detectForVideo(video, now).landmarks || []).map((hand) => hand.map((p) => ({ x: W - (f.x + p.x * f.w), y: f.y + p.y * f.h })));
  status.textContent = hands.length ? T.seen : T.ready;
  const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
  [0, 1].forEach((n) => {
    const h = hands[n];
    // Index tendu : son bout est plus loin du poignet que son articulation du milieu.
    if (h && dist(h[8], h[0]) > dist(h[6], h[0]) * 1.1) sweep('hand' + n, h[8]);
    else trails.delete('hand' + n);
  });
}

// ---- Dessin ----
function draw(now) {
  detect(now);
  g.clearRect(0, 0, W, H);
  g.fillStyle = '#0f110d'; g.fillRect(0, 0, W, H);
  if (stream && video.videoWidth) {
    const f = fit();
    g.save(); g.translate(W, 0); g.scale(-1, 1); g.globalAlpha = .62; g.drawImage(video, f.x, f.y, f.w, f.h); g.restore();
  }
  // Cadre de la harpe : volute en haut, socle en bas.
  g.strokeStyle = '#c9d4b8'; g.lineWidth = 14; g.lineCap = 'round'; g.lineJoin = 'round';
  g.beginPath(); strings.forEach((s, i) => g[i ? 'lineTo' : 'moveTo'](s.x, s.top - 8)); g.stroke();
  g.beginPath(); g.moveTo(strings[0].x, H * .9); g.lineTo(strings[N - 1].x, H * .9); g.stroke();
  strings.forEach((s, i) => {
    const age = (now - s.hit) / 1000, wave = age < 1.4 ? Math.sin(age * 70) * 12 * (1 - age / 1.4) : 0;
    g.strokeStyle = age < .45 ? '#f0e5c8' : i % 7 === 0 ? '#d9b36a' : '#7fa8a3';
    g.lineWidth = 6 - 3 * (i / N);
    g.beginPath(); g.moveTo(s.x, s.top); g.quadraticCurveTo(s.x + wave * 2, (s.top + s.bottom) / 2, s.x, s.bottom); g.stroke();
  });
  hands.forEach((h) => {
    g.strokeStyle = '#f0e5c8'; g.lineWidth = 3;
    BONES.forEach(([a, b]) => { g.beginPath(); g.moveTo(h[a].x, h[a].y); g.lineTo(h[b].x, h[b].y); g.stroke(); });
    g.fillStyle = '#d9b36a'; g.beginPath(); g.arc(h[8].x, h[8].y, 14, 0, Math.PI * 2); g.fill();
  });
  requestAnimationFrame(draw);
}

// ---- Commandes ----
const toCanvas = (e) => { const r = canvas.getBoundingClientRect(); return { x: (e.clientX - r.left) * W / r.width, y: (e.clientY - r.top) * H / r.height }; };
canvas.addEventListener('pointerdown', (e) => { ensureAudio(); trails.set('mouse', toCanvas(e)); });
canvas.addEventListener('pointermove', (e) => { if (audio) sweep('mouse', toCanvas(e)); });
canvas.addEventListener('pointerleave', () => trails.delete('mouse'));
root.addEventListener('click', (e) => {
  const btn = e.target.closest('button');
  if (!btn) return;
  if (btn.dataset.scale) {
    scale = btn.dataset.scale;
    root.querySelectorAll('[data-scale]').forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
  } else if (btn.dataset.act === 'beat') toggleBeat(btn);
  else if (btn.dataset.act === 'loop') toggleLoop(btn);
  else if (btn.dataset.act === 'cam') (stream ? stopCamera() : startCamera());
});
window.addEventListener('pagehide', stopCamera);
requestAnimationFrame(draw);
